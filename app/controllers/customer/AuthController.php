<?php

class AuthController extends Controller
{
    private Customer $customers;

    public function __construct()
    {
        $this->customers = new Customer();
    }

    public function showLogin(): void
    {
        $this->guestOnly();
        $this->show('login', [], []);
    }

    public function showRegister(): void
    {
        $this->guestOnly();
        $this->show('register', [], []);
    }

    public function register(): void
    {
        $this->guestOnly();
        csrf_verify();

        $old = [
            'name'  => $this->text('name'),
            'email' => strtolower($this->text('email')),
            'phone' => $this->text('phone'),
        ];
        $password = $this->raw('password');
        $confirm  = $this->raw('password_confirm');
        $errors   = [];

        if (mb_strlen($old['name']) < 2 || mb_strlen($old['name']) > 100) {
            $errors['name'] = 'Please enter your name (2 to 100 characters).';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 150) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif ($this->customers->findByEmail($old['email'])) {
            $errors['email'] = 'An account with this email already exists.';
        }
        if ($old['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{7,20}$/', $old['phone'])) {
            $errors['phone'] = 'Please enter a valid phone number.';
        }
        if (strlen($password) < 8 || strlen($password) > 128
            || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors['password'] = 'Password must be 8 to 128 characters and include letters and numbers.';
        } elseif ($password !== $confirm) {
            $errors['password_confirm'] = 'The two passwords do not match.';
        }

        if ($errors) {
            $this->show('register', $old, $errors);
            return;
        }

        try {
            $id = $this->customers->insert([
                'name'     => $old['name'],
                'email'    => $old['email'],
                'phone'    => $old['phone'] !== '' ? $old['phone'] : null,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'status'   => 1,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $this->show('register', $old, ['email' => 'An account with this email already exists.']);
            return;
        }

        $this->signIn($id, $old['name']);
        flash('success', 'Welcome to ' . setting('site_name', 'SmartShop') . '! Your account has been created.');
        redirect('');
    }

    public function login(): void
    {
        $this->guestOnly();
        csrf_verify();

        $email    = strtolower($this->text('email'));
        $password = $this->raw('password');
        $old      = ['email' => $email];

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || strlen($password) > 128) {
            $this->show('login', $old, ['form' => 'Please enter a valid email and password.']);
            return;
        }

        $user = $this->customers->findByEmail($email);

        if (!$user || (int) $user['status'] !== 1 || !password_verify($password, $user['password'])) {
            $this->show('login', $old, ['form' => 'Invalid email or password.']);
            return;
        }

        $this->signIn((int) $user['id'], $user['name']);
        flash('success', 'Welcome back, ' . $user['name'] . '.');
        redirect('');
    }

    public function logout(): void
    {
        csrf_verify();

        unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['cart'], $_SESSION['cart_count']);
        session_regenerate_id(true);

        flash('success', 'You have been logged out.');
        redirect('');
    }

    private function signIn(int $id, string $name): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id']   = $id;
        $_SESSION['user_name'] = $name;
    }

    private function guestOnly(): void
    {
        if (!empty($_SESSION['user_id'])) {
            redirect('');
        }
    }

    private function show(string $mode, array $old, array $errors): void
    {
        http_response_code($errors ? 422 : 200);

        $this->view('auth', [
            'title'  => $mode === 'login' ? 'Login' : 'Create Account',
            'mode'   => $mode,
            'old'    => $old,
            'errors' => $errors,
        ]);
    }

    // Naam, email jaisa text: safai karke
    private function text(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? mb_substr(trim($value), 0, 300) : '';
    }

    // Password jaisa text: bina chhede (space bhi password ka hissa ho sakta hai)
    private function raw(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? $value : '';
    }
}