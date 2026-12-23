<?php

require_once dirname(__DIR__, 3) . '/classes/access.class.php';
require_once dirname(__DIR__, 3) . '/classes/indextable.class.php';

class FlatFiltersConfigurationIndexingProcessor extends modProcessor
{
    use ffProcessorAccess;

    protected function ffPermission(): string
    {
        return ffAccess::MANAGE;
    }

    public function process()
    {
        $ff = $this->modx->getService('flatfilters', 'FlatFilters', MODX_CORE_PATH . 'components/flatfilters/');
        $id = (int)$this->getProperty('id');

        // Один шаг за раз: вторая индексация той же конфигурации получает отказ, а не дубли
        $lock = $this->modx->quote('ff_index_' . md5(
            $this->modx->getOption('dbname') . $this->modx->getOption('table_prefix') . $id
        ));
        $stmt = $this->modx->query("SELECT GET_LOCK({$lock}, 0)");
        $locked = $stmt ? (int)$stmt->fetchColumn() : 0;
        if ($locked !== 1) {
            return $this->failure($this->modx->lexicon('ff_err_indexing_locked'));
        }
        $stmt->closeCursor();
        try {
            return $this->step($ff, $id);
        } finally {
            $this->modx->exec("DO RELEASE_LOCK({$lock})");
        }
    }

    protected function step(FlatFilters $ff, int $id)
    {
        // мимо кэша объектов: смещение могла сдвинуть другая вкладка
        if (!$config = $this->modx->getObject('ffConfiguration', $id, false)) {
            return $this->failure($this->modx->lexicon('ff_err_config_id', ['configId' => $id]));
        }
        $data = $config->toArray();
        $data['filters'] = json_decode((string)$data['filters'], true) ?: [];
        $data['default_filters'] = json_decode((string)$data['default_filters'], true) ?: [];
        $data['step'] = max(1, (int)$data['step'] ?: 100);
        $data['offset'] = (int)$data['offset'];
        if ($data['offset'] >= (int)$data['total']) {
            $data['offset'] = 0;
        }

        if (!$indexing = $ff->loadClass($data, 'indexing')) {
            return $this->failure($this->modx->lexicon('ff_err_indexing_class'));
        }
        if ($data['offset'] === 0) {
            $this->clearIndex($id, $data['filters']);
        }

        // Шаг целиком в транзакции: обрыв откатывает его, следующий запуск повторит с того же места
        $this->modx->beginTransaction();
        try {
            $result = $indexing->indexConfig();
            $config->fromArray(['offset' => $result['offset'], 'total' => $result['total']]);
            if (!$config->save()) {
                throw new RuntimeException('состояние не сохранено');
            }
            $this->modx->commit();
        } catch (Throwable $e) {
            $this->modx->rollBack();
            $this->modx->log(modX::LOG_LEVEL_ERROR, "[FlatFilters] Индексация конфигурации {$id}: " . $e->getMessage());
            return $this->failure($this->modx->lexicon('ff_err_indexing'));
        }

        $finished = $result['offset'] >= $result['total'];
        if ($finished) {
            // индекс перестроен — сбрасываем кэш facet пустой формы
            $ff->clearFacetCache($id);
        }

        return $this->success('', [
            'id' => $id,
            'finished' => $finished,
            'percent' => $result['total'] ? round($result['offset'] / $result['total'] * 100) . '%' : '0%',
            'action' => 'mgr/configuration/indexing',
        ]);
    }

    protected function clearIndex(int $id, array $filters): void
    {
        $table = new ffIndexTable($this->modx, $id);
        $table->widen($filters);
        $this->modx->exec('TRUNCATE TABLE ' . $table->name());
        $this->modx->exec('DELETE FROM ' . $this->modx->getTableName('ffConfigResource') . " WHERE `config_id` = {$id}");
    }
}

return 'FlatFiltersConfigurationIndexingProcessor';
