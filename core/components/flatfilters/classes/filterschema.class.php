<?php

/** Проверка описания фильтров конфигурации и подготовка фильтров по умолчанию. */
final class ffFilterSchema
{
    /** Длина строковой колонки индекса; длиннее значения одинаково режутся при записи и при отборе. */
    const VARCHAR_LENGTH = 191;

    const COLUMN_TYPES = [
        'varchar' => 'VARCHAR(191) CHARACTER SET utf8mb4 DEFAULT NULL',
        'int' => 'INT(10) UNSIGNED DEFAULT NULL',
        'decimal' => 'DECIMAL(12,2) DEFAULT NULL',
        'timestamp' => 'INT(10) NULL DEFAULT NULL',
        'tinyint' => 'TINYINT(1) UNSIGNED DEFAULT NULL',
    ];

    const SIGNS = [
        'eq' => '=',
        'gt' => '>',
        'gteq' => '>=',
        'lt' => '<',
        'lteq' => '<=',
        'in' => 'IN',
        'between' => 'BETWEEN',
    ];

    public static function isValidKey($key): bool
    {
        return (bool)preg_match('/^[A-Za-z0-9_]{1,64}$/D', (string)$key)
            && !in_array(strtolower((string)$key), ['id', 'rid'], true);
    }

    /** @return array|null null — описание фильтров некорректно */
    public static function parse($json): ?array
    {
        $filters = is_array($json) ? $json : json_decode((string)$json, true);
        if (!is_array($filters) || !$filters) {
            return null;
        }
        foreach ($filters as $key => $data) {
            if (!self::isValidKey($key) || !is_array($data)
                || !is_string($data['field_type'] ?? null)
                || !isset(self::COLUMN_TYPES[$data['field_type']])
                || !preg_match('/^[a-z_]{0,32}$/D', (string)($data['filter_type'] ?? ''))
            ) {
                return null;
            }
        }
        return $filters;
    }

    public static function defaults(array $filters): array
    {
        $defaults = [];
        foreach ($filters as $key => $data) {
            if (!isset($data['default_value'])) {
                continue;
            }
            $defaults[$key] = [
                'filter_type' => $data['filter_type'] ?? '',
                'value' => $data['default_value'],
                'sign' => self::SIGNS[$data['sign'] ?? ''] ?? '=',
            ];
        }
        return $defaults;
    }

    /** Список id через запятую → только положительные целые. */
    public static function idList($value): string
    {
        $ids = is_array($value) ? $value : explode(',', (string)$value);
        return implode(',', array_unique(array_filter(array_map('intval', $ids), function ($id) {
            return $id > 0;
        })));
    }
}
