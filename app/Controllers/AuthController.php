<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\Admin;
use App\Models\Voter;
use App\Models\ActivityLog;

/**
 * AuthController
 * Handles user authentication (login/logout)
 */
class AuthController extends Controller
{
    private Admin $adminModel;
    private Voter $voterModel;

    public function __construct()
    {
        $this->adminModel = new Admin();
        $this->voterModel = new Voter();
    }

    /**
     * Show login form
     */
    public function showLogin(): void
    {
        // Redirect if already logged in
        if ($this->isAuthenticated()) {
            if ($this->isAdmin()) {
                $this->redirect('/admin');
            } elseif ($this->isStaff()) {
                $this->redirect('/admin/voters');
            } else {
                $this->redirect('/dashboard');
            }
            return;
        }

        $this->view('auth/login', [
            'pageTitle' => 'Login',
            'csrf_token' => $this->generateCsrf()
        ], 'auth');
    }

    /**
     * Process login
     */
    public function login(): void
    {
        $schoolID = trim($this->post('schoolID', ''));
        $password = trim($this->post('password', ''));

        if (empty($schoolID) || empty($password)) {
            $this->view('auth/login', [
                'pageTitle' => 'Login',
                'error' => 'Please enter School ID and Password',
                'schoolID' => $schoolID,
                'csrf_token' => $this->generateCsrf()
            ], 'auth');
            return;
        }

        // 1. Check Admin
        $admin = $this->adminModel->verifyCredentials($schoolID, $password);
        if ($admin) {
            $_SESSION['schoolID'] = $admin['admin_username'];
            $_SESSION['full_name'] = $admin['admin_username'];
            $_SESSION['role'] = 'admin';
            $_SESSION['is_admin'] = true;

            (new ActivityLog())->log($admin['admin_username'], $admin['admin_username'], 'admin', 'Logged In');

            $this->setFlash('success', 'Welcome ' . $admin['admin_username'] . '!');
            $this->redirect('/admin');
            return;
        }

        // 2. Check Staff
        $staff = $this->adminModel->verifyStaffCredentials($schoolID, $password);
        if ($staff) {
            $_SESSION['schoolID'] = $staff['staff_username'];
            $_SESSION['full_name'] = $staff['staff_username'];
            $_SESSION['role'] = 'staff';
            $_SESSION['is_staff'] = true;

            (new ActivityLog())->log($staff['staff_username'], $staff['staff_username'], 'staff', 'Logged In');

            $this->setFlash('success', 'Welcome Staff ' . $staff['staff_username'] . '!');
            $this->redirect('/admin/voters');
            return;
        }

        // 3. Check Student in all voter tables
        $voter = $this->voterModel->verifyCredentials($schoolID, $password);
        if ($voter) {
            $_SESSION['schoolID'] = $voter['schoolID'];
            $_SESSION['full_name'] = $voter['full_name'];
            $_SESSION['department'] = $voter['department'];
            $_SESSION['table'] = $voter['source_table'];
            $_SESSION['role'] = 'student';
            $_SESSION['max_stocks'] = (int) ($voter['max_stocks'] ?? 1);

            (new ActivityLog())->log($voter['schoolID'], $voter['full_name'], 'student', 'Logged In');

            $this->setFlash('success', 'Welcome ' . $voter['full_name'] . '!');
            $this->redirect('/dashboard');
            return;
        }

        // 4. Invalid credentials
        $this->view('auth/login', [
            'pageTitle' => 'Login',
            'error' => 'Invalid School ID or Password!',
            'schoolID' => $schoolID,
            'csrf_token' => $this->generateCsrf()
        ], 'auth');
    }

    /**
     * API login for mobile app - returns JSON
     */
    public function appLogin(): void
    {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');

        $schoolID = trim($this->post('schoolID', ''));
        $password = trim($this->post('password', ''));

        if (empty($schoolID) || empty($password)) {
            echo json_encode(['success' => false, 'error' => 'Please enter School ID and Password']);
            return;
        }

        // 1. Check Admin
        $admin = $this->adminModel->verifyCredentials($schoolID, $password);
        if ($admin) {
            $_SESSION['schoolID'] = $admin['admin_username'];
            $_SESSION['full_name'] = $admin['admin_username'];
            $_SESSION['role'] = 'admin';
            $_SESSION['is_admin'] = true;

            echo json_encode([
                'success' => true,
                'role' => 'admin',
                'schoolID' => $admin['admin_username'],
                'fullName' => $admin['admin_username'],
                'sessionID' => session_id(),
            ]);
            return;
        }

        // 2. Check Staff
        $staff = $this->adminModel->verifyStaffCredentials($schoolID, $password);
        if ($staff) {
            $_SESSION['schoolID'] = $staff['staff_username'];
            $_SESSION['full_name'] = $staff['staff_username'];
            $_SESSION['role'] = 'staff';
            $_SESSION['is_staff'] = true;

            echo json_encode([
                'success' => true,
                'role' => 'staff',
                'schoolID' => $staff['staff_username'],
                'fullName' => $staff['staff_username'],
                'sessionID' => session_id(),
            ]);
            return;
        }

        // 3. Check Student
        $voter = $this->voterModel->verifyCredentials($schoolID, $password);
        if ($voter) {
            $_SESSION['schoolID'] = $voter['schoolID'];
            $_SESSION['full_name'] = $voter['full_name'];
            $_SESSION['department'] = $voter['department'];
            $_SESSION['table'] = $voter['source_table'];
            $_SESSION['role'] = 'student';
            $_SESSION['max_stocks'] = (int) ($voter['max_stocks'] ?? 1);

            echo json_encode([
                'success' => true,
                'role' => 'student',
                'schoolID' => $voter['schoolID'],
                'fullName' => $voter['full_name'],
                'department' => $voter['department'],
                'sessionID' => session_id(),
            ]);
            return;
        }

        echo json_encode(['success' => false, 'error' => 'Invalid School ID or Password']);
    }

    /**
     * Logout
     */
    public function logout(): void
    {
        // Log before session is destroyed
        if (!empty($_SESSION['schoolID'])) {
            (new ActivityLog())->log(
                $_SESSION['schoolID'],
                $_SESSION['full_name'] ?? $_SESSION['schoolID'],
                $_SESSION['role'] ?? 'student',
                'Logged Out'
            );
        }

        // Clear all session data
        $_SESSION = [];

        // Destroy session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        // Destroy session
        session_destroy();

        // Start new session for flash message
        session_start();
        $this->setFlash('success', 'You have been logged out.');

        $this->redirect('/login');
    }
}
