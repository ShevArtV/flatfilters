<?php
/**
 * Полный список системных настроек пакета: значения не зависят от сайта, на котором идёт сборка.
 *
 * @var modxBuilder $this
 * @var string $namespace
 */
require_once $this->config['source_core'] . 'classes/privatefields.class.php';

$list = [
    // ключ => [значение, тип поля, раздел]
    'ff_allowed_tpls' => ['', 'textfield', 'default'],
    'ff_connector' => ['ffConnector', 'textfield', 'default'],
    'ff_debug' => ['1', 'combo-boolean', 'default'],
    'ff_js_config_path' => ['./flatfilters.inc.js', 'textfield', 'default'],
    'ff_js_path' => ['assets/components/flatfilters/js/web/flatfilters.js', 'textfield', 'default'],
    'ff_log_level' => ['error', 'textfield', 'default'],
    'ff_path_to_types' => ['components/flatfilters/types.inc.php', 'textfield', 'default'],
    'ff_preset_names' => [
        '{"filtering":"flatfilters","disabling":"ff_disabling","total":"ff_total"}', 'textfield', 'default',
    ],
    'ff_resource_types' => ['resources,products', 'textfield', 'default'],
    'ff_show_groups_panel_for' => ['customers', 'textfield', 'default'],
    'ff_show_parents_panel_for' => ['resources,products', 'textfield', 'default'],
    'ff_tpls' => ['', 'textfield', 'default'],
    'ff_user_types' => ['customers', 'textfield', 'default'],
    'ff_max_limit' => ['100', 'numberfield', 'limits'],
    'ff_max_page' => ['10000', 'numberfield', 'limits'],
    'ff_max_values' => ['200', 'numberfield', 'limits'],
    'ff_session_max_ids' => ['20000', 'numberfield', 'limits'],
    'ff_max_combinations' => ['5000', 'numberfield', 'limits'],
    'ff_private_fields' => [ffPrivateFields::DEFAULTS, 'textarea', 'output'],
    'ff_check_published' => ['1', 'combo-boolean', 'output'],
    'ff_check_context' => ['0', 'combo-boolean', 'output'],
    'ff_stock_field' => ['', 'textfield', 'output'],
];

$settings = [];
foreach ($list as $key => [$value, $xtype, $area]) {
    /** @var modSystemSetting $setting */
    $setting = $this->modx->newObject('modSystemSetting');
    $setting->fromArray(compact('key', 'value', 'xtype', 'area', 'namespace'), '', true, true);
    $settings[] = $setting;
}

return $settings;
