<?php
require_once __DIR__ . '/config/database.php';

if (!isLoggedIn()) redirect('admin_login.php');

$user = getCurrentUser();
if (empty($user)) redirect('admin_login.php');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = trim($_POST['password'] ?? '');
    $password2 = trim($_POST['password2'] ?? '');
    if ($password === '' || strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $password2) $errors[] = 'Passwords do not match.';
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE users SET password = ?, force_password_change = 0 WHERE id = ?');
        $stmt->execute([$hash, $user['id']]);
        // refresh session
        $_SESSION['flash_message'] = 'Password updated. You may now access the admin dashboard.';
        redirect('admin.php');
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password | Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card">
            <h1>Change Admin Password</h1>
            <p class="auth-subtitle">You must set a new password before accessing the admin dashboard.</p>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error"><ul><?php foreach ($errors as $e) echo '<li>'.htmlspecialchars($e).'</li>'; ?></ul></div>
            <?php endif; ?>

            <form id="changePassForm" action="change_password.php" method="post" class="auth-form">
                <label><span>New password</span><input id="pw" type="password" name="password" required></label>
                <label><span>Repeat password</span><input id="pw2" type="password" name="password2" required></label>
                <div id="pwError" style="color:#b91c1c; margin-bottom:8px; display:none;"></div>
                <button type="submit" class="auth-submit">Save new password</button>
            </form>
            <script>
                (function(){
                    const form = document.getElementById('changePassForm');
                    const pw = document.getElementById('pw');
                    const pw2 = document.getElementById('pw2');
                    const err = document.getElementById('pwError');
                    form.addEventListener('submit', function(e){
                        err.style.display = 'none';
                        if (pw.value.length < 8) {
                            e.preventDefault(); err.textContent = 'Password must be at least 8 characters.'; err.style.display = 'block'; pw.focus(); return;
                        }
                        if (pw.value !== pw2.value) {
                            e.preventDefault(); err.textContent = 'Passwords do not match.'; err.style.display = 'block'; pw2.focus(); return;
                        }
                    });
                })();
            </script>
        </div>
    </div>
</body>
</html>
