<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Cached settings repository backed by Redis/APCu/File Cache.
 */
final class Settings
{
    private const CACHE_KEY = 'system:settings:all';
    private const CACHE_TTL = 600;

    public static function all(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, static function (): array {
            $rows = Database::fetchAll('SELECT setting_key, setting_value FROM settings');
            $map = [];
            foreach ($rows as $row) {
                $map[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
            }
            return $map;
        });
    }

    public static function get(string $key, string $default = ''): string
    {
        $all = self::all();
        return $all[$key] ?? $default;
    }

    public static function set(string $key, string $value): void
    {
        Database::execute(
            'INSERT INTO settings (setting_key, setting_value, updated_at)
             VALUES (:k, :v, NOW())
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()',
            ['k' => $key, 'v' => $value]
        );
        Cache::forget(self::CACHE_KEY);
    }
}
