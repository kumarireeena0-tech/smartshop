<?php

require_once __DIR__ . '/../core/bootstrap.php';
require_once CORE_PATH . '/Router.php';

$base    = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$path    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$isAdmin = (bool) preg_match('#^' . preg_quote($base, '#') . '/admin(/|$)#', $path);

if ($isAdmin) {
    $router = new Router('/admin');
    require ROOT_PATH . '/routes/admin.php';
} else {
    $router = new Router();
    require ROOT_PATH . '/routes/web.php';
}

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);