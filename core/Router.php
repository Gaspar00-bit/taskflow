<?php
class Router {
    private array $routes = [];

    public function add(string $method, string $path, string $controller, string $action): void {
        $this->routes[] = compact('method', 'path', 'controller', 'action');
    }

    public function dispatch(string $method, string $uri): void {
        $uri = strtok($uri, '?');

        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $basePath = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        if ($basePath !== '' && strpos($uri, $basePath) === 0) {
            $uri = substr($uri, strlen($basePath));
            if ($uri === '') {
                $uri = '/';
            }
        }

        if ($uri === '') {
            $uri = '/';
        }

        foreach ($this->routes as $route) {
            $pattern = preg_replace('/\{[^}]+\}/', '([^/]+)', $route['path']);
            $pattern = "#^{$pattern}$#";
            if ($route['method'] === $method && preg_match($pattern, $uri, $matches)) {
                array_shift($matches);
                $controllerFile = __DIR__ . "/../app/controllers/{$route['controller']}.php";
                if (file_exists($controllerFile)) {
                    require_once $controllerFile;
                    $ctrl = new $route['controller']();
                    call_user_func_array([$ctrl, $route['action']], $matches);
                    return;
                }
            }
        }
        http_response_code(404);
        echo json_encode(['error' => 'Rota não encontrada']);
    }
}
