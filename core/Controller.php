<?php

abstract class Controller
{
    protected string $portal = 'customer';

    protected function view(string $page, array $data = [], string $layout = 'main'): void
    {
        if (!preg_match('/^[a-z0-9_\/-]+$/i', $page)) {
            http_response_code(500);
            exit('Galat view naam.');
        }

        $pageFile   = APP_PATH . "/views/{$this->portal}/pages/{$page}.php";
        $layoutFile = APP_PATH . "/views/{$this->portal}/layouts/{$layout}.php";

        if (!is_file($pageFile) || !is_file($layoutFile)) {
            http_response_code(500);
            exit('View file nahi mili.');
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $pageFile;
        $content = ob_get_clean();

        require $layoutFile;
    }

    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}