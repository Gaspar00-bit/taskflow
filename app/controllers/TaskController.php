<?php
require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../models/TaskModel.php';

class TaskController extends Controller {
    private TaskModel $model;

    public function __construct() {
        $this->model = new TaskModel();
    }

    public function dashboard(): void {
        $this->requireAuth();
        $this->view('tasks/dashboard', [
            'user_name' => $_SESSION['user_name'],
            'user_id'   => $this->currentUserId(),
        ]);
    }

    public function list(): void {
        $this->requireAuth();
        $tasks = $this->model->getAllByUser($this->currentUserId());
        $stats = $this->model->getStats($this->currentUserId());
        $this->jsonResponse(['tasks' => $tasks, 'stats' => $stats]);
    }

    public function create(): void {
        $this->requireAuth();
        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $urgency     = $_POST['urgency'] ?? '';
        $dueDate     = $_POST['due_date'] ?? '';

        if (!$title || !$urgency || !$dueDate) {
            $this->jsonResponse(['error' => 'Título, urgência e data são obrigatórios'], 400);
        }
        if (!in_array($urgency, ['baixa', 'media', 'alta'])) {
            $this->jsonResponse(['error' => 'Nível de urgência inválido'], 400);
        }

        $id = $this->model->create($this->currentUserId(), $title, $description, $urgency, $dueDate);
        $task = $this->model->getById($id, $this->currentUserId());
        $this->jsonResponse(['success' => true, 'task' => $task]);
    }

    public function update(string $id): void {
        $this->requireAuth();
        $taskId      = (int)$id;
        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $urgency     = $_POST['urgency'] ?? '';
        $dueDate     = $_POST['due_date'] ?? '';

        if (!$title || !$urgency || !$dueDate) {
            $this->jsonResponse(['error' => 'Campos obrigatórios em falta'], 400);
        }

        $ok = $this->model->update($taskId, $this->currentUserId(), $title, $description, $urgency, $dueDate);
        if (!$ok) $this->jsonResponse(['error' => 'Não foi possível actualizar'], 400);
        $task = $this->model->getById($taskId, $this->currentUserId());
        $this->jsonResponse(['success' => true, 'task' => $task]);
    }

    public function complete(string $id): void {
        $this->requireAuth();
        $ok = $this->model->complete((int)$id, $this->currentUserId());
        $this->jsonResponse($ok ? ['success' => true] : ['error' => 'Falha'], $ok ? 200 : 400);
    }

    public function delete(string $id): void {
        $this->requireAuth();
        // Delete files first
        $files = $this->model->getFiles((int)$id, $this->currentUserId());
        foreach ($files as $f) {
            $path = UPLOAD_DIR . $f['stored_name'];
            if (file_exists($path)) unlink($path);
        }
        $ok = $this->model->delete((int)$id, $this->currentUserId());
        $this->jsonResponse($ok ? ['success' => true] : ['error' => 'Falha'], $ok ? 200 : 400);
    }

    public function getFiles(string $id): void {
        $this->requireAuth();
        $files = $this->model->getFiles((int)$id, $this->currentUserId());
        $this->jsonResponse(['files' => $files]);
    }

    public function uploadFile(string $id): void {
        $this->requireAuth();
        $taskId = (int)$id;
        $task   = $this->model->getById($taskId, $this->currentUserId());
        if (!$task) $this->jsonResponse(['error' => 'Tarefa não encontrada'], 404);

        $isAudio = isset($_POST['audio_blob']) && !empty($_POST['audio_blob']);

        if ($isAudio) {
            // Base64 audio blob from JS
            $blob = $_POST['audio_blob'];
            if (strpos($blob, 'data:') === 0) {
                $blob = preg_replace('/^data:[^;]+;base64,/', '', $blob);
            }
            $data = base64_decode($blob);
            if (!$data) $this->jsonResponse(['error' => 'Áudio inválido'], 400);

            $ext        = 'webm';
            $stored     = uniqid('audio_', true) . '.' . $ext;
            $origName   = 'gravacao_' . date('Y-m-d_H-i-s') . '.' . $ext;
            file_put_contents(UPLOAD_DIR . $stored, $data);
            $fileId = $this->model->addFile($taskId, $this->currentUserId(), $origName, $stored, 'audio', strlen($data));
            $this->jsonResponse(['success' => true, 'file' => [
                'id' => $fileId, 'original_name' => $origName,
                'stored_name' => $stored, 'type' => 'audio', 'size' => strlen($data)
            ]]);
        }

        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            $this->jsonResponse(['error' => 'Erro no upload'], 400);
        }

        $file    = $_FILES['file'];
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $mime    = $file['type'];

        if (!in_array($ext, ALLOWED_TYPES)) {
            $this->jsonResponse(['error' => 'Tipo de ficheiro não permitido'], 400);
        }
        if ($file['size'] > MAX_FILE_SIZE) {
            $this->jsonResponse(['error' => 'Ficheiro demasiado grande (max 10MB)'], 400);
        }

        $type   = in_array($ext, ['mp3','wav','ogg','webm']) ? 'audio' : 'file';
        $stored = uniqid('file_', true) . '.' . $ext;

        if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $stored)) {
            $this->jsonResponse(['error' => 'Falha ao guardar ficheiro'], 500);
        }

        $fileId = $this->model->addFile($taskId, $this->currentUserId(), $file['name'], $stored, $type, $file['size']);
        $this->jsonResponse(['success' => true, 'file' => [
            'id' => $fileId, 'original_name' => $file['name'],
            'stored_name' => $stored, 'type' => $type, 'size' => $file['size']
        ]]);
    }

    public function deleteFile(string $fileId): void {
        $this->requireAuth();
        $file = $this->model->deleteFile((int)$fileId, $this->currentUserId());
        if (!$file) $this->jsonResponse(['error' => 'Ficheiro não encontrado'], 404);
        $path = UPLOAD_DIR . $file['stored_name'];
        if (file_exists($path)) unlink($path);
        $this->jsonResponse(['success' => true]);
    }

    public function serveFile(string $fileId): void {
        $this->requireAuth();
        // Get file and verify ownership
        $stmt = Database::getInstance()->prepare("
            SELECT tf.* FROM task_files tf
            JOIN tasks t ON t.id = tf.task_id
            WHERE tf.id = ? AND t.user_id = ?
        ");
        $stmt->execute([(int)$fileId, $this->currentUserId()]);
        $file = $stmt->fetch();
        if (!$file) { http_response_code(403); exit; }

        $path = UPLOAD_DIR . $file['stored_name'];
        if (!file_exists($path)) { http_response_code(404); exit; }

        $mime = mime_content_type($path) ?: 'application/octet-stream';
        header("Content-Type: {$mime}");
        header("Content-Disposition: inline; filename=\"{$file['original_name']}\"");
        header("Content-Length: " . filesize($path));
        header("Accept-Ranges: bytes");
        readfile($path);
        exit;
    }
}
