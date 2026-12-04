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

        if (!verify_captcha()) {
            flash('error', 'CAPTCHA verification failed. Please try again.');
            redirect(app_url('login'));
        }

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

        if (!verify_captcha()) {
            flash('error', 'CAPTCHA verification failed. Please try again.');
            redirect(app_url('register'));
        }

        $pwErr = check_password_policy($pass);
        if ($first === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $pwErr !== null) {
            flash('error', $pwErr ?: 'First name and valid email are required.');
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

    public function showForgot(): void
    {
        if (Settings::get('allow_client_pw_reset', '1') !== '1') {
            flash('error', 'Self-service password reset is currently disabled. Contact support.');
            redirect(app_url('login'));
        }
        Theme::client('auth/forgot', [
            'pageTitle'   => 'Forgot Password',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'error'       => flash('error'),
            'success'     => flash('success'),
        ]);
    }

    public function sendResetLink(): void
    {
        if (Settings::get('allow_client_pw_reset', '1') !== '1') {
            flash('error', 'Self-service password reset is currently disabled.');
            redirect(app_url('login'));
        }
        $email = trim((string) ($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Please enter a valid email address.');
            redirect(app_url('password/reset'));
        }

        $client = Database::fetchOne(
            'SELECT id, status FROM clients WHERE email = :e LIMIT 1',
            ['e' => $email]
        );
        if ($client && $client['status'] !== 'Closed') {
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);
            Database::execute('UPDATE password_resets SET used = 1 WHERE email = :e AND used = 0', ['e' => $email]);
            Database::execute(
                'INSERT INTO password_resets (email, token_hash, expires_at) VALUES (:e, :h, DATE_ADD(NOW(), INTERVAL 1 HOUR))',
                ['e' => $email, 'h' => $tokenHash]
            );
            MailerService::sendTemplate('Client Password Reset', (int) $client['id'], [
                'reset_url' => app_url("password/reset/{$rawToken}"),
            ]);
        }

        flash('success', 'If an active account matches that email, a password reset link has been sent.');
        redirect(app_url('password/reset'));
    }

    public function showResetForm(array $params): void
    {
        $token = trim((string) ($params['token'] ?? ''));
        $row = $token !== ''
            ? Database::fetchOne('SELECT id FROM password_resets WHERE token_hash = :h AND used = 0 AND expires_at > NOW() LIMIT 1', ['h' => hash('sha256', $token)])
            : null;
        if (!$row) {
            flash('error', 'Password reset link is invalid or has expired.');
            redirect(app_url('password/reset'));
        }
        Theme::client('auth/reset', [
            'pageTitle'   => 'Reset Password',
            'companyName' => Settings::get('company_name', 'Booston Billing'),
            'token'       => $token,
            'error'       => flash('error'),
        ]);
    }

    public function resetPassword(array $params): void
    {
        $token = trim((string) ($params['token'] ?? ''));
        $pass  = (string) ($_POST['password'] ?? '');
        $conf  = (string) ($_POST['password_confirm'] ?? '');

        $row = $token !== ''
            ? Database::fetchOne('SELECT id, email FROM password_resets WHERE token_hash = :h AND used = 0 AND expires_at > NOW() LIMIT 1', ['h' => hash('sha256', $token)])
            : null;
        if (!$row) {
            flash('error', 'Password reset link is invalid or has expired.');
            redirect(app_url('password/reset'));
        }
        $pwErr = check_password_policy($pass);
        if ($pwErr !== null || $pass !== $conf) {
            flash('error', $pwErr ?: 'Password confirmation does not match.');
            redirect(app_url("password/reset/{$token}"));
        }

        Database::execute('UPDATE clients SET password_hash = :pw WHERE email = :e', ['pw' => Auth::hashPassword($pass), 'e' => $row['email']]);
        Database::execute('UPDATE password_resets SET used = 1 WHERE id = :id', ['id' => (int) $row['id']]);
        flash('success', 'Your password has been updated. Please sign in.');
        redirect(app_url('login'));
    }

    public function logout(): void
    {
        Auth::logoutClient();
        redirect(app_url());
    }
}
