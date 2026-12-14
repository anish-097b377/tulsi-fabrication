<?php
/**
 * Admin layout: sidebar + topbar. Guarded pages require auth before including.
 * Expects optional $adminPage (slug for active nav) and $adminTitle.
 */
declare(strict_types=1);
$adminPage = $adminPage ?? '';
$adminTitle = $adminTitle ?? 'Dashboard';

$newLeads = (int)db_val("SELECT COUNT(*) FROM leads WHERE status = 'new' AND deleted_at IS NULL");
$unreadMessages = (int)db_val("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0 AND deleted_at IS NULL");
$siteName = setting('site_name');
$currentUser = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?= e($adminTitle) ?> — Admin | <?= e($siteName) ?></title>
<link rel="icon" href="<?= e(url('assets/images/favicon.svg')) ?>">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
</head>
<body class="admin">
<div class="admin-shell">
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <a href="<?= e(url('admin/dashboard.php')) ?>"><?= e($siteName) ?> <span>Admin</span></a>
    </div>
    <nav class="sidebar-nav" aria-label="Admin navigation">
      <a href="<?= e(url('admin/dashboard.php')) ?>" class="<?= $adminPage === 'dashboard' ? 'active' : '' ?>">
        <svg viewBox="0 0 16 16" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M8 1 1 8h2v6h4v-4h2v4h4V8h2L8 1z"/></svg>Dashboard</a>
      <a href="<?= e(url('admin/leads/index.php')) ?>" class="<?= $adminPage === 'leads' ? 'active' : '' ?>">
        <svg viewBox="0 0 16 16" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M8 1a7 7 0 1 0 7 7h-7V1z"/><path d="M9 0v6h6A7 7 0 0 0 9 0z"/></svg>Leads<?php if ($newLeads): ?><span class="badge"><?= $newLeads ?></span><?php endif; ?></a>
      <a href="<?= e(url('admin/messages/index.php')) ?>" class="<?= $adminPage === 'messages' ? 'active' : '' ?>">
        <svg viewBox="0 0 16 16" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M0 2h16v9H6l-4 4v-4H0V2z"/></svg>Messages<?php if ($unreadMessages): ?><span class="badge"><?= $unreadMessages ?></span><?php endif; ?></a>
      <p class="sidebar-label">Catalogue</p>
      <a href="<?= e(url('admin/products/index.php')) ?>" class="<?= $adminPage === 'products' ? 'active' : '' ?>">Products</a>
      <a href="<?= e(url('admin/categories/index.php')) ?>" class="<?= $adminPage === 'categories' ? 'active' : '' ?>">Categories</a>
      <a href="<?= e(url('admin/services/index.php')) ?>" class="<?= $adminPage === 'services' ? 'active' : '' ?>">Services</a>
      <a href="<?= e(url('admin/projects/index.php')) ?>" class="<?= $adminPage === 'projects' ? 'active' : '' ?>">Projects</a>
      <p class="sidebar-label">Site</p>
      <a href="<?= e(url('admin/pages/index.php')) ?>" class="<?= $adminPage === 'pages' ? 'active' : '' ?>">Pages</a>
      <a href="<?= e(url('admin/settings/index.php')) ?>" class="<?= $adminPage === 'settings' ? 'active' : '' ?>">Settings</a>
    </nav>
    <div class="sidebar-foot">
      <a href="<?= e(url('admin/change-password.php')) ?>">Change password</a>
      <a href="<?= e(url('admin/logout.php')) ?>">Log out</a>
    </div>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar"><span></span><span></span><span></span></button>
      <h1 class="admin-title"><?= e($adminTitle) ?></h1>
      <div class="topbar-right">
        <a class="topbar-link" href="<?= e(url('index.php')) ?>" target="_blank">View site &nearr;</a>
        <span class="topbar-user"><?= e($currentUser['name'] ?? '') ?></span>
      </div>
    </header>
    <div class="admin-content">
