<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Settings
{
    public static function get(string $key, ?string $default = null): ?string
    {
        try {
            if (!Schema::hasTable('app_settings')) {
                return $default;
            }
            $row = DB::table('app_settings')->where('setting_key', $key)->first();
            return $row ? (string) $row->setting_value : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public static function set(string $key, ?string $value): void
    {
        DB::table('app_settings')->updateOrInsert(
            ['setting_key' => $key],
            ['setting_value' => $value, 'updated_at' => now()]
        );
    }

    public static function bool(string $key, bool $default = true): bool
    {
        $v = self::get($key, $default ? '1' : '0');
        return in_array($v, ['1', 'true', 'on', 'yes'], true);
    }

    public static function isSuperAdmin($user): bool
    {
        if (!$user) {
            return false;
        }
        try {
            // Definisi kanonik aplikasi: roles.is_super lewat PermissionService.
            return app(\App\Services\Access\PermissionService::class)->isSuperAdmin($user);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
