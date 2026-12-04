<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Modular Theme Resolver for Frontend, Client Area, and Order Forms.
 * Resolves active theme from Settings with automatic fallback to default.
 */
final class Theme
{
    public static function frontend(string $view, array $data = []): void
    {
        $theme = self::sanitize(Settings::get('frontend_theme', 'default'));
        self::render("frontend/{$theme}/{$view}", "frontend/default/{$view}", $data);
    }

    public static function client(string $view, array $data = []): void
    {
        $theme = self::sanitize(Settings::get('client_theme', 'booston-default'));
        $data['clientTheme'] = $theme;
        self::render("client/themes/{$theme}/{$view}", "client/themes/booston-default/{$view}", $data);
    }

    public static function orderform(string $view, array $data = []): void
    {
        $form = self::sanitize(Settings::get('orderform_template', 'standard_cart'));
        $data['orderForm'] = $form;
        self::render("orderforms/{$form}/{$view}", "orderforms/standard_cart/{$view}", $data);
    }

    public static function listAvailable(string $type): array
    {
        $sub = match ($type) {
            'frontend'  => 'templates/frontend',
            'client'    => 'templates/client/themes',
            'orderform' => 'templates/orderforms',
            default     => '',
        };
        if ($sub === '') {
            return [];
        }
        $dir = base_path($sub);
        if (!is_dir($dir)) {
            return [];
        }
        $themes = [];
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (is_dir($dir . DIRECTORY_SEPARATOR . $entry)) {
                $themes[] = $entry;
            }
        }
        sort($themes);
        return $themes;
    }

    public static function clientLayoutPath(): string
    {
        $theme = self::sanitize(Settings::get('client_theme', 'booston-default'));
        $primary = base_path("templates/client/themes/{$theme}/layouts/main.php");
        if (is_file($primary)) {
            return $primary;
        }
        return base_path('templates/client/themes/booston-default/layouts/main.php');
    }

    private static function render(string $primaryRel, string $fallbackRel, array $data): void
    {
        $file = base_path('templates/' . ltrim($primaryRel, '/') . '.php');
        if (!is_file($file)) {
            $file = base_path('templates/' . ltrim($fallbackRel, '/') . '.php');
        }
        if (!is_file($file)) {
            throw new RuntimeException('Theme template not found: ' . $primaryRel);
        }
        extract($data, EXTR_SKIP);
        require $file;
    }

    private static function sanitize(string $name): string
    {
        $clean = preg_replace('/[^a-z0-9_-]/i', '', $name);
        return $clean !== '' ? $clean : 'default';
    }
}
