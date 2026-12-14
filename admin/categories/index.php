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
        db()->prepare('UPDATE categories SET deleted_at = NOW() WHERE id = ?')->execute([$id]);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Category deleted.'];
    }
    redirect('admin/categories/index.php');
}

$adminPage = 'categories';
$adminTitle = 'Categories';
$typeFilter = in_array($_GET['type'] ?? '', ['product', 'project'], true) ? $_GET['type'] : '';
$where = 'deleted_at IS NULL' . ($typeFilter !== '' ? ' AND type = ?' : '');
$params = $typeFilter !== '' ? [$typeFilter] : [];
$categories = db_all(
    "SELECT c.*,
        (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.deleted_at IS NULL) AS product_count,
        (SELECT COUNT(*) FROM projects p WHERE p.category_id = c.id AND p.deleted_at IS NULL) AS project_count
     FROM categories c WHERE {$where} ORDER BY c.type ASC, c.name ASC",
    $params
);
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <form class="toolbar-search" method="get">
    <select name="type" onchange="this.form.submit()">
      <option value="">All types</option>
      <option value="product" <?= $typeFilter === 'product' ? 'selected' : '' ?>>Product categories</option>
      <option value="project" <?= $typeFilter === 'project' ? 'selected' : '' ?>>Project categories</option>
    </select>
  </form>
  <a class="btn btn-primary" href="<?= e(url('admin/categories/edit.php')) ?>">+ Add category</a>
</div>

<div class="panel">
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Name</th><th>Slug</th><th>Type</th><th>Items</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($categories as $c): ?>
        <tr>
          <td><a href="<?= e(url('admin/categories/edit.php?id=' . (int)$c['id'])) ?>"><?= e($c['name']) ?></a></td>
          <td><code><?= e($c['slug']) ?></code></td>
          <td><?= e($c['type']) ?></td>
          <td><?= (int)$c['product_count'] + (int)$c['project_count'] ?></td>
          <td><span class="status-badge status-<?= $c['status'] === 'published' ? 'published' : 'draft' ?>"><?= e($c['status']) ?></span></td>
          <td class="row-actions">
            <a href="<?= e(url('admin/categories/edit.php?id=' . (int)$c['id'])) ?>">Edit</a>
            <form method="post" data-confirm="Delete this category?">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
              <button class="link-danger" type="submit">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$categories): ?><tr><td colspan="6" class="table-empty">No categories.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
