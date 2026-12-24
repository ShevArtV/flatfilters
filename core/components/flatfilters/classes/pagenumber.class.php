<?php

/** Номер страницы: список, номер и пагинация должны говорить об одной и той же странице. */
class ffPageNumber
{
    /**
     * Повторяет правило SendIt::paginationHandler(): страница из запроса остаётся, если параметры
     * показа не менялись или показов ещё не было; иначе SendIt начинает с первой.
     *
     * @param array $params параметры, с которыми SendIt продолжит работу после OnBeforePageRender
     * @param string $shownHash хэш прошлого показа из сессии SendIt
     */
    public static function isKept(array $params, string $shownHash): bool
    {
        if ($shownHash === '') {
            return true;
        }
        $names = !empty($params['hashParams']) ? explode(',', $params['hashParams']) : [];
        $names = array_unique(array_merge(['pagination', 'limit', 'presetName'], $names));
        $values = array_filter($params, function ($name) use ($names) {
            return in_array((string)$name, $names, true);
        }, ARRAY_FILTER_USE_KEY);

        return $shownHash === md5(json_encode($values));
    }

    public static function last(int $total, int $limit): int
    {
        return max(1, (int)ceil($total / max(1, $limit)));
    }
}
