<?php

// 1. Raaste
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('CORE_PATH', ROOT_PATH . '/core');

// 2. Settings aur waqt
$GLOBALS['app_config'] = require ROOT_PATH . '/config/app.php';
date_default_timezone_set($GLOBALS['app_config']['timezone']);

// 3. Errors ka tareeqa
if ($GLOBALS['app_config']['debug']) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', ROOT_PATH . '/storage/logs/error.log');
}

// 4. Class ki file khud dhoondna
spl_autoload_register(function (string $class): void {
    $folders = [
        CORE_PATH,
        APP_PATH . '/models',
        APP_PATH . '/controllers/customer',
        APP_PATH . '/controllers/admin',
    ];

    foreach ($folders as $folder) {
        $file = $folder . '/' . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

// 5. Madadgar tools
require_once APP_PATH . '/helpers/functions.php';

// 6. Security headers
header_remove('X-Powered-By');
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// 7. Session ki hifazat
$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_start();