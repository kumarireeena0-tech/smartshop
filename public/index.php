<?php

require_once __DIR__ . '/../core/bootstrap.php';
require_once CORE_PATH . '/Router.php';

$router = new Router();

require ROOT_PATH . '/routes/web.php';

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);