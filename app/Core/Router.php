<?php
declare(strict_types=1);

namespace App\Core;

/** Minimal router: exact paths or {param} segments, per HTTP method. */
final class Router
{
    private array $routes = [];

    public function get(string $path, array $handler): void  { $this->routes[] = ['GET', $path, $handler]; }
    public function post(string $path, array $handler): void { $this->routes[] = ['POST', $path, $handler]; }

    public function dispatch(string $method, string $path): void
    {
        $method  = $method === 'HEAD' ? 'GET' : $method;
        $allowed = false;
        foreach ($this->routes as [$verb, $pattern, $handler]) {
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
            if (!preg_match($regex, $path, $m)) {
                continue;
            }
            if ($verb !== $method) {
                $allowed = true;
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            [$class, $action] = $handler;
            (new $class())->$action(...array_values($params));
            return;
        }
        Response::error($allowed ? 405 : 404, $allowed ? 'This action is not allowed for that address.' : 'The page you asked for does not exist.');
    }
}
