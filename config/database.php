
<?php

/**
 * DATABASE CONFIGURATION
 * School Event Management System
 *
 * Establishes a secure PDO database connection.
 *
 * Database credentials are loaded from
 * environment variables instead of hardcoded values.
 */

// ==========================================
// 1. RETRIEVE DATABASE CONFIGURATION
// ==========================================

$host = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'school_event_management';
$username = getenv('DB_USER') ?: 'YOUR_DATABASE_USERNAME';
$password = getenv('DB_PASSWORD') ?: 'YOUR_DATABASE_PASSWORD';
$port = getenv('DB_PORT') ?: '3306';

// ==========================================
// 2. VALIDATE CONFIGURATION
// ==========================================

if (
    $host === '' ||
    $dbname === '' ||
    $username === '' ||
    $password === ''
) {
    error_log(
        'Database configuration error: One or more required '
        . 'database environment variables are missing.'
    );

    http_response_code(500);

    exit(
        'Application configuration error. '
        . 'Please contact the system administrator.'
    );
}

// ==========================================
// 3. ESTABLISH PDO CONNECTION
// ==========================================

try {

    $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

    $pdo = new PDO(
        $dsn,
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {

    // Keep technical details in server logs only.
    error_log(
        'Database connection failed: ' . $e->getMessage()
    );

    http_response_code(500);

    exit(
        'Unable to connect to the database. '
        . 'Please try again later.'
    );
}
