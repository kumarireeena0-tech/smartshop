<?php

function config(string $key, $default = null)
{
    return $GLOBALS['app_config'][$key] ?? $default;
}

// XSS se bachao: user ka likha text screen par hamesha is se dikhana
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return rtrim(config('base_url'), '/') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

// Website ki settings (naam, phone, footer) database se
function setting(string $key, string $default = ''): string
{
    static $all = null;
    if ($all === null) {
        $all = (new Setting())->allKeyed();
    }
    return (string) ($all[$key] ?? $default);
}

function money($amount): string
{
    return setting('currency_symbol', 'Rs.') . ' ' . number_format((float) $amount, 0);
}

// CSRF: har form ke saath ek chhupa random number
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf_token'] ?? '', $sent)) {
        http_response_code(419);
        exit('Session expire ho gaya. Page dobara kholein.');
    }
}
function admin_url(string $path = ''): string
{
    return url('admin/' . ltrim($path, '/'));
}
// Ek baar dikhne wala message (jaise login ki galti)
function flash(string $key, ?string $value = null): ?string
{
    if ($value !== null) {
        $_SESSION['flash'][$key] = $value;
        return null;
    }
    $message = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $message;
}

function admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

// Admin ka darban: login nahi to seedha login page par
function require_admin(): void
{
    if (!admin_logged_in()) {
        redirect('admin/login');
    }
}