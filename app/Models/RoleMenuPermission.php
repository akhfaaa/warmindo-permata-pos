<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class RoleMenuPermission extends Model
{
    use SoftDeletes;
    public const CACHE_KEY = 'role_menu_permissions_map_v1';

    protected $fillable = [
        'role',
        'allowed_menus',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'allowed_menus' => 'array',
        ];
    }

    public static function map(): array
    {
        try {
            if (Cache::has(self::CACHE_KEY)) {
                return Cache::get(self::CACHE_KEY);
            }

            if (! Schema::hasTable('role_menu_permissions')) {
                return User::DEFAULT_ROLE_MENUS;
            }

            $rows = static::query()->get();
            $map = User::DEFAULT_ROLE_MENUS;

            foreach ($rows as $row) {
                $roleKey = strtoupper(trim((string) $row->role));
                $map[$roleKey] = is_array($row->allowed_menus)
                    ? array_values($row->allowed_menus)
                    : [];
            }

            // Administrator selalu memiliki seluruh menu tanpa terkecuali
            $map[User::ROLE_ADMINISTRATOR] = array_keys(User::AVAILABLE_MENUS);

            Cache::put(self::CACHE_KEY, $map, 300);

            return $map;
        } catch (\Throwable $e) {
            return User::DEFAULT_ROLE_MENUS;
        }
    }

    public static function menusForRole(string $role): array
    {
        $normalized = strtoupper(trim($role));

        if ($normalized === User::ROLE_ADMINISTRATOR) {
            return array_keys(User::AVAILABLE_MENUS);
        }

        $validKeys = array_keys(User::AVAILABLE_MENUS);
        $configured = self::map()[$normalized] ?? (User::DEFAULT_ROLE_MENUS[$normalized] ?? []);

        return array_values(array_intersect($configured, $validKeys));
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
