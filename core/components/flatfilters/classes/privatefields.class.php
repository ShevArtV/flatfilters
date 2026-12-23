<?php

/** Личные данные пользователей не перечисляются в значениях фильтров. */
final class ffPrivateFields
{
    const DEFAULTS = 'username,fullname,email,phone,mobilephone,fax,address,zip,dob,comment,website,photo,'
        . 'lastlogin,thislogin,logincount,failedlogincount,blockeduntil,blockedafter,remote_key,remote_data,sessionid';

    /** @return string[] ключи фильтров, значения которых не выводятся */
    public static function hidden(modX $modx, string $type, array $keys): array
    {
        $list = array_map('trim', explode(',', (string)$modx->getOption('ff_private_fields', null, self::DEFAULTS)));
        $keys = array_values(array_intersect(array_map('strval', $keys), array_filter($list)));
        $userTypes = array_map('trim', explode(',', (string)$modx->getOption('ff_user_types', null, 'customers')));
        if (!$keys || in_array($type, $userTypes, true)) {
            return $keys;
        }
        // у документа поле с таким именем может быть своим: TV «address» у магазина — не личные данные
        $own = [];
        $q = $modx->newQuery('modTemplateVar', ['name:IN' => $keys]);
        $q->select('name');
        if ($q->prepare() && $q->stmt->execute()) {
            $own = $q->stmt->fetchAll(PDO::FETCH_COLUMN);
        }
        if ($modx->getService('miniShop2')) {
            $q = $modx->newQuery('msOption', ['key:IN' => $keys]);
            $q->select('`msOption`.`key`');
            if ($q->prepare() && $q->stmt->execute()) {
                $own = array_merge($own, $q->stmt->fetchAll(PDO::FETCH_COLUMN));
            }
        }
        return array_values(array_diff($keys, $own));
    }
}
