<?php
namespace App\Models;

use App\Core\Model;

/**
 * HallOfFame Model
 * Stores elected officers per year and department
 */
class HallOfFame extends Model
{
    protected string $table = 'hall_of_fame';
    protected string $primaryKey = 'id';

    // Available departments
    public const DEPARTMENTS = ['ELEMENTARY', 'SHS', 'COLLEGE'];

    /**
     * Save winners for a specific year and department
     */
    public function saveWinners(int $year, string $department, array $winners): bool
    {
        // First, delete existing records for this year and department
        $this->deleteByYearAndDepartment($year, $department);

        foreach ($winners as $position => $data) {
            if (!empty($data['candidate'])) {
                $sql = "INSERT INTO {$this->table} (year, department, position, candidate_name, votes, photo, created_at)
                        VALUES (?, ?, ?, ?, ?, ?, NOW())";

                $this->db->query($sql, [
                    $year,
                    $department,
                    $position,
                    $data['candidate'],
                    $data['votes'] ?? 0,
                    $data['photo'] ?? null
                ]);
            }
        }

        return true;
    }

    /**
     * Get all years with records
     */
    public function getYears(): array
    {
        $sql = "SELECT DISTINCT year FROM {$this->table} ORDER BY year DESC";
        $results = $this->db->fetchAll($sql);
        return array_column($results, 'year');
    }

    /**
     * Get all departments with records
     */
    public function getDepartments(): array
    {
        $sql = "SELECT DISTINCT department FROM {$this->table} ORDER BY department";
        $results = $this->db->fetchAll($sql);
        return array_column($results, 'department');
    }

    /**
     * Get winners by year and optional department
     */
    public function getByYear(int $year, ?string $department = null): array
    {
        if ($department) {
            $sql = "SELECT * FROM {$this->table} WHERE year = ? AND department = ? ORDER BY
                    CASE position
                        WHEN 'President' THEN 1
                        WHEN 'Vice President' THEN 2
                        WHEN 'Secretary' THEN 3
                        WHEN 'Treasurer' THEN 4
                        WHEN 'Auditor' THEN 5
                        WHEN 'Representative' THEN 6
                        ELSE 7
                    END";
            return $this->db->fetchAll($sql, [$year, $department]);
        }

        $sql = "SELECT * FROM {$this->table} WHERE year = ? ORDER BY
                department,
                CASE position
                    WHEN 'President' THEN 1
                    WHEN 'Vice President' THEN 2
                    WHEN 'Secretary' THEN 3
                    WHEN 'Treasurer' THEN 4
                    WHEN 'Auditor' THEN 5
                    WHEN 'Representative' THEN 6
                    ELSE 7
                END";

        return $this->db->fetchAll($sql, [$year]);
    }

    /**
     * Get all records grouped by year and department
     */
    public function getAllGroupedByYear(?string $department = null): array
    {
        $years = $this->getYears();
        $grouped = [];

        foreach ($years as $year) {
            $records = $this->getByYear($year, $department);

            if ($department) {
                $grouped[$year] = $records;
            } else {
                // Group by department within each year
                foreach ($records as $record) {
                    $dept = $record['department'];
                    if (!isset($grouped[$year][$dept])) {
                        $grouped[$year][$dept] = [];
                    }
                    $grouped[$year][$dept][] = $record;
                }
            }
        }

        return $grouped;
    }

    /**
     * Delete records by year
     */
    public function deleteByYear(int $year): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE year = ?";
        $this->db->query($sql, [$year]);
        return true;
    }

    /**
     * Delete records by year and department
     */
    public function deleteByYearAndDepartment(int $year, string $department): bool
    {
        $sql = "DELETE FROM {$this->table} WHERE year = ? AND department = ?";
        $this->db->query($sql, [$year, $department]);
        return true;
    }

    /**
     * Check if year already has records
     */
    public function yearExists(int $year): bool
    {
        $sql = "SELECT 1 FROM {$this->table} WHERE year = ? LIMIT 1";
        return $this->db->fetch($sql, [$year]) !== null;
    }

    /**
     * Check if year and department already has records
     */
    public function yearDepartmentExists(int $year, string $department): bool
    {
        $sql = "SELECT 1 FROM {$this->table} WHERE year = ? AND department = ? LIMIT 1";
        return $this->db->fetch($sql, [$year, $department]) !== null;
    }

    /**
     * Auto-create table if missing
     */
    public static function createTableIfNeeded(): void
    {
        $db = \App\Core\Database::getInstance();
        $db->query("CREATE TABLE IF NOT EXISTS `hall_of_fame` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `year` int(11) NOT NULL,
            `department` varchar(50) NOT NULL,
            `position` varchar(100) NOT NULL,
            `candidate_name` varchar(200) NOT NULL,
            `votes` int(11) DEFAULT 0,
            `photo` varchar(255) DEFAULT NULL,
            `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}
