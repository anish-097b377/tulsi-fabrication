<?php
/**
 * Product list: search, status filter, pagination, soft delete.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/lead-capture.php';
require_login();
enforce_password_change();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    // Soft delete keeps historical leads pointing at valid products
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        db()->prepare('UPDATE products SET deleted_at = NOW() WHERE id = ?')->execute([$id]);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Product deleted (soft delete).'];
    }
    redirect('admin/products/index.php');
}

$adminPage = 'products';
$adminTitle = 'Products';

$search = trim((string)($_GET['q'] ?? ''));
$statusFilter = in_array($_GET['status'] ?? '', ['published', 'draft'], true) ? $_GET['status'] : '';

$where = ['p.deleted_at IS NULL'];
$params = [];
if ($search !== '') {
    $where[] = 'p.name LIKE ?';
    $params[] = "%{$search}%";
}
if ($statusFilter !== '') {
    $where[] = 'p.status = ?';
    $params[] = $statusFilter;
}
$whereSql = implode(' AND ', $where);

$total = (int)db_val("SELECT COUNT(*) FROM products p WHERE {$whereSql}", $params);
$pager = paginate($total, 12);
$products = db_all(
    "SELECT p.*, c.name AS category_name,
            (SELECT pi.image FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_main DESC, pi.sort_order ASC LIMIT 1) AS main_image
     FROM products p LEFT JOIN categories c ON c.id = p.category_id
     WHERE {$whereSql} ORDER BY p.created_at DESC
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}",
    $params
);
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <form class="toolbar-search" method="get" action="<?= e(url('admin/products/index.php')) ?>">
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search products…">
    <select name="status" onchange="this.form.submit()">
      <option value="">All statuses</option>
      <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>>Published</option>
      <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Draft</option>
    </select>
  </form>
  <a class="btn btn-primary" href="<?= e(url('admin/products/edit.php')) ?>">+ Add product</a>
</div>

<div class="panel">
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Image</th><th>Name</th><th>Category</th><th>Featured</th><th>Status</th><th>Updated</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($products as $p): ?>
        <tr>
          <td><img class="thumb" src="<?= e(image_url($p['main_image'])) ?>" alt=""></td>
          <td><a href="<?= e(url('admin/products/edit.php?id=' . (int)$p['id'])) ?>"><?= e($p['name']) ?></a></td>
          <td><?= e($p['category_name'] ?? '—') ?></td>
          <td><?= $p['featured'] ? '★' : '—' ?></td>
          <td><span class="status-badge status-<?= $p['status'] === 'published' ? 'published' : 'draft' ?>"><?= e($p['status']) ?></span></td>
          <td><?= e(time_ago($p['updated_at'])) ?></td>
          <td class="row-actions">
            <a href="<?= e(url('admin/products/edit.php?id=' . (int)$p['id'])) ?>">Edit</a>
            <form method="post" action="<?= e(url('admin/products/index.php')) ?>" data-confirm="Delete this product?">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
              <button class="link-danger" type="submit">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$products): ?><tr><td colspan="7" class="table-empty">No products found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_pagination_links($pager['page'], (int)ceil($total / $pager['per_page']), 'admin/products/index.php', array_filter(['q' => $search, 'status' => $statusFilter])); ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
