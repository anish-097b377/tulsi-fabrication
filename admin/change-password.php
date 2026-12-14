<?php
/**
 * Forced password change after first login (must_change_password = 1).
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/lead-capture.php';
require_login();

$user = current_user();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $current = (string)($_POST['current_password'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');

    $row = db_one('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
    if (!password_verify($current, $row['password_hash'] ?? '')) {
        $errors['current_password'] = 'Current password is incorrect.';
    }
    if (strlen($new) < 10 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
        $errors['new_password'] = 'Password must be at least 10 characters with letters and numbers.';
    }
    if ($new !== $confirm) $errors['password_confirm'] = 'Passwords do not match.';

    if (!$errors) {
        db()->prepare('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        session_regenerate_id(true);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Password updated.'];
        redirect('admin/dashboard.php');
    }
}

$adminPage = 'account';
$adminTitle = 'Change Password';
require __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <div class="panel-body narrow-panel">
    <?php if (!empty($user['must_change_password'])): ?>
      <div class="alert alert-info">For security, please set a new password before using the admin panel.</div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('admin/change-password.php')) ?>" novalidate>
      <?= csrf_field() ?>
      <div class="form-field">
        <label for="current_password">Current password</label>
        <input id="current_password" name="current_password" type="password" required autocomplete="current-password">
        <?php if (isset($errors['current_password'])): ?><p class="field-error"><?= e($errors['current_password']) ?></p><?php endif; ?>
      </div>
      <div class="form-field">
        <label for="new_password">New password (min 10 chars, letters + numbers)</label>
        <input id="new_password" name="new_password" type="password" required autocomplete="new-password">
        <?php if (isset($errors['new_password'])): ?><p class="field-error"><?= e($errors['new_password']) ?></p><?php endif; ?>
      </div>
      <div class="form-field">
        <label for="password_confirm">Confirm new password</label>
        <input id="password_confirm" name="password_confirm" type="password" required autocomplete="new-password">
        <?php if (isset($errors['password_confirm'])): ?><p class="field-error"><?= e($errors['password_confirm']) ?></p><?php endif; ?>
      </div>
      <button class="btn btn-primary" type="submit">Update password</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
