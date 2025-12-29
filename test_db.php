<?php
$env = parse_ini_file('.env');
$host = $env['DB_MARIADB_HOST'] ?? 'localhost';
$port = $env['DB_MARIADB_PORT'] ?? '3306';
$db   = $env['DB_MARIADB_DATABASE'] ?? 'n8n';
$user = $env['DB_MARIADB_USER'] ?? 'n8n_user';
$pass = $env['DB_MARIADB_PASSWORD'] ?? 'StrongPassword123';

$dsn = "mysql:host=$host;port=$port;dbname=$db";
echo "Connecting to $dsn as $user...\n";

try {
     $pdo = new PDO($dsn, $user, $pass);
     echo "Connected successfully\n";
} catch (\PDOException $e) {
     echo "Connection failed: " . $e->getMessage() . "\n";
}
