<?php

require_once dirname(__DIR__, 3) . '/classes/access.class.php';

class FlatFiltersRenderChunkProcessor extends modProcessor
{
    use ffProcessorAccess;

    /** Шаблоны строк, которые запрашивает страница настройки. */
    const TEMPLATES = ['chunks/filter_table_row.tpl', 'chunks/default_filter_table_row.tpl'];

    protected function ffPermission(): string
    {
        return ffAccess::MANAGE;
    }

    public function process()
    {
        $tpl = $this->getProperty('tpl');
        if (!in_array($tpl, self::TEMPLATES, true)) {
            return $this->failure($this->modx->lexicon('ff_err_tpl'));
        }
        $this->modx->getService('flatfilters', 'FlatFilters', MODX_CORE_PATH . 'components/flatfilters/');
        $pdo = $this->modx->getService('pdoTools');
        $html = $pdo->parseChunk(
            '@INLINE ' . file_get_contents(dirname(__DIR__, 3) . '/templates/mgr/' . $tpl),
            array_filter($this->getProperties(), 'is_scalar')
        );

        return $this->success('', ['html' => $html]);
    }
}

return 'FlatFiltersRenderChunkProcessor';
