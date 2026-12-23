<?php

require_once 'indexinginterface.class.php';
require_once 'indexwriter.trait.php';

class IndexingResources implements IndexingInterface
{
    use ffIndexWriter;

    protected ModX $modx;
    public array $config;
    protected string $tablePrefix;
    protected string $classKey = 'modResource';

    public function __construct($modx, $config)
    {
        $this->modx = $modx;
        $this->config = $config;
        $this->initialize();
    }

    protected function initialize(): void
    {
        $this->modx->addPackage('flatfilters', MODX_BASE_PATH . 'core/components/flatfilters/model/');
        $this->tablePrefix = $this->modx->getOption('table_prefix', '', 'modx_');
    }

    public function indexConfig(): array
    {
        $offset = $this->config['offset'];
        $q = $this->getQuery();
        $total = $this->modx->getCount($this->classKey, $q);
        if ($offset >= $total) {
            return ['total' => $total, 'offset' => $offset];
        }

        // без порядка LIMIT/OFFSET может пропустить или повторить строки между шагами
        $q->sortby("`{$this->classKey}`.`id`", 'ASC');
        $q->limit($this->config['step'], $offset);
        foreach ($this->modx->getIterator($this->classKey, $q) as $resource) {
            $offset++;
            $this->indexObject($resource);
        }
        if ($offset >= $total) {
            $this->indexMissed();
        }

        return ['total' => $total, 'offset' => $offset];
    }

    /** Записи, которые появились или сдвинулись в выборке, пока шла индексация. */
    protected function indexMissed(): void
    {
        $table = $this->modx->getTableName('ffConfigResource');
        $id = (int)$this->config['id'];
        $q = $this->getQuery();
        $q->andCondition("`{$this->classKey}`.`id` NOT IN (SELECT `resource_id` FROM {$table} WHERE `config_id` = {$id})");
        foreach ($this->modx->getIterator($this->classKey, $q) as $resource) {
            $this->indexObject($resource);
        }
    }

    protected function indexObject(object $resource): void
    {
        if ($resourceData = $this->getResourceData($resource)) {
            $this->indexResource($resourceData);
        }
    }

    protected function getQuery(): xPDOQuery_mysql
    {
        $allowedTpls = $this->modx->getOption('ff_allowed_tpls', '', '');
        $q = $this->modx->newQuery($this->classKey);
        $q->where(['deleted' => false, 'published' => true]);
        if ($allowedTpls) {
            $q->andCondition("`template` IN ({$allowedTpls})");
        }
        if (!empty($this->config['parents'])) {
            $q = $this->addParentConditions(explode(',', $this->config['parents']), $q);
        }

        $this->modx->invokeEvent('ffOnGetIndexingQuery', [
            'configData' => $this->config,
            'query' => $q,
        ]);

        return $q;
    }

    protected function addParentConditions(array $parents, xPDOQuery_mysql $query): xPDOQuery_mysql
    {
        $query->andCondition(['parent:IN' => $this->getParentTree($parents)]);
        return $query;
    }

    /** @return int[] категории вместе с вложенными */
    protected function getParentTree(array $parents): array
    {
        foreach ($parents as $id) {
            if ($parent = $this->modx->getObject('modResource', $id)) {
                $parents = array_merge($parents, $this->modx->getChildIds($id, 10, ['context' => $parent->get('context_key')]));
            }
        }
        return array_values(array_unique(array_map('intval', $parents)));
    }

    public function getResourceData(object $resource): array
    {
        $resourceData = $resource->toArray();
        return array_merge($this->getUserFields($resourceData['createdby']), $resourceData, $this->getResourceTVs($resourceData['id']));
    }

    protected function getResourceTVs(int $rid): array
    {
        $resourceTvs = [];

        $q = $this->modx->newQuery('modTemplateVar');
        $q->leftJoin('modTemplateVarResource', 'TemplateVarResources');
        $q->select(['modTemplateVar.name as name', 'TemplateVarResources.value as value']);
        $q->where(['TemplateVarResources.contentid' => $rid]);

        $tstart = microtime(true);
        if ($q->prepare() && $q->stmt->execute()) {
            $this->modx->queryTime += microtime(true) - $tstart;
            $this->modx->executedQueries++;
            while ($tv = $q->stmt->fetch(PDO::FETCH_ASSOC)) {
                $value = $tv['value'];
                if (is_string($value) && strpos($value, '[{') !== false) {
                    $arr = $this->decodeJsonValue(json_decode($value, 1) ?: []); // преобразуем поля типа migx в массив
                    foreach ($arr as $key => $val) {
                        unset($arr[$key]['MIGX_id']);
                    }
                    $resourceTvs[$tv['name']] = $arr;
                } else {
                    $resourceTvs[$tv['name']] = explode('||', $value);
                }
            }
        }

        // $this->modx->log(1, print_r($resourceTvs,1));
        return $resourceTvs;
    }

