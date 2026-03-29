<?php
namespace App\Models;

use App\Core\Model;

/**
 * Candidate Model
 * Handles candidate CRUD operations
 */
class Candidate extends Model
{
    protected string $table = 'candidate';
    protected string $primaryKey = 'candidateID';

    /**
     * Get all candidates
     */
    public function all(): array
    {
        $sql = "SELECT * FROM {$this->table} ORDER BY position, lname, fname";
        return $this->db->fetchAll($sql);
    }

    /**
     * Get candidates by department
     */
    public function getByDepartment(string $department): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE department = ? ORDER BY position, lname, fname";
        return $this->db->fetchAll($sql, [$department]);
    }

    /**
     * Get candidates by position
     */
    public function getByPosition(string $position): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE position = ? ORDER BY lname, fname";
        return $this->db->fetchAll($sql, [$position]);
    }

    /**
     * Get candidates by position and department
     */
    public function getByPositionAndDepartment(string $position, string $department): array
    {
        $sql = "SELECT * FROM {$this->table} WHERE position = ? AND department = ? ORDER BY lname, fname";
        return $this->db->fetchAll($sql, [$position, $department]);
    }

    /**
     * Get full name of candidate
     */
    public function getFullName(array $candidate): string
    {
        return trim($candidate['fname'] . ' ' . ($candidate['mname'] ? $candidate['mname'] . ' ' : '') . $candidate['lname']);
    }

    /**
     * Create a new candidate
     */
    public function createCandidate(array $data): string
    {
        $columns = ['position', 'party', 'fname', 'mname', 'lname', 'gender', 'year', 'platform', 'reason', 'department'];
        $values = [];
        $params = [];

        foreach ($columns as $col) {
            $values[] = $data[$col] ?? '';
            $params[] = '?';
        }

        // Handle photo if provided
        if (!empty($data['photo'])) {
            $columns[] = 'photo';
            $values[] = $data['photo'];
            $params[] = '?';
        }

        $columnStr = implode(', ', $columns);
        $paramStr = implode(', ', $params);

        $sql = "INSERT INTO {$this->table} ({$columnStr}) VALUES ({$paramStr})";
        $this->db->query($sql, $values);

        return $this->db->lastInsertId();
    }

    /**
     * Update candidate
     */
    public function updateCandidate(int $id, array $data): bool
    {
        $columns = ['position', 'party', 'fname', 'mname', 'lname', 'gender', 'year', 'platform', 'reason'];
        $setParts = [];
        $values = [];

        foreach ($columns as $col) {
            if (isset($data[$col])) {
                $setParts[] = "{$col} = ?";
                $values[] = $data[$col];
            }
        }

        // Handle photo if provided
        if (!empty($data['photo'])) {
            $setParts[] = "photo = ?";
            $values[] = $data['photo'];
        }

        if (empty($setParts)) {
            return false;
        }

        $values[] = $id;
        $sql = "UPDATE {$this->table} SET " . implode(', ', $setParts) . " WHERE {$this->primaryKey} = ?";

        $stmt = $this->db->query($sql, $values);
        return $stmt->rowCount() > 0;
    }

    /**
     * Delete candidate and their photo
     */
    public function deleteCandidate(int $id): ?string
    {
        // Get photo filename before deleting
        $candidate = $this->find($id);
        $photo = $candidate['photo'] ?? null;

        $sql = "DELETE FROM {$this->table} WHERE {$this->primaryKey} = ?";
        $this->db->query($sql, [$id]);

        return $photo;
    }

    /**
     * Get party distribution
     */
    public function getPartyDistribution(): array
    {
        $sql = "SELECT party, COUNT(*) as count FROM {$this->table} GROUP BY party";
        $results = $this->db->fetchAll($sql);

        $distribution = [];
        foreach ($results as $row) {
            $party = $row['party'] ?: 'Independent';
            $distribution[$party] = (int) $row['count'];
        }

        return $distribution;
    }

    /**
     * Get candidates grouped by position for a department
     */
    public function getGroupedByPosition(string $department): array
    {
        $positions = ['PRESIDENT', 'VICE PRESIDENT', 'SECRETARY', 'TREASURER', 'AUDITOR', 'REPRESENTATIVE'];
        $grouped = [];

        foreach ($positions as $position) {
            $grouped[$position] = $this->getByPositionAndDepartment($position, $department);
        }

        return $grouped;
    }

    /**
     * Count candidates
     */
    public function countByDepartment(string $department): int
    {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE department = ?";
        $result = $this->db->fetch($sql, [$department]);
        return (int) ($result['count'] ?? 0);
    }
}
