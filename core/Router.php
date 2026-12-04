<?php

class Router
{
    private array $routes = [];

    public function get(string $path, $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    private function add(string $method, string $path, $handler): void
    {
        $path = '/' . trim($path, '/');
        $pattern = preg_replace('#\{[a-zA-Z_]+\}#', '([^/]+)', $path);

        $this->routes[] = [
            'method'  => $method,
            'pattern' => '#^' . $pattern . '$#',
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        if ($base !== '' && strpos($path, $base) === 0) {
            $path = substr($path, strlen($base));
        }
        $path = '/' . trim($path, '/');

        foreach ($this->routes as $route) {
            if ($route['method'] === $method && preg_match($route['pattern'], $path, $matches)) {
                array_shift($matches);
                $this->run($route['handler'], array_map('urldecode', $matches));
                return;
            }
        }

        $this->notFound();
    }

    // Handler ya chhota function hota hai, ya 'HomeController@index' jaisa text
    private function run($handler, array $params): void
    {
        if ($handler instanceof Closure) {
            call_user_func_array($handler, $params);
            return;
        }

        [$class, $action] = explode('@', $handler);

        if (!class_exists($class) || !method_exists($class, $action)) {
            $this->notFound();
            return;
        }

        call_user_func_array([new $class(), $action], $params);
    }

    private function notFound(): void
    {
        http_response_code(404);
        echo '404 - Page not found';
    }
}