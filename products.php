<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/lead-capture.php';

$pageTitle = 'Products';
$metaDesc = 'Browse precision-fabricated products from ' . setting('site_name') . ': structural steel, industrial sheds, gates, railings and more.';
$canonical = url('products.php');

$categories = db_all(
    "SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.status = 'published' AND p.deleted_at IS NULL) AS product_count
     FROM categories c
     WHERE c.type = 'product' AND c.status = 'published' AND c.deleted_at IS NULL
     ORDER BY c.name ASC"
);

$categoryId = (int)($_GET['category'] ?? 0);
$search = trim((string)($_GET['q'] ?? ''));

$where = ["p.status = 'published'", 'p.deleted_at IS NULL'];
$params = [];
if ($categoryId > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $categoryId;
}
if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.short_description LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
$whereSql = implode(' AND ', $where);

$total = (int)db_val("SELECT COUNT(*) FROM products p WHERE {$whereSql}", $params);
$pager = paginate($total, 9);
$products = db_all(
    "SELECT p.*, c.name AS category_name,
            (SELECT pi.image FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_main DESC, pi.sort_order ASC LIMIT 1) AS main_image
     FROM products p LEFT JOIN categories c ON c.id = p.category_id
     WHERE {$whereSql}
     ORDER BY p.featured DESC, p.created_at DESC
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}",
    $params
);
$pagerQuery = ['category' => $categoryId ?: null, 'q' => $search ?: null];
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <p class="eyebrow reveal">Products</p>
    <h1 class="page-title reveal">Fabricated to specification</h1>
    <p class="page-sub reveal">Every product is engineered, cut and welded in-house to IS standards.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="filter-bar reveal">
      <div class="filter-pills">
        <a class="pill <?= $categoryId === 0 ? 'active' : '' ?>" href="<?= e(url('products.php' . ($search !== '' ? '?q=' . urlencode($search) : ''))) ?>">All</a>
        <?php foreach ($categories as $c): ?>
        <a class="pill <?= $categoryId === (int)$c['id'] ? 'active' : '' ?>"
           href="<?= e(url('products.php?category=' . (int)$c['id'] . ($search !== '' ? '&q=' . urlencode($search) : ''))) ?>">
          <?= e($c['name']) ?>
        </a>
        <?php endforeach; ?>
      </div>
      <form class="search-form" method="get" action="<?= e(url('products.php')) ?>">
        <?php if ($categoryId > 0): ?><input type="hidden" name="category" value="<?= $categoryId ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search products…" aria-label="Search products">
        <button class="btn btn-primary btn-sm" type="submit">Search</button>
      </form>
    </div>

    <?php if (!$products): ?>
      <div class="empty-state"><h2>No products found</h2><p>Try a different category or search term.</p></div>
    <?php else: ?>
    <div class="card-grid cols-3">
      <?php foreach ($products as $p): ?>
      <a class="card reveal" href="<?= e(url('product-detail.php?slug=' . urlencode($p['slug']))) ?>">
        <div class="card-media"><img src="<?= e(image_url($p['main_image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy"></div>
        <div class="card-body">
          <?php if ($p['category_name']): ?><p class="card-tag"><?= e($p['category_name']) ?></p><?php endif; ?>
          <h3 class="card-title"><?= e($p['name']) ?></h3>
          <p class="card-text"><?= e(mb_substr((string)$p['short_description'], 0, 110)) ?></p>
          <div class="card-foot">
            <span class="price"><?= e(price_label($p)) ?></span>
            <span class="text-link">Details <span aria-hidden="true">&rarr;</span></span>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php
    $pagerQuery = array_filter($pagerQuery, fn($v) => $v !== null && $v !== '');
    render_pagination_links($pager['page'], (int)ceil($total / $pager['per_page']), 'products.php', $pagerQuery);
    ?>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
