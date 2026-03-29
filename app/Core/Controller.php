<?php
namespace App\Core;

/**
 * Base Controller Class
 * Provides common functionality for all controllers
 */
abstract class Controller
{
    protected array $data = [];

    /**
     * Render a view with optional data
     */
    protected function view(string $name, array $data = [], string $layout = 'main'): void
    {
        // Extract data to make variables available in view
        extract($data);

        // Start output buffering for content
        ob_start();

        $viewPath = APP_ROOT . '/app/Views/' . $name . '.php';
        if (!file_exists($viewPath)) {
            die("View not found: {$name}");
        }
        require $viewPath;

        $content = ob_get_clean();

        // Load layout
        $layoutPath = APP_ROOT . '/app/Views/layouts/' . $layout . '.php';
        if (file_exists($layoutPath)) {
            require $layoutPath;
        } else {
            echo $content;
        }
    }

    /**
     * Render view without layout
     */
    protected function viewPartial(string $name, array $data = []): void
    {
        extract($data);

        $viewPath = APP_ROOT . '/app/Views/' . $name . '.php';
        if (!file_exists($viewPath)) {
            die("View not found: {$name}");
        }
        require $viewPath;
    }

    /**
     * Redirect to a URL
     */
    protected function redirect(string $url): void
    {
        header("Location: " . APP_URL . $url);
        exit;
    }

    /**
     * Redirect to external URL
     */
    protected function redirectExternal(string $url): void
    {
        header("Location: " . $url);
        exit;
    }

    /**
     * Return JSON response
     */
    protected function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    /**
     * Check if user is authenticated
     */
    protected function isAuthenticated(): bool
    {
        return isset($_SESSION['schoolID']) && !empty($_SESSION['schoolID']);
    }

    /**
     * Check if user is admin
     */
    protected function isAdmin(): bool
    {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
    }

    /**
     * Check if user is staff
     */
    protected function isStaff(): bool
    {
        return isset($_SESSION['role']) && $_SESSION['role'] === 'staff';
    }

    /**
     * Require authentication - redirect to login if not authenticated
     */
    protected function requireAuth(): void
    {
        if (!$this->isAuthenticated()) {
            $this->redirect('/login');
        }
    }

    /**
     * Require admin role
     */
    protected function requireAdmin(): void
    {
        $this->requireAuth();
        if (!$this->isAdmin()) {
            $this->redirect('/dashboard');
        }
    }

    /**
     * Require staff role
     */
    protected function requireStaff(): void
    {
        $this->requireAuth();
        if (!$this->isStaff() && !$this->isAdmin()) {
            $this->redirect('/dashboard');
        }
    }

    /**
     * Get POST data
     */
    protected function post(string $key, $default = null)
    {
        return $_POST[$key] ?? $default;
    }

    /**
     * Get GET data
     */
    protected function get(string $key, $default = null)
    {
        return $_GET[$key] ?? $default;
    }

    /**
     * Get all POST data
     */
    protected function postAll(): array
    {
        return $_POST;
    }

    /**
     * Set flash message
     */
    protected function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message
        ];
    }

    /**
     * Get and clear flash message
     */
    protected function getFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    /**
     * Get current session user data
     */
    protected function getUser(): array
    {
        return [
            'schoolID' => $_SESSION['schoolID'] ?? null,
            'full_name' => $_SESSION['full_name'] ?? null,
            'department' => $_SESSION['department'] ?? null,
            'role' => $_SESSION['role'] ?? 'student',
            'table' => $_SESSION['table'] ?? null
        ];
    }

    /**
     * Validate CSRF token
     */
    protected function validateCsrf(): bool
    {
        $token = $this->post('_token') ?? '';
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Generate CSRF token
     */
    protected function generateCsrf(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}
