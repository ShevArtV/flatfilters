<?php

require_once __DIR__ . '/access.class.php';
require_once __DIR__ . '/indextable.class.php';

/** Общее для сохранения конфигурации: модель, проверка полей, фильтры по умолчанию. */
trait ffConfigurationProcessor
{
    use ffProcessorAccess;

    /** @var array проверенное описание фильтров */
    protected $ffFilters = [];

    protected function ffPermission(): string
    {
        return ffAccess::MANAGE;
    }

    public function initialize()
    {
        $this->modx->addPackage('flatfilters', MODX_CORE_PATH . 'components/flatfilters/model/');
        $this->modx->lexicon->load('flatfilters:default');
        return parent::initialize();
    }

    protected function ffPrepareProperties(): bool
    {
        $filters = ffFilterSchema::parse($this->getProperty('filters'));
        if ($filters === null) {
            $this->addFieldError('filters', $this->modx->lexicon('ff_err_filters'));
            return false;
        }
        $this->ffFilters = $filters;
        $this->setProperty('filters', json_encode($filters, JSON_UNESCAPED_UNICODE));
        $this->setProperty('default_filters', json_encode(ffFilterSchema::defaults($filters), JSON_UNESCAPED_UNICODE));
        foreach (['parents', 'groups'] as $key) {
            if ($this->getProperty($key) !== null) {
                $this->setProperty($key, ffFilterSchema::idList($this->getProperty($key)));
            }
        }
        if ($this->getProperty('step') !== null) {
            $this->setProperty('step', max(1, min(5000, (int)$this->getProperty('step'))));
        }
        return true;
    }
}
