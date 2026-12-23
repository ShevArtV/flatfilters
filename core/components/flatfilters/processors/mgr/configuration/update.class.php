<?php

require_once dirname(__DIR__, 3) . '/classes/configurationprocessor.trait.php';

class FlatFiltersConfigurationUpdateProcessor extends modObjectUpdateProcessor
{
    use ffConfigurationProcessor;

    public $classKey = 'ffConfiguration';
    public $objectType = 'ff_configuration';
    protected $ffOldFilters = [];

    public function beforeSet()
    {
        $this->ffOldFilters = json_decode((string)$this->object->get('filters'), true) ?: [];
        return $this->ffPrepareProperties() && !$this->hasErrors();
    }

    public function beforeSave()
    {
        if ($this->hasErrors()) {
            return false;
        }
        $table = new ffIndexTable($this->modx, (int)$this->object->get('id'));
        $exists = $table->exists();
        $ready = $exists
            ? $table->alter($this->ffOldFilters, $this->ffFilters)
            : $table->create($this->ffFilters);
        if (!$ready) {
            $this->addFieldError('filters', $this->modx->lexicon('ff_err_table'));
            return false;
        }
        // классы модели зависят только от набора колонок
        $types = function (array $filters) {
            return array_map(function ($data) {
                return $data['field_type'] ?? '';
            }, $filters);
        };
        if (!$exists || $types($this->ffOldFilters) != $types($this->ffFilters)) {
            $table->rebuildModel();
        }
        $_SESSION['flatfilters'] = [];
        return true;
    }

    public function cleanup()
    {
        return $this->success($this->modx->lexicon('ff_msg_success_update'), $this->object);
    }
}

return 'FlatFiltersConfigurationUpdateProcessor';
