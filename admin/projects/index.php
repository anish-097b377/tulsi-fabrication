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
        db()->prepare('UPDATE projects SET deleted_at = NOW() WHERE id = ?')->execute([$id]);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Project deleted (soft delete).'];
    }
    redirect('admin/projects/index.php');
}

$adminPage = 'projects';
$adminTitle = 'Projects';
$search = trim((string)($_GET['q'] ?? ''));
$where = 'p.deleted_at IS NULL' . ($search !== '' ? ' AND p.title LIKE ?' : '');
$params = $search !== '' ? ["%{$search}%"] : [];
$total = (int)db_val("SELECT COUNT(*) FROM projects p WHERE {$where}", $params);
$pager = paginate($total, 12);
$projects = db_all(
    "SELECT p.*, c.name AS category_name,
            (SELECT pi.image FROM project_images pi WHERE pi.project_id = p.id ORDER BY pi.is_main DESC, pi.sort_order ASC LIMIT 1) AS main_image
     FROM projects p LEFT JOIN categories c ON c.id = p.category_id
     WHERE {$where} ORDER BY p.created_at DESC
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}",
    $params
);
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <form class="toolbar-search" method="get">
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search projects…">
  </form>
  <a class="btn btn-primary" href="<?= e(url('admin/projects/edit.php')) ?>">+ Add project</a>
</div>

<div class="panel">
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Image</th><th>Title</th><th>Category</th><th>Featured</th><th>Status</th><th>Completed</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($projects as $p): ?>
        <tr>
          <td><img class="thumb" src="<?= e(image_url($p['main_image'])) ?>" alt=""></td>
          <td><a href="<?= e(url('admin/projects/edit.php?id=' . (int)$p['id'])) ?>"><?= e($p['title']) ?></a></td>
          <td><?= e($p['category_name'] ?? '—') ?></td>
          <td><?= $p['featured'] ? '★' : '—' ?></td>
          <td><span class="status-badge status-<?= $p['status'] === 'published' ? 'published' : 'draft' ?>"><?= e($p['status']) ?></span></td>
          <td><?= e(fmt_date($p['completion_date'])) ?></td>
          <td class="row-actions">
            <a href="<?= e(url('admin/projects/edit.php?id=' . (int)$p['id'])) ?>">Edit</a>
            <form method="post" data-confirm="Delete this project?">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
              <button class="link-danger" type="submit">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$projects): ?><tr><td colspan="7" class="table-empty">No projects found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_pagination_links($pager['page'], (int)ceil($total / $pager['per_page']), 'admin/projects/index.php', ['q' => $search ?: null]); ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
