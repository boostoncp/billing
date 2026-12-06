<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Authentication manager for Admin Staff and Client accounts.
 */
final class Auth
{
    private const ADMIN_SESSION_KEY = '_booston_admin';
    private const CLIENT_SESSION_KEY = '_booston_client';

    public static function hashPassword(string $password): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_hash($password, $algo);
    }

    public static function verifyPassword(string $password, string $hash): bool
    {
        if (password_verify($password, $hash)) {
            return true;
        }
        // Legacy WHMCS 5/6/7 salted MD5 format: md5($salt . $pw):$salt
        if (str_contains($hash, ':') && !str_starts_with($hash, '$')) {
            $parts = explode(':', $hash, 2);
            $digest = $parts[0];
            $salt   = $parts[1] ?? '';
            if (strlen($digest) === 32 && ctype_xdigit($digest)) {
                return hash_equals(strtolower($digest), md5($salt . $password))
                    || hash_equals(strtolower($digest), md5($password . $salt));
            }
            if (strlen($digest) === 64 && ctype_xdigit($digest)) {
                return hash_equals(strtolower($digest), hash('sha256', $salt . $password));
            }
        }
        return false;
    }

    public static function attemptAdmin(string $usernameOrEmail, string $password): bool
    {
        return self::attemptAdminStatus($usernameOrEmail, $password) === 'ok';
    }

    public static function attemptAdminStatus(string $usernameOrEmail, string $password): string
    {
        $maxAttempts = max(0, (int) Settings::get('admin_login_max_attempts', '5'));
        $lockMins    = max(1, (int) Settings::get('admin_login_lockout_mins', '15'));
        $rateKey     = 'auth:admin_fail:' . md5(client_ip());
        if ($maxAttempts > 0) {
            $failCount = (int) Cache::get($rateKey, 0);
            if ($failCount >= $maxAttempts) {
                return 'locked';
            }
        }

        $admin = Database::fetchOne(
            'SELECT a.id, a.role_id, a.username, a.email, a.password_hash, a.first_name, a.last_name, a.status, a.two_factor_secret, r.name AS role_name, r.permissions
             FROM admins a
             LEFT JOIN admin_roles r ON r.id = a.role_id
             WHERE (a.username = :u1 OR a.email = :u2) LIMIT 1',
            ['u1' => $usernameOrEmail, 'u2' => $usernameOrEmail]
        );

        if (!$admin || $admin['status'] !== 'active' || !self::verifyPassword($password, (string) $admin['password_hash'])) {
            if ($maxAttempts > 0) {
                $failCount = (int) Cache::get($rateKey, 0) + 1;
                Cache::set($rateKey, $failCount, $lockMins * 60);
            }
            return 'fail';
        }

        Cache::forget($rateKey);

        if (!empty($admin['two_factor_secret'])) {
            $_SESSION['_booston_pending_2fa'] = [
                'admin_id' => (int) $admin['id'],
                'expires'  => time() + 300,
            ];
            return '2fa';
        }

        self::completeAdminLogin($admin);
        return 'ok';
    }

    public static function completeAdminLoginById(int $adminId): bool
    {
        $admin = Database::fetchOne(
            'SELECT a.id, a.role_id, a.username, a.email, a.first_name, a.last_name, a.status, r.name AS role_name
             FROM admins a LEFT JOIN admin_roles r ON r.id = a.role_id WHERE a.id = :id AND a.status = "active" LIMIT 1',
            ['id' => $adminId]
        );
        if (!$admin) {
            return false;
        }
        self::completeAdminLogin($admin);
        return true;
    }

    private static function completeAdminLogin(array $admin): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION[self::ADMIN_SESSION_KEY] = [
            'id'         => (int) $admin['id'],
            'role_id'    => (int) $admin['role_id'],
            'role_name'  => (string) ($admin['role_name'] ?? 'Administrator'),
            'username'   => (string) $admin['username'],
            'email'      => (string) $admin['email'],
            'first_name' => (string) $admin['first_name'],
            'last_name'  => (string) $admin['last_name'],
            'login_at'   => time(),
        ];

        Database::execute(
            'UPDATE admins SET last_login_at = NOW(), last_login_ip = :ip WHERE id = :id',
            ['ip' => client_ip(), 'id' => (int) $admin['id']]
        );

        Database::execute(
            'INSERT INTO activity_logs (admin_id, description, ip_address, created_at) VALUES (:aid, :desc, :ip, NOW())',
            ['aid' => (int) $admin['id'], 'desc' => 'Admin logged in: ' . $admin['username'], 'ip' => client_ip()]
        );
    }

    public static function admin(): ?array
    {
        $data = $_SESSION[self::ADMIN_SESSION_KEY] ?? null;
        return is_array($data) ? $data : null;
    }

    public static function checkAdmin(): bool
    {
        return self::admin() !== null;
    }

    public static function requireAdmin(): array
    {
        $admin = self::admin();
        if ($admin === null) {
            redirect(admin_url('login'));
        }
        return $admin;
    }

    public static function logoutAdmin(): void
    {
        unset($_SESSION[self::ADMIN_SESSION_KEY]);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function attemptClient(string $email, string $password): bool
    {
        return self::attemptClientStatus($email, $password) === 'ok';
    }

    public static function attemptClientStatus(string $email, string $password): string
    {
        $client = Database::fetchOne(
            'SELECT id, first_name, last_name, email, password_hash, status, two_factor_secret, email_verified FROM clients WHERE email = :e LIMIT 1',
            ['e' => $email]
        );
        if (!$client || $client['status'] === 'Closed') {
            return 'fail';
        }
        if (!self::verifyPassword($password, (string) $client['password_hash'])) {
            return 'fail';
        }
        if (!str_starts_with((string) $client['password_hash'], '$')) {
            Database::execute('UPDATE clients SET password_hash = :ph WHERE id = :id', [
                'ph' => self::hashPassword($password),
                'id' => (int) $client['id'],
            ]);
        }
        if (Settings::get('enable_email_verification', '1') === '1'
            && Settings::get('require_email_verify_login', '0') === '1'
            && isset($client['email_verified']) && (int) $client['email_verified'] === 0) {
            $_SESSION['_booston_unverified_email'] = (string) $client['email'];
            $_SESSION['_booston_unverified_cid']   = (int) $client['id'];
            return 'unverified';
        }
        if (!empty($client['two_factor_secret'])) {
            $_SESSION['_booston_client_pending_2fa'] = [
                'client_id' => (int) $client['id'],
                'expires'   => time() + 300,
            ];
            return '2fa';
        }
        self::setClientSession($client);
        return 'ok';
    }

    public static function loginClientById(int $clientId): void
    {
        $client = Database::fetchOne(
            'SELECT id, first_name, last_name, email, status FROM clients WHERE id = :id LIMIT 1',
            ['id' => $clientId]
        );
        if ($client) {
            self::setClientSession($client);
        }
    }

    private static function setClientSession(array $client): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION[self::CLIENT_SESSION_KEY] = [
            'id'         => (int) $client['id'],
            'first_name' => (string) $client['first_name'],
            'last_name'  => (string) $client['last_name'],
            'email'      => (string) $client['email'],
        ];
        Database::execute(
            'UPDATE clients SET last_login_at = NOW(), last_login_ip = :ip WHERE id = :id',
            ['ip' => client_ip(), 'id' => (int) $client['id']]
        );
    }

    public static function client(): ?array
    {
        $data = $_SESSION[self::CLIENT_SESSION_KEY] ?? null;
        return is_array($data) ? $data : null;
    }

    public static function checkClient(): bool
    {
        return self::client() !== null;
    }

    public static function requireClient(): array
    {
        $client = self::client();
        if ($client === null) {
            redirect(app_url('login'));
        }
        return $client;
    }

    public static function logoutClient(): void
    {
        unset($_SESSION[self::CLIENT_SESSION_KEY]);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
