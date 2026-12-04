<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Hybrid Cache Engine: uses Redis when available & enabled,
 * gracefully falls back to APCu or atomic File Cache for shared hosting.
 */
final class Cache
{
    private static ?\Redis $redis = null;
    private static bool $redisChecked = false;
    private static string $prefix = 'booston:';
    private static string $cacheDir = '';

    public static function init(array $redisConfig = [], string $cacheDir = ''): void
    {
        self::$cacheDir = $cacheDir !== '' ? rtrim($cacheDir, '/\\') : base_path('storage/cache');
        if (!is_dir(self::$cacheDir)) {
            @mkdir(self::$cacheDir, 0755, true);
        }

        if (self::$redisChecked) {
            return;
        }
        self::$redisChecked = true;

        $enabled = (bool) ($redisConfig['enabled'] ?? false);
        if (!$enabled || !class_exists('Redis')) {
            return;
        }

        try {
            $client = new \Redis();
            $host = (string) ($redisConfig['host'] ?? '127.0.0.1');
            $port = (int) ($redisConfig['port'] ?? 6379);
            $timeout = (float) ($redisConfig['timeout'] ?? 1.0);
            if (@$client->connect($host, $port, $timeout)) {
                $pass = (string) ($redisConfig['password'] ?? '');
                if ($pass !== '') {
                    $client->auth($pass);
                }
                $db = (int) ($redisConfig['db'] ?? 0);
                if ($db > 0) {
                    $client->select($db);
                }
                self::$redis = $client;
            }
        } catch (\Throwable) {
            self::$redis = null;
        }
    }

    public static function driver(): string
    {
        if (self::$redis !== null) {
            return 'redis';
        }
        if (function_exists('apcu_enabled') && apcu_enabled()) {
            return 'apcu';
        }
        return 'file';
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $fullKey = self::$prefix . $key;

        if (self::$redis !== null) {
            try {
                $val = self::$redis->get($fullKey);
                if ($val === false) {
                    return $default;
                }
                $decoded = json_decode((string) $val, true);
                return $decoded === null && json_last_error() !== JSON_ERROR_NONE ? $default : $decoded;
            } catch (\Throwable) {
                // fallback below
            }
        }

        if (function_exists('apcu_enabled') && apcu_enabled()) {
            $ok = false;
            $val = apcu_fetch($fullKey, $ok);
            return $ok ? $val : $default;
        }

        $file = self::filePath($fullKey);
        if (!is_file($file)) {
            return $default;
        }
        $raw = @file_get_contents($file);
        if ($raw === false) {
            return $default;
        }
        $payload = json_decode($raw, true);
        if (!is_array($payload) || !array_key_exists('exp', $payload)) {
            return $default;
        }
        if ($payload['exp'] !== 0 && $payload['exp'] < time()) {
            @unlink($file);
            return $default;
        }
        return $payload['val'] ?? $default;
    }

    public static function set(string $key, mixed $value, int $ttl = 300): bool
    {
        $fullKey = self::$prefix . $key;

        if (self::$redis !== null) {
            try {
                $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($ttl > 0) {
                    return (bool) self::$redis->setex($fullKey, $ttl, (string) $encoded);
                }
                return (bool) self::$redis->set($fullKey, (string) $encoded);
            } catch (\Throwable) {
                // fallback below
            }
        }

        if (function_exists('apcu_enabled') && apcu_enabled()) {
            return apcu_store($fullKey, $value, $ttl);
        }

        $file = self::filePath($fullKey);
        $payload = json_encode([
            'exp' => $ttl > 0 ? time() + $ttl : 0,
            'val' => $value,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return @file_put_contents($file, (string) $payload, LOCK_EX) !== false;
    }

    public static function remember(string $key, int $ttl, callable $callback): mixed
    {
        $sentinel = new \stdClass();
        $cached = self::get($key, $sentinel);
        if ($cached !== $sentinel) {
            return $cached;
        }
        $value = $callback();
        self::set($key, $value, $ttl);
        return $value;
    }

    public static function forget(string $key): void
    {
        $fullKey = self::$prefix . $key;
        if (self::$redis !== null) {
            try {
                self::$redis->del($fullKey);
            } catch (\Throwable) {
            }
        }
        if (function_exists('apcu_enabled') && apcu_enabled()) {
            apcu_delete($fullKey);
        }
        $file = self::filePath($fullKey);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private static function filePath(string $fullKey): string
    {
        $dir = self::$cacheDir !== '' ? self::$cacheDir : base_path('storage/cache');
        return $dir . DIRECTORY_SEPARATOR . sha1($fullKey) . '.cache.json';
    }
}
