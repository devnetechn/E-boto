<?php
namespace App\Models;

use App\Core\Model;
use App\Core\Database;

/**
 * Voter Model
 * Handles operations for all voter tables (Elementary, JHS, SHS, College)
 */
class Voter extends Model
{
    protected string $table = '';
    protected string $primaryKey = 'id';

    // Department to table mapping
    private array $tables = [
        'Elementary' => 'voters_elementary',
        'Junior High School' => 'voters_jhs',
        'JHS' => 'voters_jhs',
        'Senior High School' => 'voters_shs',
        'SHS' => 'voters_shs',
        'College' => 'voters_college'
    ];

    // Department display names
    private array $departmentNames = [
        'voters_elementary' => 'Elementary',
        'voters_jhs' => 'Junior High School',
        'voters_shs' => 'Senior High School',
        'voters_college' => 'College'
    ];

    /**
     * Get table name for a department
     */
    public function getTableForDepartment(string $department): string
    {
        return $this->tables[$department] ?? 'voters_shs';
    }

    /**
     * Get department name from table
     */
    public function getDepartmentFromTable(string $table): string
    {
        return $this->departmentNames[$table] ?? 'Unknown';
    }

    /**
     * Find voter by school ID across all tables
     */
    public function findBySchoolID(string $schoolID): ?array
    {
        foreach ($this->tables as $dept => $table) {
            // Skip duplicate mappings
            if (in_array($dept, ['JHS', 'SHS'])) continue;

            $sql = "SELECT *, COALESCE(max_stocks, 1) as max_stocks, '{$table}' as source_table, '{$dept}' as department FROM {$table} WHERE schoolID = ?";
            $result = $this->db->fetch($sql, [$schoolID]);

            if ($result) {
                return $result;
            }
        }

        return null;
    }

    /**
     * Find voter in specific table
     */
    public function findInTable(string $table, string $schoolID): ?array
    {
        $sql = "SELECT * FROM {$table} WHERE schoolID = ?";
        return $this->db->fetch($sql, [$schoolID]);
    }

    /**
     * Verify voter credentials
     */
    public function verifyCredentials(string $schoolID, string $password): ?array
    {
        $voter = $this->findBySchoolID($schoolID);

        if ($voter && $password === $voter['password']) {
            return $voter;
        }

        return null;
    }

    /**
     * Check if voter has already voted
     */
    public function hasVoted(string $schoolID): bool
    {
        $voter = $this->findBySchoolID($schoolID);
        return $voter && $voter['status'] == 0;
    }

