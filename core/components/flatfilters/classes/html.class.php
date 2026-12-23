<?php

/** Экранирование значений для HTML: кавычки, теги, а также скобки тегов MODX и Fenom. */
final class ffHtml
{
    public static function escape($value): string
    {
        return is_scalar($value) ? str_replace(
            ['[', ']', '{', '}', '`'],
            ['&#91;', '&#93;', '&#123;', '&#125;', '&#96;'],
            htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        ) : '';
    }

    /** Все скалярные поля строки для подстановки в шаблон админки. */
    public static function row(array $row): array
    {
        return array_map([self::class, 'escape'], array_filter($row, 'is_scalar'));
    }

    /** JSON для вставки внутрь <script>. */
    public static function json(array $data): string
    {
        return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
