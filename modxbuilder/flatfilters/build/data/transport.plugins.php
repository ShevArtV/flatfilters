<?php
/**
 * @var modxBuilder $this
 * @var string $categoryName
 * @var string $namespace
 * @var array $categoryAttr
 */

$plugins = array();

// События плагина задаются здесь, а не на сайте сборки.
$eventNames = array(
    'OnBeforePageRender', 'OnBeforeReturnResponse', 'OnDocFormSave', 'OnDocPublished', 'OnDocUnPublished',
    'OnEmptyTrash', 'OnGetFormParams', 'OnHandleRequest', 'OnLoadWebDocument', 'OnResourceAutoPublish',
    'OnResourceDelete', 'OnResourceUndelete', 'OnUserRemove', 'OnUserRemoveFromGroup', 'OnUserSave',
);

/** @var modCategory $mainCategory */
$mainCategory = $this->modx->getObject('modCategory',array(
    'category' => $categoryName
));

if(!$mainCategory) return $plugins;

/** @var modPlugin[] $realPlugins */
$realPlugins = $mainCategory->getMany('Plugins');

if(!$realPlugins) return $plugins;

foreach($realPlugins as $realPlugin){
    /** @var modPluginEvent[] $pluginEvents */
    $pluginEvents = array();
    foreach($eventNames as $eventName){
        $pluginEvent = $this->modx->newObject('modPluginEvent');
        $pluginEvent->fromArray(array('pluginid' => 0, 'event' => $eventName, 'priority' => 0, 'propertyset' => 0), '', true, true);
        $pluginEvents[] = $pluginEvent;
    }

    /** @var modPlugin $plugin */
    $plugin = $this->modx->newObject('modPlugin');
    $pluginData = $realPlugin->toArray();
    $pluginData['id'] = 0;
    //TODO remove comment if you want make your plugin static
    $pluginData['static'] = 1;
    // Код берём из файла: копия в базе сайта сборки может отставать.
    $pluginData['plugincode'] = preg_replace('/^\s*<\?php\s*/', '', file_get_contents($this->config['root'] . $pluginData['static_file']));
    $plugin->fromArray($pluginData);
    $plugin->addMany($pluginEvents);
    $plugins[] = $plugin;
}

unset($realPlugins,$pluginData);

return $plugins;
