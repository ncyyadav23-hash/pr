<?php
require_once __DIR__ . '/config/database.php';

// Only allow running on localhost for safety
$host = $_SERVER['REMOTE_ADDR'] ?? ($_SERVER['SERVER_ADDR'] ?? '');
if ($host !== '127.0.0.1' && $host !== '::1' && PHP_SAPI !== 'cli') {
    echo "This script may only be run from localhost or CLI for security.";
    exit;
}

$email = 'admin@nepaltravel.com';
$passwordPlain = 'Admin@123'; // change after first login
$name = 'Administrator';

try {
    // create users table if missing (safe no-op if exists)
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('user','admin') NOT NULL DEFAULT 'user',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $hash = password_hash($passwordPlain, PASSWORD_DEFAULT);

    // ensure force_password_change column exists
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS force_password_change TINYINT(1) NOT NULL DEFAULT 0");

    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $row = $stmt->fetch();

    if ($row) {
        $pdo->prepare('UPDATE users SET name = ?, password = ?, role = ?, force_password_change = 1 WHERE id = ?')
            ->execute([$name, $hash, 'admin', $row['id']]);
        echo "Updated existing admin user: {$email}\n";
    } else {
        $pdo->prepare('INSERT INTO users (name, email, password, role, force_password_change) VALUES (?, ?, ?, ?, 1)')
            ->execute([$name, $email, $hash, 'admin']);
        echo "Created admin user: {$email}\n";
    }

    echo "Temporary password: {$passwordPlain}\n";
    echo "Now open login.php and sign in with the admin credentials. Remove this file after use.\n";
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage();
}

?>
