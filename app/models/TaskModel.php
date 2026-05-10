<?php
class TaskModel {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    public function getAllByUser(int $userId): array {
        $stmt = $this->db->prepare("
            SELECT t.*, 
                   COUNT(DISTINCT tf.id) AS file_count,
                   COUNT(DISTINCT ta.id) AS audio_count
            FROM tasks t
            LEFT JOIN task_files tf ON tf.task_id = t.id AND tf.type = 'file'
            LEFT JOIN task_files ta ON ta.task_id = t.id AND ta.type = 'audio'
            WHERE t.user_id = ?
            ORDER BY 
                FIELD(t.urgency,'alta','media','baixa'),
                t.due_date ASC,
                t.created_at DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function getById(int $id, int $userId): ?array {
        $stmt = $this->db->prepare("SELECT * FROM tasks WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        return $stmt->fetch() ?: null;
    }

    public function create(int $userId, string $title, string $description, string $urgency, string $dueDate): int {
        $stmt = $this->db->prepare("
            INSERT INTO tasks (user_id, title, description, urgency, due_date, status)
            VALUES (?, ?, ?, ?, ?, 'pendente')
        ");
        $stmt->execute([$userId, $title, $description, $urgency, $dueDate]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, int $userId, string $title, string $description, string $urgency, string $dueDate): bool {
        $stmt = $this->db->prepare("
            UPDATE tasks SET title=?, description=?, urgency=?, due_date=?
            WHERE id=? AND user_id=? AND status='pendente'
        ");
        return $stmt->execute([$title, $description, $urgency, $dueDate, $id, $userId]);
    }

    public function complete(int $id, int $userId): bool {
        $stmt = $this->db->prepare("UPDATE tasks SET status='concluida', completed_at=NOW() WHERE id=? AND user_id=?");
        return $stmt->execute([$id, $userId]);
    }

    public function delete(int $id, int $userId): bool {
        $stmt = $this->db->prepare("DELETE FROM tasks WHERE id=? AND user_id=?");
        return $stmt->execute([$id, $userId]);
    }

    public function addFile(int $taskId, int $userId, string $originalName, string $storedName, string $type, int $size): int {
        // Verify task ownership
        $task = $this->getById($taskId, $userId);
        if (!$task) return 0;
        $stmt = $this->db->prepare("
            INSERT INTO task_files (task_id, original_name, stored_name, type, size)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$taskId, $originalName, $storedName, $type, $size]);
        return (int)$this->db->lastInsertId();
    }

    public function getFiles(int $taskId, int $userId): array {
        $task = $this->getById($taskId, $userId);
        if (!$task) return [];
        $stmt = $this->db->prepare("SELECT * FROM task_files WHERE task_id = ? ORDER BY created_at DESC");
        $stmt->execute([$taskId]);
        return $stmt->fetchAll();
    }

    public function deleteFile(int $fileId, int $userId): ?array {
        $stmt = $this->db->prepare("
            SELECT tf.* FROM task_files tf
            JOIN tasks t ON t.id = tf.task_id
            WHERE tf.id = ? AND t.user_id = ?
        ");
        $stmt->execute([$fileId, $userId]);
        $file = $stmt->fetch();
        if (!$file) return null;
        $del = $this->db->prepare("DELETE FROM task_files WHERE id = ?");
        $del->execute([$fileId]);
        return $file;
    }

    public function getStats(int $userId): array {
        $stmt = $this->db->prepare("
            SELECT 
                COUNT(*) AS total,
                SUM(status='pendente') AS pendente,
                SUM(status='concluida') AS concluida,
                SUM(status='pendente' AND urgency='alta') AS urgente,
                SUM(status='pendente' AND due_date < NOW()) AS vencida,
                SUM(status='pendente' AND due_date BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 2 DAY)) AS proximas
            FROM tasks WHERE user_id = ?
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }
}
