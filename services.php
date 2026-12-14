<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/lead-capture.php';

$pageTitle = 'Services';
$metaDesc = 'Structural fabrication, industrial sheds, custom gates and railings, on-site erection and repair works by ' . setting('site_name') . '.';
$canonical = url('services.php');
$services = db_all("SELECT * FROM services WHERE status = 'published' AND deleted_at IS NULL ORDER BY featured DESC, created_at ASC");
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <p class="eyebrow reveal">Services</p>
    <h1 class="page-title reveal">From drawing to installation</h1>
    <p class="page-sub reveal">Full-cycle fabrication services — one accountable team, start to finish.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="service-grid service-grid-lg">
      <?php foreach ($services as $i => $s): ?>
      <a class="service-item reveal" href="<?= e(url('service-detail.php?slug=' . urlencode($s['slug']))) ?>">
        <span class="service-num"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <div>
          <h3><?= e($s['title']) ?></h3>
          <p><?= e($s['short_description']) ?></p>
          <span class="text-link">Learn more <span aria-hidden="true">&rarr;</span></span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section cta-band">
  <div class="container cta-inner reveal">
    <h2>Not sure what you need?</h2>
    <p>Describe your requirement — we will suggest the right approach and give you a quote.</p>
    <a class="btn btn-primary btn-lg" href="<?= e(url('contact.php')) ?>">Talk to us</a>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
