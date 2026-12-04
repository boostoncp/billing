<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Session-bound CSRF token generator and validator.
 */
final class Csrf
{
    private const SESSION_KEY = '_booston_csrf_token';

    public static function token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return '';
        }
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION[self::SESSION_KEY];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(self::token()) . '">';
    }

    public static function verify(?string $submittedToken = null): bool
    {
        if ($submittedToken === null) {
            $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
            $submittedToken = is_string($token) ? $token : null;
        }
        if ($submittedToken === null || $submittedToken === '') {
            return false;
        }
        $expected = (string) ($_SESSION[self::SESSION_KEY] ?? '');
        if ($expected === '') {
            return false;
        }
        return hash_equals($expected, $submittedToken);
    }

    public static function verifyRequest(): void
    {
        $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!self::verify(is_string($token) ? $token : null)) {
            http_response_code(419);
            exit('Invalid or expired CSRF token. Please refresh and try again.');
        }
    }
}
