<?php
/**
 * Public site header. Pages set $pageTitle, $metaDesc, $canonical and
 * optionally $ogImage before including this file.
 */
declare(strict_types=1);
require_once __DIR__ . '/init.php';
require_once __DIR__ . '/lead-capture.php';

$pageTitle = $pageTitle ?? '';
$metaDesc  = $metaDesc ?? '';
$canonical = $canonical ?? url($_SERVER['PHP_SELF'] ?? 'index.php');
$ogImage   = $ogImage ?? '';

$siteName = setting('site_name');
$fullTitle = $pageTitle !== '' ? $pageTitle . ' | ' . $siteName : setting('seo_default_title', $siteName);
$metaDesc = $metaDesc !== '' ? $metaDesc : setting('seo_default_description');
$navCategories = db_all(
    "SELECT name, slug FROM categories
     WHERE type = 'product' AND status = 'published' AND deleted_at IS NULL
     ORDER BY name ASC LIMIT 6"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e(mb_substr($metaDesc, 0, 300)) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:title" content="<?= e($fullTitle) ?>">
<meta property="og:description" content="<?= e(mb_substr($metaDesc, 0, 300)) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<?php if ($ogImage !== ''): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
<?php $fav = setting('favicon'); if ($fav !== '' && is_file(UPLOAD_DIR . '/' . $fav)): ?>
<link rel="icon" href="<?= e(url('uploads/' . $fav)) ?>">
<?php else: ?>
<link rel="icon" href="<?= e(url('assets/images/favicon.svg')) ?>">
<?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>

<header class="site-header" id="siteHeader">
  <div class="container nav-wrap">
    <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="<?= e($siteName) ?> home">
      <?= site_logo_html() ?>
    </a>
    <nav class="site-nav" id="siteNav" aria-label="Main navigation">
      <a href="<?= e(url('about.php')) ?>">About</a>
      <a href="<?= e(url('products.php')) ?>">Products</a>
      <a href="<?= e(url('services.php')) ?>">Services</a>
      <a href="<?= e(url('projects.php')) ?>">Projects</a>
      <a href="<?= e(url('contact.php')) ?>">Contact</a>
      <a class="btn btn-primary btn-sm nav-cta" href="<?= e(url('contact.php')) ?>">Get a quote</a>
    </nav>
    <button class="nav-toggle" id="navToggle" aria-label="Toggle menu" aria-expanded="false" aria-controls="siteNav">
      <span></span><span></span>
    </button>
  </div>
</header>

<main id="main">