    /**
     * Mark voter as voted (status = 0)
     */
    public function markAsVoted(string $table, string $schoolID): bool
    {
        $sql = "UPDATE {$table} SET status = 0 WHERE schoolID = ?";
        $stmt = $this->db->query($sql, [$schoolID]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Get all voters from all tables with voting status
     */
    public function getAllWithStatus(?string $departmentFilter = null): array
    {
        $allVoters = [];

        $tablesToQuery = [
            'voters_college' => 'College',
            'voters_shs' => 'Senior High',
            'voters_jhs' => 'Junior High',
            'voters_elementary' => 'Elementary'
        ];

        foreach ($tablesToQuery as $table => $dept) {
            if ($departmentFilter && $dept !== $departmentFilter) {
                continue;
            }

            $sql = "SELECT v.*, COALESCE(v.max_stocks, 1) as max_stocks,
                    CASE WHEN s.id IS NOT NULL THEN 'Voted' ELSE 'Not Voted' END AS vote_status,
                    '{$dept}' as department
                    FROM {$table} v
                    LEFT JOIN score s ON v.schoolID = s.schoolID
                    ORDER BY v.full_name ASC";

            $voters = $this->db->fetchAll($sql);
            $allVoters = array_merge($allVoters, $voters);
        }

        return $allVoters;
    }

    /**
     * Create a new voter
     */
    public function createVoter(string $table, array $data): string
    {
        $sql = "INSERT INTO {$table} (schoolID, password, status, full_name, course, year, max_stocks)
                VALUES (?, ?, ?, ?, ?, ?, ?)";

        $this->db->query($sql, [
            $data['schoolID'],
            $data['password'],
            $data['status'] ?? 1,
            $data['full_name'],
            $data['course'] ?? '',
            $data['year'] ?? '',
            $data['max_stocks'] ?? 1
        ]);

        return $this->db->lastInsertId();
    }

    /**
     * Check if school ID exists in table
     */
    public function existsInTable(string $table, string $schoolID): bool
    {
        $sql = "SELECT 1 FROM {$table} WHERE schoolID = ? LIMIT 1";
        return $this->db->fetch($sql, [$schoolID]) !== null;
    }

    /**
     * Update voter
     */
    public function updateVoter(string $table, string $originalSchoolID, array $data): bool
    {
        if (isset($data['max_stocks'])) {
            $sql = "UPDATE {$table} SET schoolID = ?, full_name = ?, course = ?, year = ?, max_stocks = ? WHERE schoolID = ?";
            $stmt = $this->db->query($sql, [
                $data['schoolID'],
                $data['full_name'],
                $data['course'] ?? '',
                $data['year'] ?? '',
                (int) $data['max_stocks'],
                $originalSchoolID
            ]);
        } else {
            $sql = "UPDATE {$table} SET schoolID = ?, full_name = ?, course = ?, year = ? WHERE schoolID = ?";
            $stmt = $this->db->query($sql, [
                $data['schoolID'],
                $data['full_name'],
                $data['course'] ?? '',
                $data['year'] ?? '',
                $originalSchoolID
            ]);
        }

        return $stmt->rowCount() > 0;
    }

    /**
     * Delete voter by school ID
     */
    public function deleteVoter(string $table, string $schoolID): bool
    {
        $sql = "DELETE FROM {$table} WHERE schoolID = ?";
        $stmt = $this->db->query($sql, [$schoolID]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Delete voters by school IDs (bulk delete)
     */
    public function bulkDelete(array $voterData): int
    {
        $deleted = 0;

        foreach ($voterData as $item) {
            [$schoolID, $department] = explode('|', $item);
            $table = $this->getTableFromDisplayDept($department);

            if ($this->deleteVoter($table, $schoolID)) {
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * Get table from display department name
     */
    private function getTableFromDisplayDept(string $dept): string
    {
        $map = [
            'College' => 'voters_college',
            'Senior High' => 'voters_shs',
            'Junior High' => 'voters_jhs',
            'Elementary' => 'voters_elementary'
        ];

        return $map[$dept] ?? 'voters_shs';
    }

    /**
     * Reset all voters status to 1 (can vote)
     */
    public function resetAllStatus(): void
    {
        $tables = ['voters_elementary', 'voters_jhs', 'voters_shs', 'voters_college'];

        foreach ($tables as $table) {
            $this->db->query("UPDATE {$table} SET status = 1");
        }
    }

    /**
     * Count total voters
     */
    public function countAll(): int
    {
        $total = 0;
        $tables = ['voters_elementary', 'voters_jhs', 'voters_shs', 'voters_college'];

        foreach ($tables as $table) {
            $result = $this->db->fetch("SELECT COUNT(*) as count FROM {$table}");
            $total += (int) ($result['count'] ?? 0);
        }

        return $total;
    }

    /**
     * Count voters who have voted
     */
    public function countVoted(): int
    {
        $result = $this->db->fetch("SELECT COUNT(*) as count FROM score");
        return (int) ($result['count'] ?? 0);
    }

    /**
     * Change voter password
     */
    public function changePassword(string $table, string $schoolID, string $newPassword): bool
    {
        $sql = "UPDATE {$table} SET password = ? WHERE schoolID = ?";
        $stmt = $this->db->query($sql, [$newPassword, $schoolID]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Get recent voting activity - who voted (with time) and who hasn't
     */
    public function getRecentVotingActivity(int $limit = 20): array
    {
        $activity = [];

        $tablesToQuery = [
            'voters_college' => 'College',
            'voters_shs' => 'Senior High',
            'voters_jhs' => 'Junior High',
            'voters_elementary' => 'Elementary'
        ];

        foreach ($tablesToQuery as $table => $dept) {
            // Get voters who have voted (with vote time)
            $sql = "SELECT v.schoolID, v.full_name, v.course, v.year,
                           '{$dept}' as department,
                           s.vote_time, s.created_at,
                           'Voted' as vote_status
                    FROM {$table} v
                    INNER JOIN score s ON v.schoolID = s.schoolID
                    ORDER BY s.created_at DESC";

            $voted = $this->db->fetchAll($sql);
            $activity = array_merge($activity, $voted);

            // Get voters who haven't voted yet
            $sql = "SELECT v.schoolID, v.full_name, v.course, v.year,
                           '{$dept}' as department,
                           NULL as vote_time, NULL as created_at,
                           'Not Voted' as vote_status
                    FROM {$table} v
                    LEFT JOIN score s ON v.schoolID = s.schoolID
                    WHERE s.id IS NULL
                    ORDER BY v.full_name ASC";

            $notVoted = $this->db->fetchAll($sql);
            $activity = array_merge($activity, $notVoted);
        }

        // Sort: voted first (by created_at desc), then not voted
        usort($activity, function ($a, $b) {
            if ($a['vote_status'] === 'Voted' && $b['vote_status'] !== 'Voted') return -1;
            if ($a['vote_status'] !== 'Voted' && $b['vote_status'] === 'Voted') return 1;
            if ($a['vote_status'] === 'Voted' && $b['vote_status'] === 'Voted') {
                return strtotime($b['created_at'] ?? '0') - strtotime($a['created_at'] ?? '0');
            }
            return strcmp($a['full_name'] ?? '', $b['full_name'] ?? '');
        });

        return $activity;
    }

    /**
     * Count voters who haven't voted yet
     */
    public function countNotVoted(): int
    {
        $total = 0;
        $tables = ['voters_elementary', 'voters_jhs', 'voters_shs', 'voters_college'];

        foreach ($tables as $table) {
            $sql = "SELECT COUNT(*) as count FROM {$table} v
                    LEFT JOIN score s ON v.schoolID = s.schoolID
                    WHERE s.id IS NULL";
            $result = $this->db->fetch($sql);
            $total += (int) ($result['count'] ?? 0);
        }

        return $total;
    }
}
