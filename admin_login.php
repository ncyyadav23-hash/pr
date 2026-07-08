<?php
require_once __DIR__ . '/config/database.php';

if (isLoggedIn() && isAdmin()) {
    redirect('admin.php');
}

$errors = [];
$email = '';
$flash = '';
if (!empty($_GET['message'])) {
    $flash = trim($_GET['message']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }
    if ($password === '') {
        $errors[] = 'Password is required.';
    }

    if (empty($errors)) {
        // Fetch core user fields first; `force_password_change` may not exist on older schemas.
        $stmt = $pdo->prepare('SELECT id, name, email, password, role FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        // If the optional column exists, fetch it separately to avoid SQL errors on older schemas
        if ($user) {
            try {
                $colCheck = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'users' AND COLUMN_NAME = 'force_password_change'");
                $colCheck->execute([DB_NAME]);
                $hasCol = (bool) $colCheck->fetchColumn();
                if ($hasCol) {
                    $f = $pdo->prepare('SELECT force_password_change FROM users WHERE id = ?');
                    $f->execute([$user['id']]);
                    $user['force_password_change'] = $f->fetchColumn();
                } else {
                    $user['force_password_change'] = 0;
                }
            } catch (Exception $e) {
                $user['force_password_change'] = 0;
            }
        }

        $isAdminUser = false;
        if ($user) {
            if (!empty($user['role']) && $user['role'] === 'admin') $isAdminUser = true;
            if (!empty($user['email']) && strtolower($user['email']) === 'admin@nepaltravel.com') $isAdminUser = true;
        }

        if ($user && $isAdminUser && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role'] ?? 'admin',
            ];
            // If admin must change password, redirect to change page first
            if (!empty($user['force_password_change'])) {
                $_SESSION['must_change_password'] = true;
                redirect('change_password.php');
            }
            redirect('admin.php');
        }

        $errors[] = 'Invalid admin credentials.';
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Nepal Tour and Travel</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card">
            <h1>Admin Console Login</h1>
            <p class="auth-subtitle">Sign in with an administrator account to access the management dashboard.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($flash): ?>
                <div class="alert alert-info"><?= htmlspecialchars($flash) ?></div>
            <?php endif; ?>
            <form id="adminLoginForm" action="admin_login.php" method="post" class="auth-form">
                <label>
                    <span>Email</span>
                    <input id="email" type="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
                </label>
                <label>
                    <span>Password</span>
                    <input id="password" type="password" name="password" required>
                </label>
                <div id="loginError" style="color:#b91c1c; margin-bottom:8px; display:none;"></div>
                <button type="submit" class="auth-submit">Sign In as Admin</button>
            </form>
            <script>
                (function(){
                    const form = document.getElementById('adminLoginForm');
                    const email = document.getElementById('email');
                    const pw = document.getElementById('password');
                    const err = document.getElementById('loginError');
                    form.addEventListener('submit', function(e){
                        err.style.display = 'none';
                        if (!email.value || !email.value.includes('@')) { e.preventDefault(); err.textContent = 'Please enter a valid email.'; err.style.display = 'block'; email.focus(); return; }
                        if (!pw.value) { e.preventDefault(); err.textContent = 'Please enter your password.'; err.style.display = 'block'; pw.focus(); return; }
                    });
                })();
            </script>

            <p class="auth-footer">Return to <a href="index.php">home</a>.</p>
        </div>
    </div>
</body>
</html>
