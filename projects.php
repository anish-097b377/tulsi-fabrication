<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/lead-capture.php';

$pageTitle = 'Projects';
$metaDesc = 'Selected fabrication projects by ' . setting('site_name') . ': warehouses, mezzanines, facades, gates and custom steelwork.';
$canonical = url('projects.php');

$categories = db_all(
    "SELECT c.*, (SELECT COUNT(*) FROM projects p WHERE p.category_id = c.id AND p.status = 'published' AND p.deleted_at IS NULL) AS project_count
     FROM categories c
     WHERE c.type = 'project' AND c.status = 'published' AND c.deleted_at IS NULL
     ORDER BY c.name ASC"
);
$categoryId = (int)($_GET['category'] ?? 0);

$where = ["p.status = 'published'", 'p.deleted_at IS NULL'];
$params = [];
if ($categoryId > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $categoryId;
}
$whereSql = implode(' AND ', $where);

$total = (int)db_val("SELECT COUNT(*) FROM projects p WHERE {$whereSql}", $params);
$pager = paginate($total, 9);
$projects = db_all(
    "SELECT p.*, c.name AS category_name,
            (SELECT pi.image FROM project_images pi WHERE pi.project_id = p.id ORDER BY pi.is_main DESC, pi.sort_order ASC LIMIT 1) AS main_image
     FROM projects p LEFT JOIN categories c ON c.id = p.category_id
     WHERE {$whereSql}
     ORDER BY p.featured DESC, p.completion_date DESC
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}",
    $params
);
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <p class="eyebrow reveal">Projects</p>
    <h1 class="page-title reveal">Work that speaks for itself</h1>
    <p class="page-sub reveal">A selection of industrial, commercial and residential projects we have delivered.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="filter-pills reveal">
      <a class="pill <?= $categoryId === 0 ? 'active' : '' ?>" href="<?= e(url('projects.php')) ?>">All</a>
      <?php foreach ($categories as $c): ?>
      <a class="pill <?= $categoryId === (int)$c['id'] ? 'active' : '' ?>" href="<?= e(url('projects.php?category=' . (int)$c['id'])) ?>"><?= e($c['name']) ?></a>
      <?php endforeach; ?>
    </div>

    <?php if (!$projects): ?>
      <div class="empty-state"><h2>No projects yet</h2><p>Check back soon — we add new work regularly.</p></div>
    <?php else: ?>
    <div class="project-grid">
      <?php foreach ($projects as $p): ?>
      <a class="project-card reveal" href="<?= e(url('project-detail.php?slug=' . urlencode($p['slug']))) ?>">
        <div class="project-media"><img src="<?= e(image_url($p['main_image'])) ?>" alt="<?= e($p['title']) ?>" loading="lazy"></div>
        <div class="project-meta">
          <?php if ($p['category_name']): ?><span class="card-tag card-tag-light"><?= e($p['category_name']) ?></span><?php endif; ?>
          <h3><?= e($p['title']) ?></h3>
          <p><?= e(trim(($p['location'] ?: '') . ($p['location'] && $p['completion_date'] ? ' · ' : '') . fmt_date($p['completion_date']))) ?></p>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php render_pagination_links($pager['page'], (int)ceil($total / $pager['per_page']), 'projects.php', $categoryId > 0 ? ['category' => $categoryId] : []); ?>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
