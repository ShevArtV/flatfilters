<?php

require_once dirname(__DIR__, 3) . '/classes/configurationprocessor.trait.php';

class FlatFiltersConfigurationDuplicateProcessor extends modObjectDuplicateProcessor
{
    use ffConfigurationProcessor;

    public $classKey = 'ffConfiguration';
    public $objectType = 'ff_configuration';

    public function beforeSave()
    {
        $this->newObject->set('offset', 0);
        $this->newObject->set('total', 0);
        $this->ffFilters = ffFilterSchema::parse($this->newObject->get('filters')) ?? [];
        if (!$this->ffFilters) {
            $this->addFieldError('filters', $this->modx->lexicon('ff_err_filters'));
        }
        return !$this->hasErrors();
    }

    public function afterSave()
    {
        $table = new ffIndexTable($this->modx, (int)$this->newObject->get('id'));
        if (!$table->create($this->ffFilters)) {
            $this->newObject->remove();
            $this->addFieldError('filters', $this->modx->lexicon('ff_err_table'));
            return false;
        }
        $table->rebuildModel();
        return true;
    }

    public function cleanup()
    {
        $this->newObject->set('action', 'mgr/configuration/duplicate');
        $this->newObject->set('url', $this->modx->getOption('manager_url')
            . '?a=configuration/manage&namespace=flatfilters&id=' . (int)$this->newObject->get('id'));
        return $this->success('', $this->newObject);
    }
}

return 'FlatFiltersConfigurationDuplicateProcessor';
