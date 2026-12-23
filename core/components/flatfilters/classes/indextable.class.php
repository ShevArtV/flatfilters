<?php

require_once __DIR__ . '/filterschema.class.php';

/** Таблица индекса конфигурации: создание, изменение, удаление и модель xPDO для неё. */
class ffIndexTable
{
    protected modX $modx;
    protected int $configId;
    protected string $table;

    public function __construct(modX $modx, int $configId)
    {
        $this->modx = $modx;
        $this->configId = $configId;
        $this->table = '`' . $modx->getOption('table_prefix', null, 'modx_') . 'ff_indexes_' . $configId . '`';
    }

    public function name(): string
    {
        return $this->table;
    }

    public function exists(): bool
    {
        $stmt = $this->modx->query("SHOW TABLES LIKE '" . str_replace('_', '\\_', trim($this->table, '`')) . "'");
        return $stmt && $stmt->fetchColumn() !== false;
    }

    public function create(array $filters): bool
    {
        $lines = ['`id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT', '`rid` INT(10) UNSIGNED NOT NULL'];
        $keys = ['PRIMARY KEY (`id`)', 'KEY `rid` (`rid`)'];
        foreach ($filters as $key => $data) {
            $lines[] = $this->column($key, $data['field_type']);
            $keys[] = "KEY `{$key}` (`{$key}`)";
        }
        return $this->run("CREATE TABLE {$this->table} (" . implode(', ', array_merge($lines, $keys))
            . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='ffIndex{$this->configId}'");
    }

    /** Приводит колонки к новому описанию фильтров. */
    public function alter(array $old, array $new): bool
    {
        $parts = [];
        $columns = $this->columns();
        foreach ($new as $key => $data) {
            if (!isset($columns[$key])) {
                $parts[] = 'ADD ' . $this->column($key, $data['field_type']);
                $parts[] = "ADD KEY `{$key}` (`{$key}`)";
            } elseif (($old[$key]['field_type'] ?? null) !== $data['field_type'] || $this->isNarrow($columns[$key], $data)) {
                $parts[] = 'MODIFY COLUMN ' . $this->column($key, $data['field_type']);
            }
        }
        foreach (array_diff_key($columns, $new, ['id' => 1, 'rid' => 1]) as $key => $type) {
            $parts[] = 'DROP COLUMN `' . str_replace('`', '``', $key) . '`';
        }
        return !$parts || $this->run("ALTER TABLE {$this->table} " . implode(', ', $parts));
    }

    /** Расширяет строковые колонки таблиц, созданных прежними версиями. */
    public function widen(array $filters): bool
    {
        $parts = [];
        $columns = $this->columns();
        foreach ($filters as $key => $data) {
            if (isset($columns[$key]) && ffFilterSchema::isValidKey($key) && $this->isNarrow($columns[$key], $data)) {
                $parts[] = 'MODIFY COLUMN ' . $this->column($key, 'varchar');
            }
        }
        return !$parts || $this->run("ALTER TABLE {$this->table} " . implode(', ', $parts));
    }

    public function drop(): bool
    {
        return $this->run("DROP TABLE IF EXISTS {$this->table}");
    }

    public function rebuildModel(): void
    {
        require_once dirname(__DIR__) . '/tools/modxbuilder.class.php';
        $builder = new modxBuilder($this->modx);
        $builder->writeSchema(true, true, false);
        $builder->parseSchema();
    }

    protected function isNarrow(string $type, array $data): bool
    {
        return ($data['field_type'] ?? '') === 'varchar'
            && preg_match('/^varchar\((\d+)\)/i', $type, $m)
            && (int)$m[1] < ffFilterSchema::VARCHAR_LENGTH;
    }

    protected function column($key, string $type): string
    {
        return "`{$key}` " . ffFilterSchema::COLUMN_TYPES[$type];
    }

    protected function columns(): array
    {
        $stmt = $this->modx->query("SHOW COLUMNS FROM {$this->table}");
        return $stmt ? array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'Type', 'Field') : [];
    }

    protected function run(string $sql): bool
    {
        if ($this->modx->exec($sql) !== false) {
            return true;
        }
        $this->modx->log(modX::LOG_LEVEL_ERROR, '[FlatFilters] Таблица индекса: ' . print_r($this->modx->errorInfo(), true));
        return false;
    }
}
