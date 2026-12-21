<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);

echo 'PHP works<br>';
echo 'MySQL driver: ' . (extension_loaded('pdo_mysql') ? 'yes' : 'NO') . '<br>';

require __DIR__ . '/config/database.php';
echo 'Database connected<br>';

$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
echo 'Tables: ' . (implode(', ', $tables) ?: 'NONE');
