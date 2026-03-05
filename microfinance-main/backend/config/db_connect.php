<?php
/**
 * Database Connection Configuration
 * Include this file in all API endpoints that need database access
 */

// Load environment variables
require_once dirname(__FILE__) . '/../../.env.php';

// Database Configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'microfinance_db');
define('DB_PORT', getenv('DB_PORT') ?: 3306);

// Create MySQLi connection
$mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

// Check connection
if ($mysqli->connect_error) {
    http_response_code(500);
    die(json_encode([
        'success' => false,
        'message' => 'Database connection failed: ' . $mysqli->connect_error
    ]));
}

// Set charset to UTF-8
$mysqli->set_charset("utf8mb4");

// Set error mode
$mysqli->report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

?>
