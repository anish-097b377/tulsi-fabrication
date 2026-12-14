<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/lead-capture.php';
require_login();
enforce_password_change();

$id = (int)($_GET['id'] ?? 0);
$message = db_one('SELECT * FROM contact_messages WHERE id = ? AND deleted_at IS NULL', [$id]);
if (!$message) not_found();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'toggle_read') {
        db()->prepare('UPDATE contact_messages SET is_read = 1 - is_read WHERE id = ?')->execute([$id]);
    } elseif ($action === 'delete') {
        db()->prepare('UPDATE contact_messages SET deleted_at = NOW() WHERE id = ?')->execute([$id]);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Message deleted.'];
        redirect('admin/messages/index.php');
    }
    redirect('admin/messages/view.php?id=' . $id);
}

// Opening a message marks it read
if (!$message['is_read']) {
    db()->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([$id]);
    $message['is_read'] = 1;
}

$adminPage = 'messages';
$adminTitle = 'Message #' . $message['id'];
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/messages/index.php')) ?>">&larr; All messages</a>
</div>

<div class="panel">
  <div class="panel-head"><h2>Message from <?= e($message['name']) ?></h2>
    <span class="cell-muted"><?= e(fmt_datetime($message['created_at'])) ?></span>
  </div>
  <div class="panel-body">
    <dl class="detail-list">
      <div><dt>Name</dt><dd><?= e($message['name']) ?></dd></div>
      <div><dt>Email</dt><dd><a href="mailto:<?= e($message['email']) ?>"><?= e($message['email']) ?></a></dd></div>
      <div><dt>Phone</dt><dd><?= $message['phone'] ? '<a href="tel:' . e(preg_replace('/[\s()-]/', '', $message['phone'])) . '">' . e($message['phone']) . '</a>' : '—' ?></dd></div>
      <div><dt>Company</dt><dd><?= e($message['company'] ?: '—') ?></dd></div>
      <div><dt>IP</dt><dd class="cell-muted"><?= e($message['ip_address'] ?: '—') ?></dd></div>
    </dl>
    <h3 class="sub-heading">Message</h3>
    <p class="lead-message"><?= nl2br(e($message['message'])) ?></p>
    <div class="form-actions">
      <a class="btn btn-primary" href="mailto:<?= e($message['email']) ?>?subject=Re: your enquiry to <?= e(setting('site_name')) ?>">Reply by email</a>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="toggle_read">
        <button class="btn btn-ghost" type="submit">Mark as <?= $message['is_read'] ? 'unread' : 'read' ?></button>
      </form>
      <form method="post" data-confirm="Delete this message?">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <button class="btn btn-ghost link-danger" type="submit">Delete</button>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
