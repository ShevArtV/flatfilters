<?php

require_once dirname(__DIR__, 2) . '/classes/request.class.php';

/** Запись индекса одной записи: сочетания значений, строки индекса, привязка к конфигурации. */
trait ffIndexWriter
{
    /** @var array хэши строк индекса текущей записи */
    protected array $written = [];

    protected function getCombinations(array $arrays): array
    {
        $result = [];
        $max = ffRequest::setting($this->modx, 'ff_max_combinations', 5000);

        foreach ($arrays as $key => $values) {
            if (empty($values)) {
                continue;
            }
            $room = max(1, intdiv($max, max(1, count($result))));
            if (count($values) > $room) {
                $this->modx->log(modX::LOG_LEVEL_ERROR, "[FlatFilters] Поле {$key}: сочетаний значений больше {$max} "
                    . '(настройка ff_max_combinations), лишние значения не проиндексированы');
                $values = array_slice($values, 0, $room);
            }
            if (empty($result)) {
                foreach ($values as $value) {
                    $result[] = [$key => $value];
                }
                continue;
            }
            $next = [];
            foreach ($result as $item) {
                foreach ($values as $value) {
                    $item[$key] = $value;
                    $next[] = $item;
                }
            }
            $result = $next;
        }

        return $result;
    }

    protected function deleteIndexes(string $className, int $rid): void
    {
        $this->written = [];
        $this->modx->exec('DELETE FROM ' . $this->modx->getTableName($className) . " WHERE `rid` = {$rid}");
    }

    /** Прежние строки записи к этому моменту удалены, повторы внутри неё отсеиваются здесь. */
    protected function addIndexes(string $className, array $indexes): void
    {
        foreach ($indexes as $key => $value) {
            if (is_string($value)) {
                $indexes[$key] = ffRequest::cut($value);
            }
        }
        $index = $this->modx->newObject($className);
        $index->fromArray($indexes);
        // повтор определяем по тому, что попадёт в таблицу: лишние ключи fromArray отбрасывает
        $hash = md5(serialize($index->toArray()));
        if (isset($this->written[$hash])) {
            return;
        }
        $this->written[$hash] = true;
        if (!$index->save()) {
            throw new RuntimeException("строка индекса записи {$indexes['rid']} не сохранена");
        }
    }

    protected function addBinding(array $data): void
    {
        $this->modx->exec(sprintf(
            'INSERT IGNORE INTO %s (`resource_id`, `config_id`) VALUES (%d, %d)',
            $this->modx->getTableName('ffConfigResource'),
            $data['resource_id'],
            $data['config_id']
        ));
    }
}
