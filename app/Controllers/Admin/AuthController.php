<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\Settings;
use App\Core\Totp;

final class AuthController
{
    public function showLogin(): void
    {
        if (Auth::checkAdmin()) {
            redirect(admin_url());
        }

        view('admin/auth/login', [
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'error'       => flash('error'),
        ]);
    }

    public function login(): void
    {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            flash('error', 'Username and password are required.');
            redirect(admin_url('login'));
        }

        $res = Auth::attemptAdminStatus($username, $password);
        if ($res === 'locked') {
            $mins = max(1, (int) Settings::get('admin_login_lockout_mins', '15'));
            flash('error', "Too many failed login attempts. Try again in {$mins} minutes.");
            redirect(admin_url('login'));
        }
        if ($res === '2fa') {
            redirect(admin_url('2fa'));
        }
        if ($res !== 'ok') {
            flash('error', 'Invalid login credentials.');
            redirect(admin_url('login'));
        }

        redirect(admin_url());
    }

    public function show2fa(): void
    {
        $pending = $_SESSION['_booston_pending_2fa'] ?? null;
        if (!is_array($pending) || ($pending['expires'] ?? 0) < time()) {
            redirect(admin_url('login'));
        }
        view('admin/auth/2fa', [
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'error'       => flash('error'),
        ]);
    }

    public function verify2fa(): void
    {
        $pending = $_SESSION['_booston_pending_2fa'] ?? null;
        if (!is_array($pending) || ($pending['expires'] ?? 0) < time()) {
            redirect(admin_url('login'));
        }
        $code = trim((string) ($_POST['code'] ?? ''));
        $row  = Database::fetchOne('SELECT two_factor_secret FROM admins WHERE id = :id LIMIT 1', ['id' => (int) $pending['admin_id']]);
        if (!$row || empty($row['two_factor_secret'])) {
            redirect(admin_url('login'));
        }
        $secret = (string) $row['two_factor_secret'];
        if (defined('APP_KEY') && APP_KEY !== '') {
            try {
                $secret = Crypto::decrypt($secret, APP_KEY);
            } catch (\Throwable) {
            }
        }
        if (!Totp::verify($secret, $code)) {
            flash('error', 'Invalid 6-digit authenticator code.');
            redirect(admin_url('2fa'));
        }
        unset($_SESSION['_booston_pending_2fa']);
        Auth::completeAdminLoginById((int) $pending['admin_id']);
        redirect(admin_url());
    }

    public function logout(): void
    {
        Auth::logoutAdmin();
        redirect(admin_url('login'));
    }
}
