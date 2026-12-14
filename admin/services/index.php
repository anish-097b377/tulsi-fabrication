<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/lead-capture.php';
require_login();
enforce_password_change();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        db()->prepare('UPDATE services SET deleted_at = NOW() WHERE id = ?')->execute([$id]);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Service deleted.'];
    }
    redirect('admin/services/index.php');
}

$adminPage = 'services';
$adminTitle = 'Services';
$search = trim((string)($_GET['q'] ?? ''));
$where = 'deleted_at IS NULL' . ($search !== '' ? ' AND title LIKE ?' : '');
$params = $search !== '' ? ["%{$search}%"] : [];
$services = db_all("SELECT * FROM services WHERE {$where} ORDER BY created_at DESC", $params);
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <form class="toolbar-search" method="get">
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search services…">
  </form>
  <a class="btn btn-primary" href="<?= e(url('admin/services/edit.php')) ?>">+ Add service</a>
</div>

<div class="panel">
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Title</th><th>Slug</th><th>Featured</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($services as $s): ?>
        <tr>
          <td><a href="<?= e(url('admin/services/edit.php?id=' . (int)$s['id'])) ?>"><?= e($s['title']) ?></a></td>
          <td><code><?= e($s['slug']) ?></code></td>
          <td><?= $s['featured'] ? '★' : '—' ?></td>
          <td><span class="status-badge status-<?= $s['status'] === 'published' ? 'published' : 'draft' ?>"><?= e($s['status']) ?></span></td>
          <td class="row-actions">
            <a href="<?= e(url('admin/services/edit.php?id=' . (int)$s['id'])) ?>">Edit</a>
            <form method="post" data-confirm="Delete this service?">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
              <button class="link-danger" type="submit">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$services): ?><tr><td colspan="5" class="table-empty">No services found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
