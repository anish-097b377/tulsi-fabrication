<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/lead-capture.php';
header('HTTP/1.1 404 Not Found');
require __DIR__ . '/includes/header.php';
?>

<section class="section notfound">
  <div class="container">
    <p class="notfound-code">404</p>
    <h1 class="page-title">This page took a wrong turn</h1>
    <p class="page-sub">The page you are looking for does not exist or has moved.</p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="<?= e(url('index.php')) ?>">Back to home</a>
      <a class="btn btn-ghost" href="<?= e(url('contact.php')) ?>">Contact us</a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
