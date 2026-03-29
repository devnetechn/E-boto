<?php
namespace App\Core;

/**
 * Router Class
 * Handles URL routing to controllers
 */
class Router
{
    private array $routes = [];
    private array $params = [];

    /**
     * Add a GET route
     */
    public function get(string $path, array $handler): self
    {
        $this->addRoute('GET', $path, $handler);
        return $this;
    }

    /**
     * Add a POST route
     */
    public function post(string $path, array $handler): self
    {
        $this->addRoute('POST', $path, $handler);
        return $this;
    }

    /**
     * Add route for any method
     */
    public function any(string $path, array $handler): self
    {
        $this->addRoute('GET', $path, $handler);
        $this->addRoute('POST', $path, $handler);
        return $this;
    }

    /**
     * Add a route
     */
    private function addRoute(string $method, string $path, array $handler): void
    {
        // Convert route parameters to regex
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $path);
        $pattern = '#^' . $pattern . '$#';

        $this->routes[$method][$pattern] = $handler;
    }

    /**
     * Dispatch the request
     */
    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = $this->getUri();

        // Check for matching route
        if (isset($this->routes[$method])) {
            foreach ($this->routes[$method] as $pattern => $handler) {
                if (preg_match($pattern, $uri, $matches)) {
                    // Extract named parameters
                    $this->params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                    $this->callHandler($handler);
                    return;
                }
            }
        }

        // No route found - 404
        $this->notFound();
    }

    /**
     * Get the current URI
     */
    private function getUri(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';

        // Remove query string
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }

        // Remove base paths (handle localhost /voting/public, /voting, and hosting /public)
        $basePaths = ['/voting/public', '/voting', '/public'];
        foreach ($basePaths as $basePath) {
            if (strpos($uri, $basePath) === 0) {
                $uri = substr($uri, strlen($basePath));
                break;
            }
        }

        // Clean up double slashes
        $uri = preg_replace('#/+#', '/', $uri);

        // Ensure leading slash
        if (empty($uri) || $uri[0] !== '/') {
            $uri = '/' . $uri;
        }

        return rtrim($uri, '/') ?: '/';
    }

    /**
     * Call the route handler
     */
    private function callHandler(array $handler): void
    {
        [$controllerClass, $method] = $handler;

        if (!class_exists($controllerClass)) {
            die("Controller not found: {$controllerClass}");
        }

        $controller = new $controllerClass();

        if (!method_exists($controller, $method)) {
            die("Method not found: {$controllerClass}::{$method}");
        }

        // Call with parameters
        call_user_func_array([$controller, $method], $this->params);
    }

    /**
     * Handle 404 Not Found
     */
    private function notFound(): void
    {
        http_response_code(404);
        echo '<h1>404 - Page Not Found</h1>';
        echo '<p>The page you requested could not be found.</p>';
        echo '<a href="' . APP_URL . '/login">Go to Login</a>';
    }

    /**
     * Get route parameters
     */
    public function getParams(): array
    {
        return $this->params;
    }
}
