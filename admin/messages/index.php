<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/lead-capture.php';
require_login();
enforce_password_change();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete' && $id > 0) {
        db()->prepare('UPDATE contact_messages SET deleted_at = NOW() WHERE id = ?')->execute([$id]);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Message deleted.'];
    }
    redirect('admin/messages/index.php');
}

$adminPage = 'messages';
$adminTitle = 'Contact Messages';

$filter = $_GET['filter'] ?? '';
$search = trim((string)($_GET['q'] ?? ''));
$where = ['deleted_at IS NULL'];
$params = [];
if ($filter === 'unread') $where[] = 'is_read = 0';
if ($filter === 'read') $where[] = 'is_read = 1';
if ($search !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR message LIKE ?)';
    array_push($params, "%{$search}%", "%{$search}%", "%{$search}%");
}
$whereSql = implode(' AND ', $where);

$total = (int)db_val("SELECT COUNT(*) FROM contact_messages WHERE {$whereSql}", $params);
$pager = paginate($total, 15);
$messages = db_all("SELECT * FROM contact_messages WHERE {$whereSql} ORDER BY created_at DESC LIMIT {$pager['per_page']} OFFSET {$pager['offset']}", $params);
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <form class="toolbar-search" method="get">
    <select name="filter" onchange="this.form.submit()">
      <option value="">All messages</option>
      <option value="unread" <?= $filter === 'unread' ? 'selected' : '' ?>>Unread</option>
      <option value="read" <?= $filter === 'read' ? 'selected' : '' ?>>Read</option>
    </select>
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search messages…">
  </form>
</div>

<div class="panel">
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>From</th><th>Email</th><th>Message</th><th>Status</th><th>Received</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($messages as $m): ?>
        <tr class="<?= $m['is_read'] ? '' : 'row-unread' ?>">
          <td><a href="<?= e(url('admin/messages/view.php?id=' . (int)$m['id'])) ?>"><?= e($m['name']) ?></a></td>
          <td class="cell-muted"><?= e($m['email']) ?></td>
          <td><?= e(mb_substr((string)$m['message'], 0, 70)) ?>…</td>
          <td><?= $m['is_read'] ? '<span class="status-badge status-contacted">Read</span>' : '<span class="status-badge status-new">Unread</span>' ?></td>
          <td><?= e(time_ago($m['created_at'])) ?></td>
          <td class="row-actions">
            <a href="<?= e(url('admin/messages/view.php?id=' . (int)$m['id'])) ?>">Open</a>
            <form method="post" data-confirm="Delete this message?">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
              <button class="link-danger" type="submit">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$messages): ?><tr><td colspan="6" class="table-empty">No messages found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_pagination_links($pager['page'], (int)ceil($total / $pager['per_page']), 'admin/messages/index.php', array_filter(['filter' => $filter, 'q' => $search])); ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
