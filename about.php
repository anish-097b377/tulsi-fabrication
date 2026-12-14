<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/lead-capture.php';

$page = db_one("SELECT * FROM pages WHERE slug = 'about' AND status = 'published'");
if (!$page) not_found();

$pageTitle = $page['meta_title'] ?: $page['title'];
$metaDesc = $page['meta_description'] ?: mb_substr(strip_tags((string)$page['content']), 0, 160);
$canonical = url('about.php');
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <p class="eyebrow reveal">About us</p>
    <h1 class="page-title reveal"><?= e($page['title']) ?></h1>
  </div>
</section>

<section class="section">
  <div class="container narrow prose reveal">
    <?= $page['content'] ?>
  </div>
</section>

<section class="section section-alt">
  <div class="container mission-grid">
    <div class="mission-card reveal">
      <p class="eyebrow">Mission</p>
      <p>Deliver fabrication work that our clients never have to think about twice — precise, on time and built to outlive its warranty.</p>
    </div>
    <div class="mission-card reveal">
      <p class="eyebrow">Vision</p>
      <p>To be the most trusted fabrication partner in the region, known for engineering discipline and honest dealing.</p>
    </div>
  </div>
</section>

<section class="section cta-band">
  <div class="container cta-inner reveal">
    <h2>Let's build something solid</h2>
    <p>Tell us about your project and get a clear, competitive quote within one business day.</p>
    <a class="btn btn-primary btn-lg" href="<?= e(url('contact.php')) ?>">Contact us</a>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
