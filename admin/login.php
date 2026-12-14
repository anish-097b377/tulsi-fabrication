<?php
/**
 * Admin login. Rate-limited via account lockout (see auth.php).
 * If no admin exists yet, sends the owner to the first-run setup screen.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';

if (is_logged_in()) {
    redirect('admin/dashboard.php');
}

$userCount = (int)db_val('SELECT COUNT(*) FROM users');
if ($userCount === 0) {
    redirect('admin/setup.php');
}

$error = null;
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = post_str('email', 190);
    $password = (string)($_POST['password'] ?? '');
    [$ok, $error] = attempt_login($email, $password);
    if ($ok) {
        $intended = $_SESSION['intended'] ?? 'admin/dashboard.php';
        unset($_SESSION['intended']);
        redirect(str_contains($intended, 'admin/') ? $intended : 'admin/dashboard.php');
    }
}
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Admin Login — <?= e(setting('site_name')) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
</head>
<body class="auth-body">
<div class="auth-card">
  <p class="auth-brand"><?= e(setting('site_name')) ?></p>
  <h1>Admin login</h1>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="<?= e(url('admin/login.php')) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="form-field">
      <label for="email">Email</label>
      <input id="email" name="email" type="email" required value="<?= e($email) ?>" autocomplete="username" autofocus>
    </div>
    <div class="form-field">
      <label for="password">Password</label>
      <input id="password" name="password" type="password" required autocomplete="current-password">
    </div>
    <button class="btn btn-primary btn-block" type="submit">Log in</button>
  </form>
  <p class="auth-note">Accounts lock for <?= (int)LOGIN_LOCK_MINUTES ?> minutes after <?= (int)LOGIN_MAX_ATTEMPTS ?> failed attempts.</p>
</div>
</body>
</html>
