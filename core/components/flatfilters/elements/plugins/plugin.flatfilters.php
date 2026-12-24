<?php
$FF = $modx->getService('flatfilters', 'FlatFilters', MODX_CORE_PATH . 'components/flatfilters/');

switch ($modx->event->name) {
    case 'OnGetFormParams':
        if ($presetName && in_array($presetName, [$FF->presets['disabling'] ?? '', $FF->presets['total'] ?? ''], true)) {
            $SendIt->pluginParams = $FF->getFormParams();
        }
        if ($presetName) {
            require_once MODX_CORE_PATH . 'components/flatfilters/classes/pagenumber.class.php';
            $SendIt->session = ffPageNumber::forgetShown((array)$SendIt->session, $presetName, $_SERVER);
        }
        break;
    case 'OnBeforePageRender':
        if (!empty($SendIt->params['configId'])) {
            $SendIt->params = $FF->setPaginationParams($SendIt->params, $SendIt);
        }
        break;
    case 'OnBeforeReturnResponse':
        if (!empty($SendIt->params['configId'])) {
            $SendIt->params = $FF->setResponseParams($SendIt->params);
            $SendIt->response = $FF->setResponsePage($SendIt->response, (int)$SendIt->params['configId']);
        }
        break;
    case 'OnDocFormSave':
    case 'OnResourceUndelete':
    case 'OnDocPublished':
        $FF->reindexResource((int)$id);
        break;

    case 'OnResourceDelete':
    case 'OnDocUnPublished':
        $FF->removeResourceIndex((int)$id);
        break;

    case 'OnEmptyTrash':
        foreach ((array)$ids as $removedId) {
            $FF->removeResourceIndex((int)$removedId);
        }
        break;

    case 'OnResourceAutoPublish':
        foreach (['published_resources', 'unpublished_resources'] as $list) {
            foreach ($results[$list] ?? [] as $item) {
                $FF->reindexResource((int)$item['id']);
            }
        }
        break;

    case 'OnUserSave':
    case 'OnUserRemoveFromGroup':
        if ($user) {
            $FF->removeResourceIndex((int)$user->get('id'), true);
            $FF->indexingUser($user);
        }
        break;

    case 'OnUserRemove':
        if ($user) {
            $FF->removeResourceIndex((int)$user->get('id'), true);
        }
        break;

    case 'OnLoadWebDocument':
        $FF->regClientScripts($modx->resource->get('template'));
        break;

    case 'OnHandleRequest':
        $FF->setCookie();
        break;
}
