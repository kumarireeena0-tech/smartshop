<?php

require_once __DIR__ . '/../core/bootstrap.php';
require_once CORE_PATH . '/Router.php';

if (setting('website_status', '1') === '0') {
    http_response_code(503);
    header('Retry-After: 3600');
    exit('<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Maintenance</title></head><body style="font-family:sans-serif;text-align:center;padding:15vh 1rem">'
        . '<h1>' . e(setting('site_name', 'SmartShop')) . '</h1><p>We are performing maintenance and will be back shortly.</p></body></html>');
}

$router = new Router();

require ROOT_PATH . '/routes/web.php';

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);