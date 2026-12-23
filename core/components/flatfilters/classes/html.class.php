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
}
