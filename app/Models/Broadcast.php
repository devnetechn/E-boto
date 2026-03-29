<?php
namespace App\Models;

use App\Core\Model;

class Broadcast extends Model
{
    protected string $table = 'broadcast';
    protected string $primaryKey = 'id';

    /**
     * Check if broadcast session is active
     */
    public function isActive(): bool
    {
        try {
            $sql = "SELECT is_active FROM {$this->table} WHERE id = 1";
            $result = $this->db->fetch($sql);
            return $result && (int) $result['is_active'] === 1;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Start broadcast session
     */
    public function start(string $adminId): bool
    {
        $sql = "UPDATE {$this->table} SET is_active = 1, admin_id = ? WHERE id = 1";
        $this->db->query($sql, [$adminId]);
        return true;
    }

    /**
     * Stop broadcast session and clear all peers
     */
    public function stop(): bool
    {
        $sql = "UPDATE {$this->table} SET is_active = 0, admin_id = NULL WHERE id = 1";
        $this->db->query($sql);

        $sql = "DELETE FROM broadcast_peers";
        $this->db->query($sql);

        return true;
    }

    /**
     * Add student with their SDP offer
     */
    public function addStudent(string $studentId, string $name, string $offer): bool
    {
        // Remove existing entry for this student
        $sql = "DELETE FROM broadcast_peers WHERE student_id = ?";
        $this->db->query($sql, [$studentId]);

        $sql = "INSERT INTO broadcast_peers (student_id, student_name, offer, status) VALUES (?, ?, ?, 'offer_ready')";
        $this->db->query($sql, [$studentId, $name, $offer]);
        return true;
    }

    /**
     * Get students whose offers need answers from admin
     */
    public function getStudentsWithOffers(): array
    {
        $sql = "SELECT id, student_id, student_name, offer, status FROM broadcast_peers WHERE status = 'offer_ready' AND offer IS NOT NULL";
        return $this->db->fetchAll($sql);
    }

    /**
     * Store admin's answer for a student
     */
    public function setAnswer(string $studentId, string $answer): bool
    {
        $sql = "UPDATE broadcast_peers SET answer = ?, status = 'answer_ready' WHERE student_id = ?";
        $this->db->query($sql, [$answer, $studentId]);
        return true;
    }

    /**
     * Get answer for a student
     */
    public function getAnswer(string $studentId): ?array
    {
        $sql = "SELECT answer, status FROM broadcast_peers WHERE student_id = ? AND status IN ('answer_ready', 'connected') LIMIT 1";
        return $this->db->fetch($sql, [$studentId]);
    }

    /**
     * Mark peer as connected
     */
    public function markConnected(string $studentId): bool
    {
        $sql = "UPDATE broadcast_peers SET status = 'connected' WHERE student_id = ?";
        $this->db->query($sql, [$studentId]);
        return true;
    }

    /**
     * Get all students in the session
     */
    public function getStudentList(): array
    {
        $sql = "SELECT student_id, student_name, status, created_at FROM broadcast_peers ORDER BY created_at ASC";
        return $this->db->fetchAll($sql);
    }

    /**
     * Get viewer count
     */
    public function getViewerCount(): int
    {
        try {
            $sql = "SELECT COUNT(*) as count FROM broadcast_peers";
            $result = $this->db->fetch($sql);
            return (int) ($result['count'] ?? 0);
        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Auto-create tables if they don't exist
     */
    public static function createTables(): void
    {
        $db = \App\Core\Database::getInstance();

        $db->query("CREATE TABLE IF NOT EXISTS `broadcast` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `is_active` tinyint(1) DEFAULT 0,
            `admin_id` varchar(50) DEFAULT NULL,
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Seed row if empty
        $result = $db->fetch("SELECT id FROM broadcast WHERE id = 1");
        if (!$result) {
            $db->query("INSERT INTO broadcast (id, is_active) VALUES (1, 0)");
        }

        $db->query("CREATE TABLE IF NOT EXISTS `broadcast_peers` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `student_id` varchar(100) NOT NULL,
            `student_name` varchar(150) DEFAULT '',
            `offer` longtext DEFAULT NULL,
            `answer` longtext DEFAULT NULL,
            `status` enum('waiting','offer_ready','answer_ready','connected') DEFAULT 'waiting',
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_student` (`student_id`),
            KEY `idx_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}
