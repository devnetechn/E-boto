<?php
/**
 * SIS E-BOTO Voting System
 * Front Controller - Single Entry Point
 */

// Define application root path
define('APP_ROOT', dirname(__DIR__));

// Start session
session_start();

// Load configuration
require_once APP_ROOT . '/config/config.php';

// Autoloader for classes
spl_autoload_register(function ($class) {
    // Convert namespace to file path
    $prefix = 'App\\';
    $baseDir = APP_ROOT . '/app/';

    // Check if class uses the namespace prefix
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    // Get relative class name
    $relativeClass = substr($class, $len);

    // Convert namespace separators to directory separators
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    // Load the file if it exists
    if (file_exists($file)) {
        require $file;
    }
});

// Auto-create missing tables
App\Models\ActivityLog::createTable();
App\Models\Broadcast::createTables();
App\Models\HallOfFame::createTableIfNeeded();

// Create and run application
$app = new App\Core\App();
$app->run();
