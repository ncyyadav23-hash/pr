<?php
require_once __DIR__ . '/config/database.php';

// Only allow from localhost for safety
$host = $_SERVER['REMOTE_ADDR'] ?? ($_SERVER['SERVER_ADDR'] ?? '');
if (!in_array($host, ['127.0.0.1', '::1']) && PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? 'admin@nepaltravel.com');
    $pw = $_POST['password'] ?? '';
    $pw2 = $_POST['password2'] ?? '';
    if ($pw === '' || strlen($pw) < 8) {
        $message = 'Password must be at least 8 characters.';
    } elseif ($pw !== $pw2) {
        $message = 'Passwords do not match.';
    } else {
        $hash = password_hash($pw, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET password = ?, force_password_change = 0 WHERE email = ?');
        $stmt->execute([$hash, $email]);
        $_SESSION['flash_message'] = 'Admin password reset. Please sign in.';
        redirect('admin_login.php');
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Reset Admin Password (Local)</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card">
            <h1>Reset Admin Password (Local)</h1>
            <p class="auth-subtitle">This page is only available on localhost. Use to set a new admin password.</p>
            <?php if ($message): ?><div class="alert alert-error"><?=htmlspecialchars($message)?></div><?php endif; ?>
            <form method="post">
                <label><span>Admin email</span><input name="email" value="admin@nepaltravel.com" required></label>
                <label><span>New password</span><input type="password" name="password" required></label>
                <label><span>Repeat password</span><input type="password" name="password2" required></label>
                <button class="auth-submit" type="submit">Set password</button>
            </form>
            <p style="margin-top:12px"><a href="admin_login.php">Back to admin login</a></p>
        </div>
    </div>
</body>
</html>
