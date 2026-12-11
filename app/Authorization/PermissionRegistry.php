<?php

namespace App\Authorization;

class PermissionRegistry
{
    /**
     * Application permission catalog, keyed by permanent permission key.
     *
     * @return array<string, array{resource: string, name?: string, page_key?: string, category?: string, action?: string, sort_order?: int, global_only?: bool}>
     */
    public static function permissions(): array
    {
        return config('authorization.permissions', []);
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::permissions());
    }
}
