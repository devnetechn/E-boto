<?php
namespace App\Models;

use App\Core\Model;

/**
 * Admin Model
 * Handles admin and staff authentication
 */
class Admin extends Model
{
    protected string $table = 'tbl_admin';
    protected string $primaryKey = 'aid';

    /**
     * Find admin by username
     */
    public function findByUsername(string $username): ?array
    {
        $sql = "SELECT * FROM {$this->table} WHERE admin_username = ?";
        return $this->db->fetch($sql, [$username]);
    }

    /**
     * Verify admin credentials
     */
    public function verifyCredentials(string $username, string $password): ?array
    {
        $admin = $this->findByUsername($username);

        if ($admin && $password === $admin['admin_password']) {
            return $admin;
        }

        return null;
    }

    /**
     * Find staff by username
     */
    public function findStaffByUsername(string $username): ?array
    {
        $sql = "SELECT * FROM tbl_staff WHERE staff_username = ?";
        return $this->db->fetch($sql, [$username]);
    }

    /**
     * Verify staff credentials
     */
    public function verifyStaffCredentials(string $username, string $password): ?array
    {
        $staff = $this->findStaffByUsername($username);

        if ($staff && $password === $staff['staff_password']) {
            return $staff;
        }

        return null;
    }

    /**
     * Create new admin
     */
    public function createAdmin(string $username, string $password): string
    {
        return $this->create([
            'admin_username' => $username,
            'admin_password' => $password
        ]);
    }

    /**
     * Create new staff
     */
    public function createStaff(string $username, string $password): string
    {
        $sql = "INSERT INTO tbl_staff (staff_username, staff_password) VALUES (?, ?)";
        $this->db->query($sql, [$username, $password]);
        return $this->db->lastInsertId();
    }
}
