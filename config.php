<?php
/**
 * Application Configuration
 * SOCSARGEN Annual Voting System
 */

// Prevent direct access
if (!defined('APP_ROOT')) {
    die('Direct access not permitted');
}

// Detect environment
$_is_production = (strpos($_SERVER['HTTP_HOST'] ?? '', 'everest.stratfordgensan.com') !== false);

// Database Configuration
if ($_is_production) {
    define('DB_HOST', 'localhost');
    define('DB_USER', 'u813291982_eversuns');
    define('DB_PASS', '[plx0GZu8V@');
    define('DB_NAME', 'u813291982_eversdb');
} else {
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'voting');
}

// Application Settings
define('APP_NAME', 'SOCSARGEN Annual');
$_app_scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_app_host = $_SERVER['HTTP_HOST'] ?? 'localhost';
if ($_is_production) {
    define('APP_URL', $_app_scheme . '://' . $_app_host . '/public');
} else {
    define('APP_URL', $_app_scheme . '://' . $_app_host . '/voting/public');
}

// Session Configuration
define('SESSION_LIFETIME', 3600); // 1 hour

// File Upload Settings
define('UPLOAD_PATH', APP_ROOT . '/public/candidate/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif']);

// Department Constants
define('DEPARTMENTS', [
    'Elementary' => 'voters_elementary',
    'JHS' => 'voters_jhs',
    'SHS' => 'voters_shs',
    'College' => 'voters_college'
]);

// Position Constants
define('POSITIONS', [
    'PRESIDENT',
    'VICE PRESIDENT',
    'SECRETARY',
    'TREASURER',
    'AUDITOR',
    'REPRESENTATIVE'
]);
