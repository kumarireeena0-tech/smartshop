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

        $content = $this->render($pageFile, $data);

        echo $this->render($layoutFile, ['content' => $content] + $data);
    }

    // Alag function mein chalta hai, taake view ke variables (jaise $page)
    // is class ke apne variables se kabhi takraein nahi
    private function render(string $__file, array $__data): string
    {
        extract($__data, EXTR_SKIP);

        ob_start();
        require $__file;

        return (string) ob_get_clean();
    }

    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}