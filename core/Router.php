<?php

class Router
{
    private array $routes = [];
    private string $prefix;

    // $prefix: portal ka wo hissa jo address se hatana hai (admin ke liye '/admin')
    public function __construct(string $prefix = '')
    {
        $this->prefix = rtrim($prefix, '/');
    }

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

        if ($this->prefix !== '' && ($path === $this->prefix || strpos($path, $this->prefix . '/') === 0)) {
            $path = substr($path, strlen($this->prefix));
        }

        $path = '/' . trim($path, '/');

        foreach ($this->routes as $route) {
            if ($route['method'] === $method && preg_match($route['pattern'], $path, $matches)) {
                array_shift($matches);
                $this->run($route['handler'], array_map('urldecode', $matches));
                return;
            }
        }

        $this->notFound('No route matched. Path seen by router: ' . $path);
    }

    // Handler ya chhota function hota hai, ya 'HomeController@index' jaisa text
    private function run($handler, array $params): void
    {
        if ($handler instanceof Closure) {
            call_user_func_array($handler, $params);
            return;
        }

        [$class, $action] = explode('@', $handler);

        if (!class_exists($class)) {
            $this->notFound('Class not found: ' . $class);
            return;
        }

        if (!method_exists($class, $action)) {
            $this->notFound('Method not found: ' . $class . '::' . $action);
            return;
        }

        call_user_func_array([new $class(), $action], $params);
    }

    private function notFound(string $reason = ''): void
    {
        http_response_code(404);
        echo '404 - Page not found';

        // Ye tafseel sirf debug mode mein dikhti hai, asli website par nahi
        if ($reason !== '' && config('debug')) {
            echo '<pre>' . e($reason)
               . "\nURI: " . e($_SERVER['REQUEST_URI'])
               . "\nSCRIPT: " . e($_SERVER['SCRIPT_NAME'])
               . "\nROUTES: " . count($this->routes) . '</pre>';
        }
    }
}