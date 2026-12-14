<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/lead-capture.php';
require_login();
enforce_password_change();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    db()->prepare('DELETE FROM pages WHERE id = ?')->execute([$id]);
    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Page deleted.'];
    redirect('admin/pages/index.php');
}

$adminPage = 'pages';
$adminTitle = 'Pages';
$pages = db_all('SELECT * FROM pages ORDER BY slug ASC');
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <p class="toolbar-note">Static content pages such as About Us. Homepage sections are edited under Settings → Content.</p>
  <a class="btn btn-primary" href="<?= e(url('admin/pages/edit.php')) ?>">+ Add page</a>
</div>

<div class="panel">
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Title</th><th>Slug</th><th>Status</th><th>Updated</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($pages as $p): ?>
        <tr>
          <td><a href="<?= e(url('admin/pages/edit.php?id=' . (int)$p['id'])) ?>"><?= e($p['title']) ?></a></td>
          <td><code><?= e($p['slug']) ?></code></td>
          <td><span class="status-badge status-<?= $p['status'] === 'published' ? 'published' : 'draft' ?>"><?= e($p['status']) ?></span></td>
          <td><?= e(time_ago($p['updated_at'])) ?></td>
          <td class="row-actions">
            <a href="<?= e(url('admin/pages/edit.php?id=' . (int)$p['id'])) ?>">Edit</a>
            <?php if ($p['slug'] !== 'about'): ?>
            <form method="post" data-confirm="Delete this page?">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
              <button class="link-danger" type="submit">Delete</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$pages): ?><tr><td colspan="5" class="table-empty">No pages.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
