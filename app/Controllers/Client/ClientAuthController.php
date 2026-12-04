<?php
declare(strict_types=1);

namespace App\Controllers\Client;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\HookEngine;
use App\Core\Settings;
use App\Core\Theme;
use App\Core\Totp;
use App\Services\MailerService;

final class ClientAuthController
{
    public function showLogin(): void
    {
        if (Auth::checkClient()) {
            redirect(app_url('client'));
        }
        Theme::client('auth/login', [
            'pageTitle'   => 'Client Login',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'error'       => flash('error'),
            'success'     => flash('success'),
        ]);
    }

    public function login(): void
    {
        $email    = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            flash('error', 'Invalid email or password.');
            redirect(app_url('login'));
        }

        $status = Auth::attemptClientStatus($email, $password);
        if ($status === '2fa') {
            redirect(app_url('2fa'));
        }
        if ($status !== 'ok') {
            flash('error', 'Invalid email or password.');
            redirect(app_url('login'));
        }
        redirect(app_url('client'));
    }

    public function show2fa(): void
    {
        $pending = $_SESSION['_booston_client_pending_2fa'] ?? null;
        if (!$pending || ($pending['expires'] ?? 0) < time()) {
            unset($_SESSION['_booston_client_pending_2fa']);
            redirect(app_url('login'));
        }
        Theme::client('auth/2fa', [
            'pageTitle'   => 'Two-Factor Verification',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'error'       => flash('error'),
        ]);
    }

    public function verify2fa(): void
    {
        $pending = $_SESSION['_booston_client_pending_2fa'] ?? null;
        if (!$pending || ($pending['expires'] ?? 0) < time()) {
            unset($_SESSION['_booston_client_pending_2fa']);
            flash('error', 'Verification session expired. Please login again.');
            redirect(app_url('login'));
        }
        $code = trim((string) ($_POST['code'] ?? ''));
        $clientId = (int) ($pending['client_id'] ?? 0);
        $row = Database::fetchOne('SELECT two_factor_secret FROM clients WHERE id = :id LIMIT 1', ['id' => $clientId]);
        $rawSecret = (string) ($row['two_factor_secret'] ?? '');
        $secret = $rawSecret;
        if ($rawSecret !== '' && defined('APP_KEY') && APP_KEY !== '') {
            try {
                $secret = Crypto::decrypt($rawSecret, APP_KEY);
            } catch (\Throwable $e) {
                $secret = $rawSecret;
            }
        }
        if ($secret === '' || !Totp::verify($secret, $code)) {
            flash('error', 'Invalid 6-digit verification code.');
            redirect(app_url('2fa'));
        }
        unset($_SESSION['_booston_client_pending_2fa']);
        Auth::loginClientById($clientId);
        redirect(app_url('client'));
    }

    public function showRegister(): void
    {
        if (Auth::checkClient()) {
            redirect(app_url('client'));
        }
        Theme::client('auth/register', [
            'pageTitle'   => 'Register',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'error'       => flash('error'),
        ]);
    }

    public function register(): void
    {
        $first = trim((string) ($_POST['first_name'] ?? ''));
        $last  = trim((string) ($_POST['last_name'] ?? ''));
        $comp  = trim((string) ($_POST['company_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $pass  = (string) ($_POST['password'] ?? '');

        if ($first === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
            flash('error', 'First name, valid email, and password (8+ chars) are required.');
            redirect(app_url('register'));
        }

        if (Database::fetchColumn('SELECT id FROM clients WHERE email = :e LIMIT 1', ['e' => $email])) {
            flash('error', 'An account with this email already exists.');
            redirect(app_url('register'));
        }

        Database::execute(
            'INSERT INTO clients (first_name, last_name, company_name, email, password_hash, phone, status, created_at)
             VALUES (:fn, :ln, :co, :em, :pw, :ph, "Active", NOW())',
            [
                'fn' => $first,
                'ln' => $last,
                'co' => $comp,
                'em' => $email,
                'pw' => Auth::hashPassword($pass),
                'ph' => $phone,
            ]
        );
        $clientId = (int) Database::lastInsertId();
        Cache::forget('admin:dashboard:stats');
        HookEngine::run('ClientAdd', ['client_id' => $clientId, 'email' => $email]);
        MailerService::sendTemplate('Client Signup Welcome Email', $clientId);
        Auth::loginClientById($clientId);
        redirect(app_url('client'));
    }

    public function logout(): void
    {
        Auth::logoutClient();
        redirect(app_url());
    }
}
