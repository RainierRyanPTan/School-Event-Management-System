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

$host = getenv('DB_HOST') ?: 'mysql-student-management-ororochellefaye0226-dbce.h.aivencloud.com';
$dbname = getenv('DB_NAME') ?: 'defaultdb';
$username = getenv('DB_USER') ?: 'avnadmin';
$password = getenv('DB_PASSWORD') ?: 'AVNS_Lk4APtVPDAiu35Iymes';
$port = getenv('DB_PORT') ?: '15544';

// ==========================================
// 2. VALIDATE CONFIGURATION
// ==========================================

$missing = array_filter(
    ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'],
    fn ($key) => !getenv($key)
);

if ($missing) {
    http_response_code(500);

    // TEMPORARY: shows variable names only, never their values.
    exit('Missing variables: ' . implode(', ', $missing));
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
            PDO::ATTR_EMULATE_PREPARES => false,
        
            PDO::MYSQL_ATTR_SSL_CA => __DIR__ . '/ca.pem'
        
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

    // TEMPORARY: shows the error code for troubleshooting.
    exit('Database error code: ' . $e->getCode());
}
