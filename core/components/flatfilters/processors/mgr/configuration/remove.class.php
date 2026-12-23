<?php

require_once dirname(__DIR__, 3) . '/classes/configurationprocessor.trait.php';

class FlatFiltersConfigurationRemoveProcessor extends modObjectRemoveProcessor
{
    use ffConfigurationProcessor;

    public $classKey = 'ffConfiguration';
    public $objectType = 'ff_configuration';

    public function afterRemove()
    {
        $id = (int)$this->object->get('id');
        $this->modx->exec('DELETE FROM ' . $this->modx->getTableName('ffConfigResource') . " WHERE `config_id` = {$id}");
        $table = new ffIndexTable($this->modx, $id);
        $table->drop();
        $table->rebuildModel();
        return true;
    }

    public function cleanup()
    {
        return $this->success($this->modx->lexicon('ff_msg_success_remove'), $this->object);
    }
}

return 'FlatFiltersConfigurationRemoveProcessor';
