<?php
$env = parse_ini_file('.env');
$host = $env['DB_MARIADB_HOST'] ?? 'localhost';
$port = $env['DB_MARIADB_PORT'] ?? '3306';
$db   = $env['DB_MARIADB_DATABASE'] ?? 'n8n';
$user = $env['DB_MARIADB_USER'] ?? 'n8n_user';
$pass = $env['DB_MARIADB_PASSWORD'] ?? 'StrongPassword123';

try {
    $pdo = new PDO("mysql:host=$host;port=$port", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create database if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db` ");
    $pdo->exec("USE `$db` ");

    echo "Ensuring tables exist...\n";

    // Create conversations table
    $pdo->exec("CREATE TABLE IF NOT EXISTS conversations (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        platform_user_id VARCHAR(255) NOT NULL,
        platform VARCHAR(255) NOT NULL,
        created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY (platform_user_id, platform)
    )");

    // Create messages table
    $pdo->exec("CREATE TABLE IF NOT EXISTS messages (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        conversation_id BIGINT UNSIGNED NOT NULL,
        sender_type VARCHAR(255) NOT NULL,
        content TEXT NOT NULL,
        timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (conversation_id),
        FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE
    )");

    echo "Seeding data...\n";

    // Insert dummy conversations
    $convs = [
        ['platform_user_id' => 'user_123', 'platform' => 'globalrize'],
        ['platform_user_id' => 'user_456', 'platform' => 'sendpulse'],
        ['platform_user_id' => 'user_789', 'platform' => 'globalrize'],
    ];

    $stmtConv = $pdo->prepare("INSERT IGNORE INTO conversations (platform_user_id, platform) VALUES (?, ?)");
    foreach ($convs as $c) {
        $stmtConv->execute([$c['platform_user_id'], $c['platform']]);
    }

    // Get conversation IDs
    $stmtId = $pdo->query("SELECT platform_user_id, id FROM conversations");
    $dbConvs = $stmtId->fetchAll(PDO::FETCH_KEY_PAIR);

    // Insert dummy messages
    $messages = [
        ['user_123', 'user', 'Hello, I have a question about the course.'],
        ['user_123', 'bot', 'Sure! I can help you with that. Which course are you interested in?'],
        ['user_456', 'user', 'Can I speak with a human?'],
        ['user_456', 'bot', 'I have notified an administrator. They will get back to you soon.'],
        ['user_789', 'user', 'How do I reset my password?'],
        ['user_789', 'bot', 'You can reset your password by clicking on the Forgot Password link on the login page.'],
    ];

    $stmtMsg = $pdo->prepare("INSERT INTO messages (conversation_id, sender_type, content) VALUES (?, ?, ?)");
    foreach ($messages as $m) {
        $userId = $m[0];
        if (isset($dbConvs[$userId])) {
            $stmtMsg->execute([$dbConvs[$userId], $m[1], $m[2]]);
        }
    }

    echo "Database seeded successfully!\n";

} catch (\PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
