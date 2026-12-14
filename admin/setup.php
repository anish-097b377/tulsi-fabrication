<?php
/**
 * First-run setup: creates the initial administrator. Only works while the
 * users table is empty, so it disappears as an attack surface after setup.
 * The new admin must change the password at first login.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';

if ((int)db_val('SELECT COUNT(*) FROM users') > 0) {
    redirect('admin/login.php');
}

$errors = [];
$name = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = post_str('name', 120);
    $email = strtolower(post_str('email', 190));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');

    if ($name === '') $errors['name'] = 'Your name is required.';
    if (!valid_email($email)) $errors['email'] = 'Enter a valid email address.';
    if (strlen($password) < 10) $errors['password'] = 'Password must be at least 10 characters.';
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors['password'] = 'Password must contain letters and numbers.';
    }
    if ($password !== $confirm) $errors['password_confirm'] = 'Passwords do not match.';

    if (!$errors) {
        db()->prepare('INSERT INTO users (name, email, password_hash, role, must_change_password) VALUES (?, ?, ?, ?, 1)')
            ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'admin']);
        $_SESSION['setup_done'] = true;
        redirect('admin/login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Initial Admin Setup — <?= e(setting('site_name')) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
</head>
<body class="auth-body">
<div class="auth-card">
  <p class="auth-brand"><?= e(setting('site_name')) ?></p>
  <h1>Create the first admin</h1>
  <p class="auth-sub">This screen only appears until the first administrator exists.</p>
  <form method="post" action="<?= e(url('admin/setup.php')) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="form-field">
      <label for="name">Your name</label>
      <input id="name" name="name" type="text" required value="<?= e($name) ?>">
      <?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
    </div>
    <div class="form-field">
      <label for="email">Admin email</label>
      <input id="email" name="email" type="email" required value="<?= e($email) ?>">
      <?php if (isset($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
    </div>
    <div class="form-field">
      <label for="password">Password (min 10 chars, letters + numbers)</label>
      <input id="password" name="password" type="password" required autocomplete="new-password">
      <?php if (isset($errors['password'])): ?><p class="field-error"><?= e($errors['password']) ?></p><?php endif; ?>
    </div>
    <div class="form-field">
      <label for="password_confirm">Confirm password</label>
      <input id="password_confirm" name="password_confirm" type="password" required autocomplete="new-password">
      <?php if (isset($errors['password_confirm'])): ?><p class="field-error"><?= e($errors['password_confirm']) ?></p><?php endif; ?>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Create admin account</button>
  </form>
</div>
</body>
</html>
