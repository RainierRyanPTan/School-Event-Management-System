<?php

$host = getenv('DB_HOST') ?: 'mysql-student-management-ororochellefaye0226-dbce.h.aivencloud.com';
$dbname = getenv('DB_NAME') ?: 'defaultdb';
$username = getenv('DB_USER') ?: 'avnadmin';
$password = getenv('DB_PASSWORD') ?: 'AVNS_Lk4APtVPDAiu35Iymes';
$port = getenv('DB_PORT') ?: '15544';

$missing = array_filter(
    ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'],
    fn ($key) => !getenv($key)
);

if ($missing) {
    http_response_code(500);
    exit('Missing variables: ' . implode(', ', $missing));
}

try {
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_SSL_CA => __DIR__ . '/ca.pem'
        ]
    );
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Database error code: ' . $e->getCode());
}
