<?php

require_once dirname(__DIR__, 3) . '/classes/access.class.php';

class FlatFiltersGetSuggestionsProcessor extends modProcessor
{
    use ffProcessorAccess;

    /** Что можно искать со страницы настройки: класс => поля. */
    const SOURCES = [
        'modResource' => ['id', 'pagetitle', 'menutitle', 'longtitle'],
        'modUserGroup' => ['id', 'name'],
    ];
    const MAX_LIMIT = 1000;

    protected function ffPermission(): string
    {
        return ffAccess::MANAGE;
    }

    public function process()
    {
        $class = $this->getProperty('class', 'modResource');
        if (!is_string($class) || !isset(self::SOURCES[$class])) {
            return $this->failure($this->modx->lexicon('ff_err_source'));
        }
        $allowed = self::SOURCES[$class];
        $fields = array_values(array_intersect($allowed, explode(',', (string)$this->getProperty('fields', 'id'))));
        $caption = $this->getProperty('field');
        $caption = in_array($caption, $allowed, true) ? $caption : $allowed[1];
        $sort = $this->getProperty('sort');
        $sort = in_array($sort, $allowed, true) ? $sort : 'id';
        $dir = strtoupper((string)$this->getProperty('dir', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';
        $limit = (int)$this->getProperty('limit', 10);
        $limit = $limit > 0 ? min($limit, self::MAX_LIMIT) : 10;
        $value = (string)$this->getProperty('value', '');

        $c = $this->modx->newQuery($class);
        if ((int)$value) {
            $c->where(['id' => (int)$value]);
        } else {
            $where = [];
            foreach (array_diff($fields, ['id']) as $field) {
                $where[($where ? 'OR:' : '') . $field . ':LIKE'] = '%' . $value . '%';
            }
            if ($where) {
                $c->where($where);
            }
        }
        $total = $this->modx->getCount($class, $c);
        $c->select($this->modx->getSelectColumns($class, $class, '', $allowed));
        $c->sortby($class . '.' . $sort, $dir);
        $c->limit($limit, max(0, (int)$this->getProperty('start', 0)));

        $list = [];
        if ($c->prepare() && $c->stmt->execute()) {
            foreach ($c->stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $row['suggestions'] = [$row['id'] => $row[$caption]];
                $list[] = $row;
            }
        }

        return $this->outputArray($list, $total);
    }
}

return 'FlatFiltersGetSuggestionsProcessor';
