<?php

/**
 * Единая проверка прав пакета: только контекст mgr, только вошедший в админку пользователь
 * и только с правом пакета.
 */
final class ffAccess
{
    const VIEW = 'flatfilters_view';
    const MANAGE = 'flatfilters_manage';

    public static function allowed(modX $modx, string $permission): bool
    {
        $context = $modx->context;
        $user = $modx->user;

        return $permission !== ''
            && $context !== null && $context->get('key') === 'mgr'
            && $user !== null && (int)$user->get('id') > 0 && $user->hasSessionContext('mgr')
            && (bool)$modx->hasPermission($permission);
    }
}

/** Подключается в каждом процессоре пакета; право задаёт метод ffPermission(). */
trait ffProcessorAccess
{
    abstract protected function ffPermission(): string;

    public function getLanguageTopics()
    {
        return ['flatfilters:default'];
    }

    public function checkPermissions()
    {
        $this->permission = $this->ffPermission();
        return ffAccess::allowed($this->modx, $this->ffPermission());
    }
}
