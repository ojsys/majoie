<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once __DIR__ . '/auth.php';

// Redirect if already logged in
if (isAdmin()) {
    header('Location: ' . APP_URL . '/admin/');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (attemptLogin($username, $password)) {
        header('Location: ' . APP_URL . '/admin/');
        exit;
    }
    $error = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — <?= h(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <style>
        body { display:flex; align-items:center; justify-content:center; min-height:100vh; background:#f3f4f6; }
        .login-box { width:100%; max-width:380px; }
        .login-logo { text-align:center; margin-bottom:1.5rem; font-size:1.5rem; font-weight:800; color:var(--clr-primary); }
    </style>
</head>
<body>
    <div class="login-box">
        <div class="login-logo">
            <?= h(APP_NAME) ?> Admin
        </div>
        <div class="card">
            <h2 style="margin-bottom:1.25rem; font-size:1.1rem;">Sign In</h2>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= h($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" name="username" id="username" required autocomplete="username">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">Sign In</button>
            </form>
        </div>
        <p style="text-align:center; margin-top:1rem; font-size:.85rem; color:var(--clr-muted);">
            <a href="<?= APP_URL ?>">← Back to site</a>
        </p>
    </div>
</body>
</html>
