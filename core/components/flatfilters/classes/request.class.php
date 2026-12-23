<?php

require_once __DIR__ . '/filterschema.class.php';

/** Чтение параметров выдачи из запроса с пределами из системных настроек. */
class ffRequest
{
    protected modX $modx;
    protected array $data;

    public function __construct(modX $modx, array $data)
    {
        $this->modx = $modx;
        $this->data = $data;
    }

    public static function setting(modX $modx, string $key, int $default): int
    {
        $value = (int)$modx->getOption($key, null, $default);
        return $value > 0 ? $value : $default;
    }

    /** Предел действует на число из запроса; limit, заданный в вызове сниппета, не меняется. */
    public function limit(int $configured): int
    {
        if (isset($this->data['limit'])) {
            $configured = min($configured, self::setting($this->modx, 'ff_max_limit', 100));
        }
        return $configured > 0 ? $configured : 10;
    }

    public function page(string $key): int
    {
        $page = is_scalar($this->data[$key] ?? null) ? (int)$this->data[$key] : 1;
        return max(1, min($page, self::setting($this->modx, 'ff_max_page', 10000)));
    }

    public function sort(): array
    {
        $sortby = $this->data['sortby'] ?? null;
        if (!is_string($sortby) || $sortby === '') {
            return [];
        }
        $parts = explode('|', $sortby);
        return [$parts[0] => $parts[1] ?? 'ASC'];
    }

    /**
     * Значение фильтра: строка либо плоский список строк. Запятая внутри значения
     * в адресе страницы экранируется обратной чертой.
     *
     * @return string|array|null
     */
    public function value(string $key, bool $list)
    {
        $value = $this->data[$key] ?? null;
        if (!$value) {
            return null;
        }
        if (is_array($value)) {
            return $this->clean($value);
        }
        if (!is_scalar($value)) {
            return null;
        }
        return $list ? $this->clean(self::split((string)$value)) : self::cut((string)$value);
    }

    public static function split(string $value): array
    {
        return array_map(function ($part) {
            return str_replace('\\,', ',', $part);
        }, preg_split('/(?<!\\\\),/', $value));
    }

    public static function cut(string $value): string
    {
        return mb_substr($value, 0, ffFilterSchema::VARCHAR_LENGTH, 'UTF-8');
    }

    protected function clean(array $values): array
    {
        $values = array_slice(array_filter($values, 'is_scalar'), 0, self::setting($this->modx, 'ff_max_values', 200));
        return array_map(function ($value) {
            return self::cut((string)$value);
        }, array_values($values));
    }
}