    protected function decodeJsonValue(array $value): array
    {
        foreach ($value as $key => $item) {
            if (!is_array($item)) {
                continue;
            }
            foreach ($item as $k => $v) {
                if (is_string($v) && strpos($v, '[{') !== false) {
                    $item[$k] = json_decode($v, 1); // преобразуем поля типа migx в массив
                    if(!is_array($item[$k])) continue;
                    $this->decodeJsonValue($item[$k]);
                }
            }
            $value[$key] = $item;
        }

        return $value;
    }

    protected function getUserFields(int $user_id): array
    {
        $output = [];
        if (!$user_id) return $output;
        $userExludeFields = [
            'cachepwd',
            'remote_key',
            'remote_data',
            'hash_class',
            'session_stale',
            'password',
            'salt'
        ];
        $q = $this->modx->newQuery('modUser');
        $q->leftJoin('modUserProfile', 'Profile');
        $q->select($this->modx->getSelectColumns('modUser', 'modUser', '', $userExludeFields, true));
        $q->select($this->modx->getSelectColumns('modUserProfile', 'Profile', '', ['id', 'sessionid'], true));
        $q->where(['modUser.id' => $user_id]);
        $q->prepare();
        $tstart = microtime(true);
        if ($q->stmt->execute()) {
            $this->modx->queryTime += microtime(true) - $tstart;
            $this->modx->executedQueries++;
            if($result = $q->stmt->fetch(PDO::FETCH_ASSOC)){
                $extended = json_decode((string)$result['extended'], 1) ?: [];
                $output = array_merge($result, $extended);
                unset($output['id'], $output['extended']);
            }
        }

        return $output;
    }

    public function indexResource(array $resourceData): void
    {
        $resourceData['rid'] = $resourceData['id'];
        unset($resourceData['id']);
        $filters = !is_array($this->config['filters']) ? json_decode($this->config['filters'], 1) : $this->config['filters'];
        $keys = $this->getFiltersKeys($filters, $resourceData);
        $className = "ffIndex{$this->config['id']}";

        $this->deleteIndexes($className, (int)$resourceData['rid']);
        [$indexes, $arrays] = $this->getIndexedData($resourceData, $keys, $filters);

        if (!empty($arrays)) {
            $combinations = $this->getCombinations($arrays);
            foreach ($combinations as $combination) {
                $combination = $this->prepareCombination(array_merge($indexes, $combination), $filters);
                $this->addIndexes($className, $combination);
            }
        } else {
            $this->addIndexes($className, $indexes);
        }

        $data = [
            'resource_id' => $resourceData['rid'],
            'config_id' => $this->config['id'],
        ];
        $this->addBinding($data);

        //$this->modx->log(1, print_r($resourceData['rid'], 1));
    }

    protected function getFiltersKeys(array $filters, array $resourceData): array
    {
        $keys = ['rid'];
        foreach ($filters as $key => $data) {
            $key = (string)$key;
            if (isset($resourceData[$key])) {
                $keys[] = $key;
                continue;
            }
            // MIGX-подполе имеет вид {tvName}_{field}, но имя TV само может содержать
            // подчёркивания (fft_specs -> fft_specs_size), поэтому explode('_')[0] неверен.
            // Ищем ключ данных, который является префиксом и держит MIGX-массив.
            $matched = null;
            foreach ($resourceData as $rk => $rv) {
                if (is_array($rv) && strpos($key, $rk . '_') === 0) {
                    $matched = (string)$rk;
                    break;
                }
            }
            $keys[] = $matched !== null ? $matched : $key;
        }
        return $keys;
    }

    protected function getIndexedData(array $resourceData, array $keys, array $filters): array
    {
        $arrays = $indexes = [];

        foreach ($resourceData as $key => $value) {
            if (!in_array($key, $keys)) continue;

            $this->modx->invokeEvent('ffOnBeforeSetIndexValue', [
                'key' => $key,
                'value' => $value,
                'FlatFilters' => $this
            ]);
            $value = ($this->modx->event->returnedValues['value'] ?? null) ?: $value;

            if (is_array($value)) {
                $arrays[$key] = $value;
            } else {
                if ($key !== 'rid' && $filters[$key]['field_type'] === 'timestamp') {
                    $value = $value ?: '01-01-1971 00:00:00';
                    $value = !is_numeric($value) ? strtotime($value) : $value;
                }
                if ($key !== 'rid' && in_array($filters[$key]['field_type'], ['int', 'decimal'])) {
                    $value = $value ?? 0;
                }

                $indexes[$key] = $value;
            }
        }
        return [$indexes, $arrays];
    }

    protected function prepareCombination(array $combination, array $filters): array
    {
        foreach ($combination as $key => $val) {
            if ($key !== 'rid' && $filters[$key]['field_type'] === 'timestamp') {
                $val = $val ?: '01-01-1971 00:00:00';
                $combination[$key] = !is_numeric($val) ? strtotime($val) : $val;
            }
            if (!is_array($val)) continue;
            foreach ($val as $k => $v) {
                $combination["{$key}_{$k}"] = $v;
            }
            unset($combination[$key]);
        }

        return $combination;
    }
}
