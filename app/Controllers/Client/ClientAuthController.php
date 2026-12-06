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
        if ($status === 'unverified') {
            flash('error', 'Please verify your email address before signing in. Use the Resend button below if needed.');
            redirect(app_url('login'));
        }
        if ($status === '2fa') {
            redirect(app_url('2fa'));
        }
        if ($status !== 'ok') {
            flash('error', 'Invalid email or password.');
            redirect(app_url('login'));
        }
        $nextUrl = (string) ($_SESSION['_bb_after_login_url'] ?? '');
        unset($_SESSION['_bb_after_login_url']);
        redirect($nextUrl !== '' ? $nextUrl : app_url('client'));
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
        $nextUrl = (string) ($_SESSION['_bb_after_login_url'] ?? '');
        unset($_SESSION['_bb_after_login_url']);
        redirect($nextUrl !== '' ? $nextUrl : app_url('client'));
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
        $addr1 = trim((string) ($_POST['address1'] ?? ''));
        $addr2 = trim((string) ($_POST['address2'] ?? ''));
        $city  = trim((string) ($_POST['city'] ?? ''));
        $state = trim((string) ($_POST['state'] ?? ''));
        $zip   = trim((string) ($_POST['postcode'] ?? ''));
        $ctry  = strtoupper(substr(preg_replace('/[^a-z]/i', '', (string) ($_POST['country'] ?? Settings::get('default_country', 'BD'))), 0, 2)) ?: 'BD';
        $pass  = (string) ($_POST['password'] ?? '');
        $conf  = (string) ($_POST['password_confirm'] ?? $pass);

        if (!verify_captcha()) {
            flash('error', 'CAPTCHA verification failed. Please try again.');
            redirect(app_url('register'));
        }

        $pwErr = check_password_policy($pass);
        if ($first === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $pwErr !== null) {
            flash('error', $pwErr ?: 'First name and valid email are required.');
            redirect(app_url('register'));
        }
        if ($pass !== $conf) {
            flash('error', 'Password and Confirm Password do not match.');
            redirect(app_url('register'));
        }
        if ($addr1 === '' || $city === '' || $zip === '' || $phone === '') {
            flash('error', 'Phone number and billing address (Street, City, Postcode) are required.');
            redirect(app_url('register'));
        }

        if (Database::fetchColumn('SELECT id FROM clients WHERE LOWER(email) = :e LIMIT 1', ['e' => strtolower($email)])) {
            flash('error', 'An account with this email already exists.');
            redirect(app_url('register'));
        }

        $curId = (int) (active_currency()['id'] ?? 1);
        $verifyEnabled = Settings::get('enable_email_verification', '1') === '1';

        Database::execute(
            'INSERT INTO clients (first_name, last_name, company_name, email, email_verified, password_hash, address1, address2, city, state, postcode, country, phone, currency_id, status, created_at)
             VALUES (:fn, :ln, :co, :em, :ev, :pw, :a1, :a2, :ct, :st, :zp, :cn, :ph, :cur, "Active", NOW())',
            [
                'fn'  => $first,
                'ln'  => $last,
                'co'  => $comp,
                'em'  => $email,
                'ev'  => $verifyEnabled ? 0 : 1,
                'pw'  => Auth::hashPassword($pass),
                'a1'  => $addr1,
                'a2'  => $addr2,
                'ct'  => $city,
                'st'  => $state,
                'zp'  => $zip,
                'cn'  => $ctry,
                'ph'  => $phone,
                'cur' => $curId,
            ]
        );
        $clientId = (int) Database::lastInsertId();
        \App\Services\AffiliateService::attributeSignup($clientId);
        Cache::forget('admin:dashboard:stats');
        HookEngine::run('ClientAdd', ['client_id' => $clientId, 'email' => $email]);
        MailerService::sendTemplate('Client Signup Welcome Email', $clientId);

        if ($verifyEnabled) {
            self::issueEmailVerification($clientId);
            if (Settings::get('require_email_verify_login', '0') === '1') {
                $_SESSION['_booston_unverified_email'] = $email;
                $_SESSION['_booston_unverified_cid']   = $clientId;
                flash('success', 'Account created! Please click the verification link sent to ' . $email . ' before signing in.');
                redirect(app_url('login'));
            }
        }

        Auth::loginClientById($clientId);
        redirect(app_url('client'));
    }

    public static function issueEmailVerification(int $clientId): bool
    {
        $rawToken = bin2hex(random_bytes(32));
        Database::execute(
            'UPDATE clients SET email_verified = 0, email_verify_token = :tok WHERE id = :id',
            ['tok' => hash('sha256', $rawToken), 'id' => $clientId]
        );
        return MailerService::sendTemplate('Client Email Verification', $clientId, [
            'verify_url' => app_url("verify-email/{$rawToken}"),
        ]);
    }

    public function verifyEmail(array $params): void
    {
        $rawToken = trim((string) ($params['token'] ?? ''));
        $row = $rawToken !== ''
            ? Database::fetchOne('SELECT id, email FROM clients WHERE email_verify_token = :t LIMIT 1', ['t' => hash('sha256', $rawToken)])
            : null;
        if (!$row) {
            flash('error', 'Verification link is invalid or has already been used.');
            redirect(app_url(Auth::checkClient() ? 'client' : 'login'));
        }
        Database::execute(
            'UPDATE clients SET email_verified = 1, email_verify_token = NULL, email_verified_at = NOW() WHERE id = :id',
            ['id' => (int) $row['id']]
        );
        unset($_SESSION['_booston_unverified_email'], $_SESSION['_booston_unverified_cid']);
        flash('success', 'Your email address (' . $row['email'] . ') has been verified!');
        redirect(app_url(Auth::checkClient() ? 'client' : 'login'));
    }

    public function resendVerification(): void
    {
        $client = Auth::client();
        $cid = $client ? (int) $client['id'] : (int) ($_SESSION['_booston_unverified_cid'] ?? 0);
        if ($cid <= 0) {
            flash('error', 'Please sign in first to resend the verification email.');
            redirect(app_url('login'));
        }
        $sent = self::issueEmailVerification($cid);
        flash($sent ? 'success' : 'error', $sent ? 'Verification email sent! Please check your inbox and spam folder.' : 'Could not send email (check SMTP settings).');
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        redirect($ref !== '' && str_starts_with($ref, app_url()) ? $ref : app_url($client ? 'client' : 'login'));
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
