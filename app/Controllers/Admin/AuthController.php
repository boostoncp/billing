<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Settings;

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

        if (!Auth::attemptAdmin($username, $password)) {
            flash('error', 'Invalid login credentials.');
            redirect(admin_url('login'));
        }

        redirect(admin_url());
    }

    public function logout(): void
    {
        Auth::logoutAdmin();
        redirect(admin_url('login'));
    }
}
