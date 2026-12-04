<?php
declare(strict_types=1);

namespace App\Core;

/**
 * WHMCS-compatible hook engine for includes/hooks/*.php.
 */
final class HookEngine
{
    /** @var array<string, array<int, array<int, callable>>> */
    private static array $hooks = [];

    public static function loadAll(): void
    {
        $dir = base_path('includes/hooks');
        if (is_dir($dir)) {
            foreach (glob($dir . DIRECTORY_SEPARATOR . '*.php') ?: [] as $file) {
                require_once $file;
            }
        }
        foreach (\App\Services\ModuleLoader::activeAddonModules() as $addon) {
            $hookFile = base_path("modules/addons/{$addon}/hooks.php");
            if (is_file($hookFile)) {
                WhmcsBridge::includeModule($hookFile);
            }
        }
    }

    public static function register(string $hookName, int $priority, callable $callback): void
    {
        self::$hooks[$hookName][$priority][] = $callback;
    }

    public static function run(string $hookName, array $vars = []): array
    {
        if (empty(self::$hooks[$hookName])) {
            return [];
        }
        $buckets = self::$hooks[$hookName];
        ksort($buckets);
        $results = [];
        foreach ($buckets as $callbacks) {
            foreach ($callbacks as $cb) {
                $res = $cb($vars);
                if ($res !== null) {
                    $results[] = $res;
                }
            }
        }
        return $results;
    }
}
