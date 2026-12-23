<?php

require_once dirname(__DIR__, 3) . '/classes/configurationprocessor.trait.php';

class FlatFiltersConfigurationCreateProcessor extends modObjectCreateProcessor
{
    use ffConfigurationProcessor;

    public $classKey = 'ffConfiguration';
    public $objectType = 'ff_configuration';

    public function beforeSet()
    {
        return $this->ffPrepareProperties() && !$this->hasErrors();
    }

    public function afterSave()
    {
        $table = new ffIndexTable($this->modx, (int)$this->object->get('id'));
        if (!$table->create($this->ffFilters)) {
            $this->object->remove();
            $this->addFieldError('filters', $this->modx->lexicon('ff_err_table'));
            return false;
        }
        $table->rebuildModel();
        return true;
    }

    public function cleanup()
    {
        return $this->success($this->modx->lexicon('ff_msg_success_create'), $this->object);
    }
}

return 'FlatFiltersConfigurationCreateProcessor';
