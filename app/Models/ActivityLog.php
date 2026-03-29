<?php
namespace App\Models;

use App\Core\Model;

class ActivityLog extends Model
{
    protected string $table = 'activity_log';
    protected string $primaryKey = 'id';

    /**
     * Log an activity
     */
    public function log(string $userId, string $userName, string $role, string $action, ?string $details = null): string
    {
        try {
            return $this->create([
                'user_id' => $userId,
                'user_name' => $userName,
                'role' => $role,
                'action' => $action,
                'details' => $details
            ]);
        } catch (\Exception $e) {
            self::createTable();
            try {
                return $this->create([
                    'user_id' => $userId,
                    'user_name' => $userName,
                    'role' => $role,
                    'action' => $action,
                    'details' => $details
                ]);
            } catch (\Exception $e) {
                return '0';
            }
        }
    }

    /**
     * Auto-create table if missing
     */
    public static function createTable(): void
    {
        $db = \App\Core\Database::getInstance();
        $db->query("CREATE TABLE IF NOT EXISTS `activity_log` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `user_id` varchar(100) NOT NULL,
            `user_name` varchar(150) NOT NULL,
            `role` varchar(50) NOT NULL,
            `action` varchar(255) NOT NULL,
            `details` text DEFAULT NULL,
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    /**
     * Get recent activities for dashboard
     */
    public function getRecent(int $limit = 15): array
    {
        $sql = "SELECT * FROM {$this->table} ORDER BY created_at DESC LIMIT ?";
        return $this->db->fetchAll($sql, [$limit]);
    }
}
