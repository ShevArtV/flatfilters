<?php
/**
 * Права пакета: flatfilters_view (список конфигураций) и flatfilters_manage (создание, правка, удаление, индексация).
 * Политика назначается группе Administrator в контексте mgr; остальным группам менеджеров — вручную.
 *
 * @var xPDOTransport $transport
 * @var array $options
 */
if (!$transport->xpdo || !in_array(
    $options[xPDOTransport::PACKAGE_ACTION],
    [xPDOTransport::ACTION_INSTALL, xPDOTransport::ACTION_UPGRADE, xPDOTransport::ACTION_UNINSTALL],
    true
)) {
    return true;
}

/** @var modX $modx */
$modx = $transport->xpdo;
if ($options[xPDOTransport::PACKAGE_ACTION] === xPDOTransport::ACTION_UNINSTALL) {
    if ($policy = $modx->getObject('modAccessPolicy', ['name' => 'FlatFiltersManager'])) {
        $modx->removeCollection('modAccessContext', ['policy' => (int)$policy->get('id')]);
        $policy->remove();
    }
    if ($template = $modx->getObject('modAccessPolicyTemplate', ['name' => 'FlatFiltersTemplate'])) {
        $template->remove();
    }
    $modx->getCacheManager()->flushPermissions();
    return true;
}

$permissions = [
    'flatfilters_view' => 'FlatFilters: просмотр конфигураций',
    'flatfilters_manage' => 'FlatFilters: создание, правка, удаление и индексация',
];

$template = $modx->getObject('modAccessPolicyTemplate', ['name' => 'FlatFiltersTemplate']);
if (!$template) {
    $template = $modx->newObject('modAccessPolicyTemplate');
    $template->fromArray([
        'template_group' => 1, 'name' => 'FlatFiltersTemplate', 'description' => 'Права FlatFilters', 'lexicon' => 'permissions',
    ], '', true, true);
    $template->save();
}

foreach ($permissions as $name => $description) {
    $key = ['template' => (int)$template->get('id'), 'name' => $name];
    if (!$modx->getCount('modAccessPermission', $key)) {
        $permission = $modx->newObject('modAccessPermission');
        $permission->fromArray($key + ['description' => $description, 'value' => 1], '', true, true);
        $permission->save();
    }
}

$policy = $modx->getObject('modAccessPolicy', ['name' => 'FlatFiltersManager']);
if (!$policy) {
    $policy = $modx->newObject('modAccessPolicy');
    $policy->fromArray([
        'name' => 'FlatFiltersManager', 'description' => 'Управление FlatFilters', 'parent' => 0,
        'template' => (int)$template->get('id'), 'class' => '', 'lexicon' => 'permissions',
        'data' => array_fill_keys(array_keys($permissions), true),
    ], '', true, true);
    $policy->save();
}

if ($admins = $modx->getObject('modUserGroup', ['name' => 'Administrator'])) {
    $access = [
        'target' => 'mgr', 'principal_class' => 'modUserGroup',
        'principal' => (int)$admins->get('id'), 'policy' => (int)$policy->get('id'),
    ];
    if (!$modx->getCount('modAccessContext', $access)) {
        $acl = $modx->newObject('modAccessContext');
        $acl->fromArray($access + ['authority' => 9999], '', true, true);
        $acl->save();
    }
}
$modx->getCacheManager()->flushPermissions();

return true;
