<?php

class AdminAuthController extends Controller
{
    protected string $portal = 'admin';

    public function showLogin(): void
    {
        if (admin_logged_in()) {
            redirect('admin/dashboard');
        }

        $this->view('login', ['title' => 'Admin Login', 'error' => flash('error')], 'auth');
    }

    public function login(): void
    {
        csrf_verify();

        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || strlen($password) > 128) {
            $this->fail('Please enter a valid email and password.');
        }

        $admin = (new Admin())->findByEmail($email);

        if (!$admin || (int) $admin['status'] !== 1 || !password_verify($password, $admin['password'])) {
            $this->fail('Invalid email or password.');
        }

        session_regenerate_id(true);
        $_SESSION['admin_id']   = (int) $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_role'] = $admin['role'];

        redirect('admin/dashboard');
    }

    public function logout(): void
    {
        csrf_verify();

        $_SESSION = [];
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
        session_destroy();

        redirect('admin/login');
    }

    private function fail(string $message): void
    {
        flash('error', $message);
        redirect('admin/login');
    }
}