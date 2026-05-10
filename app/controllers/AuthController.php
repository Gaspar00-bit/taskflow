<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/UserModel.php';

class AuthController extends Controller {
    private UserModel $model;

    public function __construct() {
        $this->model = new UserModel();
    }

    public function showLogin(): void {
        if (isset($_SESSION['user_id'])) $this->redirect('/dashboard');
        $this->view('auth/login');
    }

    public function login(): void {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            $this->jsonResponse(['error' => 'Preencha todos os campos'], 400);
        }

        $user = $this->model->findByEmail($email);
        if (!$user || !password_verify($password, $user['password'])) {
            $this->jsonResponse(['error' => 'E-mail ou senha incorrectos'], 401);
        }

        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $this->jsonResponse(['success' => true, 'redirect' => $this->url('/dashboard')]);
    }

    public function register(): void {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$name || !$email || !$password) {
            $this->jsonResponse(['error' => 'Preencha todos os campos'], 400);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonResponse(['error' => 'E-mail inválido'], 400);
        }
        if (strlen($password) < 6) {
            $this->jsonResponse(['error' => 'A senha deve ter pelo menos 6 caracteres'], 400);
        }
        if ($this->model->emailExists($email)) {
            $this->jsonResponse(['error' => 'Este e-mail já está registado'], 409);
        }

        $id = $this->model->create($name, $email, $password);
        $_SESSION['user_id']   = $id;
        $_SESSION['user_name'] = $name;
        $this->jsonResponse(['success' => true, 'redirect' => $this->url('/dashboard')]);
    }

    public function logout(): void {
        session_destroy();
        $this->redirect('/');
    }
}
