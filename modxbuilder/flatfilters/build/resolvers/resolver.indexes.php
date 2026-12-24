<?php
/**
 * Обновление и повторная установка: файлы модели из архива не знают о таблицах индексов сайта — собираем их заново,
 * а модели индексов без конфигурации (их приносили прежние архивы) удаляем.
 *
 * @var xPDOTransport $transport
 * @var array $options
 */
if ($transport->xpdo && in_array(
    $options[xPDOTransport::PACKAGE_ACTION],
    [xPDOTransport::ACTION_INSTALL, xPDOTransport::ACTION_UPGRADE],
    true
)) {
    /** @var modX $modx */
    $modx = $transport->xpdo;
    $corePath = MODX_CORE_PATH . 'components/flatfilters/';
    require_once $corePath . 'classes/indextable.class.php';
    $modx->addPackage('flatfilters', $corePath . 'model/');
    // без GLOB_BRACE: в PHP на Alpine этой константы нет
    $files = array_merge(
        glob($corePath . 'model/flatfilters/ffindex*.php') ?: [],
        glob($corePath . 'model/flatfilters/mysql/ffindex*.php') ?: []
    );
    foreach ($files as $file) {
        $id = preg_match('/^ffindex(\d+)\./', basename($file), $match) ? (int)$match[1] : 0;
        if ($id && !$modx->getCount('ffConfiguration', $id)) {
            @unlink($file);
        }
    }
    $configuration = $modx->getObject('ffConfiguration', ['id:>' => 0]);
    if ($configuration) {
        (new ffIndexTable($modx, (int)$configuration->get('id')))->rebuildModel();
    }
    // Таблицы прежних версий: строковые колонки расширяются сразу, иначе до переиндексации
    // записи с длинными значениями не сохраняются в индекс.
    foreach ($modx->getIterator('ffConfiguration') as $configuration) {
        $table = new ffIndexTable($modx, (int)$configuration->get('id'));
        $filters = json_decode((string)$configuration->get('filters'), true);
        if (is_array($filters) && $table->exists()) {
            $table->widen($filters);
        }
    }
}

return true;
