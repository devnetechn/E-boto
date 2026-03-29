<?php
namespace App\Models;

use App\Core\Model;

/**
 * VotingSession Model
 * Controls voting session status (open/closed)
 */
class VotingSession extends Model
{
    protected string $table = 'voting_session';
    protected string $primaryKey = 'id';

    /**
     * Check if voting is active
     */
    public function isActive(): bool
    {
        $sql = "SELECT is_active FROM {$this->table} WHERE id = 1";
        $result = $this->db->fetch($sql);

        return $result && (int) $result['is_active'] === 1;
    }

    /**
     * Start voting session
     */
    public function start(): bool
    {
        $sql = "UPDATE {$this->table} SET is_active = 1 WHERE id = 1";
        $this->db->query($sql);
        return true;
    }

    /**
     * End voting session
     */
    public function end(): bool
    {
        $sql = "UPDATE {$this->table} SET is_active = 0 WHERE id = 1";
        $this->db->query($sql);
        return true;
    }

    /**
     * Toggle voting session
     */
    public function toggle(): bool
    {
        if ($this->isActive()) {
            return $this->end();
        } else {
            return $this->start();
        }
    }

    /**
     * Get current status
     */
    public function getStatus(): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE id = 1";
        $result = $this->db->fetch($sql);

        return [
            'is_active' => (bool) ($result['is_active'] ?? false),
            'created_at' => $result['created_at'] ?? null
        ];
    }

    /**
     * Ensure session row exists
     */
    public function ensureExists(): void
    {
        $sql = "SELECT 1 FROM {$this->table} WHERE id = 1";
        $exists = $this->db->fetch($sql);

        if (!$exists) {
            $sql = "INSERT INTO {$this->table} (id, is_active) VALUES (1, 0)";
            $this->db->query($sql);
        }
    }
}
