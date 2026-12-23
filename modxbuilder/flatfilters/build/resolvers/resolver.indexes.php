<?php
/**
 * Обновление: файлы модели из архива не знают о таблицах индексов сайта — собираем их заново,
 * а модели индексов без конфигурации (их приносили прежние архивы) удаляем.
 *
 * @var xPDOTransport $transport
 * @var array $options
 */
if ($transport->xpdo && $options[xPDOTransport::PACKAGE_ACTION] === xPDOTransport::ACTION_UPGRADE) {
    /** @var modX $modx */
    $modx = $transport->xpdo;
    $corePath = MODX_CORE_PATH . 'components/flatfilters/';
    require_once $corePath . 'classes/indextable.class.php';
    $modx->addPackage('flatfilters', $corePath . 'model/');
    foreach (glob($corePath . 'model/flatfilters/{,mysql/}ffindex*.php', GLOB_BRACE) ?: [] as $file) {
        $id = preg_match('/^ffindex(\d+)\./', basename($file), $match) ? (int)$match[1] : 0;
        if ($id && !$modx->getCount('ffConfiguration', $id)) {
            @unlink($file);
        }
    }
    $configuration = $modx->getObject('ffConfiguration', ['id:>' => 0]);
    if ($configuration) {
        (new ffIndexTable($modx, (int)$configuration->get('id')))->rebuildModel();
    }
}

return true;
