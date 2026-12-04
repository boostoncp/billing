<?php
declare(strict_types=1);

namespace App\Controllers\Client;

use App\Core\Auth;
use App\Core\Cache;
use App\Core\Database;
use App\Core\HookEngine;
use App\Core\Settings;

final class ClientAuthController
{
    public function showLogin(): void
    {
        if (Auth::checkClient()) {
            redirect(app_url('client'));
        }
        view('client/auth/login', [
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

        if ($email === '' || $password === '' || !Auth::attemptClient($email, $password)) {
            flash('error', 'Invalid email or password.');
            redirect(app_url('login'));
        }
        redirect(app_url('client'));
    }

    public function showRegister(): void
    {
        if (Auth::checkClient()) {
            redirect(app_url('client'));
        }
        view('client/auth/register', [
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
        Auth::loginClientById($clientId);
        redirect(app_url('client'));
    }

    public function logout(): void
    {
        Auth::logoutClient();
        redirect(app_url());
    }
}
