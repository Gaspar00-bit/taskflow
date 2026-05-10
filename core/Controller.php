<?php
class Controller {
    protected function view(string $view, array $data = [], bool $json = false): void {
        if ($json) {
            header('Content-Type: application/json');
            echo json_encode($data);
            exit;
        }
        extract($data);
        $file = __DIR__ . "/../app/views/{$view}.php";
        if (file_exists($file)) {
            require $file;
        } else {
            http_response_code(404);
            echo "View não encontrada: {$view}";
        }
    }

    protected function jsonResponse(array $data, int $code = 200): void {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    protected function url(string $path): string {
        if ($path === '' || !str_starts_with($path, '/')) {
            return $path;
        }
        return (defined('BASE_URL') && BASE_URL !== '') ? BASE_URL . $path : $path;
    }

    protected function redirect(string $url): void {
        $url = $this->url($url);
        header("Location: {$url}");
        exit;
    }

    protected function requireAuth(): void {
        if (!isset($_SESSION['user_id'])) {
            if ($this->isAjax()) {
                $this->jsonResponse(['error' => 'Não autenticado'], 401);
            }
            $this->redirect('/');
        }
    }

    protected function isAjax(): bool {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    protected function currentUserId(): int {
        return (int)($_SESSION['user_id'] ?? 0);
    }
}
