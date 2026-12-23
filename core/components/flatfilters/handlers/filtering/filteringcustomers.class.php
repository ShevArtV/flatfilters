<?php

require_once 'filteringresources.class.php';

class FilteringCustomers extends FilteringResources
{
    protected string $resourcesProp = 'users';

    protected function getVisibilitySQL(): string
    {
        return $this->modx->getOption('ff_check_published', null, true)
            ? 'SELECT `id` FROM ' . $this->modx->getTableName('modUser') . ' WHERE `active` = 1'
            : '';
    }

    protected function getOutputSQL(string $rids): string
    {
        $userTableName = $this->modx->getTableName('modUser');
        $profileTableName = $this->modx->getTableName('modUserProfile');
        return "SELECT `User`.`id` FROM $userTableName User JOIN $profileTableName Profile ON User.id = Profile.internalKey WHERE `User`.`id` IN ($rids)";
    }

}
