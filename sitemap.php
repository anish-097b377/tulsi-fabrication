<?php
/**
 * XML sitemap generated live from the database.
 * Served at /sitemap.xml via the root .htaccess rewrite.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';

header('Content-Type: application/xml; charset=UTF-8');

$urls = [
    ['loc' => url('index.php'),        'priority' => '1.0'],
    ['loc' => url('about.php'),        'priority' => '0.8'],
    ['loc' => url('products.php'),     'priority' => '0.9'],
    ['loc' => url('services.php'),     'priority' => '0.9'],
    ['loc' => url('projects.php'),     'priority' => '0.8'],
    ['loc' => url('contact.php'),      'priority' => '0.8'],
];

$products = db_all("SELECT slug, updated_at FROM products WHERE status = 'published' AND deleted_at IS NULL");
foreach ($products as $r) {
    $urls[] = ['loc' => url('product-detail.php?slug=' . urlencode($r['slug'])), 'lastmod' => $r['updated_at'], 'priority' => '0.7'];
}
$services = db_all("SELECT slug, updated_at FROM services WHERE status = 'published' AND deleted_at IS NULL");
foreach ($services as $r) {
    $urls[] = ['loc' => url('service-detail.php?slug=' . urlencode($r['slug'])), 'lastmod' => $r['updated_at'], 'priority' => '0.7'];
}
$projects = db_all("SELECT slug, updated_at FROM projects WHERE status = 'published' AND deleted_at IS NULL");
foreach ($projects as $r) {
    $urls[] = ['loc' => url('project-detail.php?slug=' . urlencode($r['slug'])), 'lastmod' => $r['updated_at'], 'priority' => '0.7'];
}
$pages = db_all("SELECT slug, updated_at FROM pages WHERE status = 'published'");
foreach ($pages as $r) {
    $urls[] = ['loc' => url($r['slug'] . '.php'), 'lastmod' => $r['updated_at'], 'priority' => '0.6'];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $u): ?>
  <url>
    <loc><?= htmlspecialchars($u['loc'], ENT_QUOTES) ?></loc>
    <?php if (!empty($u['lastmod'])): ?><lastmod><?= date('Y-m-d', strtotime((string)$u['lastmod'])) ?></lastmod><?php endif; ?>
    <priority><?= $u['priority'] ?></priority>
  </url>
<?php endforeach; ?>
</urlset>
