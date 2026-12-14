<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/lead-capture.php';

$pageTitle = '';
$metaDesc = setting('seo_default_description');
$canonical = url('index.php');

$featuredProducts = db_all(
    "SELECT p.*, c.name AS category_name, (SELECT pi.image FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_main DESC, pi.sort_order ASC LIMIT 1) AS main_image
     FROM products p LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.status = 'published' AND p.deleted_at IS NULL
     ORDER BY p.featured DESC, p.created_at DESC LIMIT 6"
);
$featuredServices = db_all(
    "SELECT * FROM services WHERE status = 'published' AND deleted_at IS NULL
     ORDER BY featured DESC, created_at ASC LIMIT 4"
);
$featuredProjects = db_all(
    "SELECT p.*, c.name AS category_name, (SELECT pi.image FROM project_images pi WHERE pi.project_id = p.id ORDER BY pi.is_main DESC, pi.sort_order ASC LIMIT 1) AS main_image
     FROM projects p LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.status = 'published' AND p.deleted_at IS NULL
     ORDER BY p.featured DESC, p.completion_date DESC LIMIT 3"
);
require __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<section class="hero">
  <div class="container hero-inner">
    <p class="eyebrow reveal"><?= e(setting('site_tagline')) ?></p>
    <h1 class="hero-title reveal"><?= e(setting('hero_title')) ?></h1>
    <p class="hero-sub reveal"><?= e(setting('hero_subtitle')) ?></p>
    <div class="hero-actions reveal">
      <a class="btn btn-primary btn-lg" href="<?= e(url('contact.php')) ?>"><?= e(setting('hero_cta_text', 'Start a project')) ?></a>
      <a class="btn btn-ghost btn-lg" href="<?= e(url('projects.php')) ?>">View our work</a>
    </div>
    <div class="hero-stats reveal">
      <div class="stat"><strong><?= e(setting('stat_years')) ?></strong><span>Years of experience</span></div>
      <div class="stat"><strong><?= e(setting('stat_projects')) ?></strong><span>Projects delivered</span></div>
      <div class="stat"><strong><?= e(setting('stat_clients')) ?></strong><span>Happy clients</span></div>
    </div>
  </div>
</section>

<!-- Intro -->
<section class="section">
  <div class="container intro-grid">
    <div class="reveal">
      <p class="eyebrow">The company</p>
      <h2 class="section-title"><?= e(setting('home_intro_title')) ?></h2>
    </div>
    <div class="reveal">
      <p class="lead-text"><?= e(setting('home_intro_text')) ?></p>
      <a class="text-link" href="<?= e(url('about.php')) ?>">More about us <span aria-hidden="true">&rarr;</span></a>
    </div>
  </div>
</section>

<!-- Featured products -->
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <p class="eyebrow">Capabilities</p>
        <h2 class="section-title">Featured products</h2>
      </div>
      <a class="text-link" href="<?= e(url('products.php')) ?>">All products <span aria-hidden="true">&rarr;</span></a>
    </div>
    <?php if ($featuredProducts): ?>
    <div class="card-grid cols-3">
      <?php foreach ($featuredProducts as $p): ?>
      <a class="card reveal" href="<?= e(url('product-detail.php?slug=' . urlencode($p['slug']))) ?>">
        <div class="card-media">
          <img src="<?= e(image_url($p['main_image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
        </div>
        <div class="card-body">
          <?php if ($p['category_name']): ?><p class="card-tag"><?= e($p['category_name']) ?></p><?php endif; ?>
          <h3 class="card-title"><?= e($p['name']) ?></h3>
          <p class="card-text"><?= e(mb_substr((string)$p['short_description'], 0, 110)) ?></p>
          <span class="text-link">View details <span aria-hidden="true">&rarr;</span></span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- Services -->
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <p class="eyebrow">What we do</p>
        <h2 class="section-title">Services</h2>
      </div>
      <a class="text-link" href="<?= e(url('services.php')) ?>">All services <span aria-hidden="true">&rarr;</span></a>
    </div>
    <div class="service-grid">
      <?php foreach ($featuredServices as $i => $s): ?>
      <a class="service-item reveal" href="<?= e(url('service-detail.php?slug=' . urlencode($s['slug']))) ?>">
        <span class="service-num"><?= str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <div>
          <h3><?= e($s['title']) ?></h3>
          <p><?= e(mb_substr((string)$s['short_description'], 0, 120)) ?></p>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Featured projects -->
<?php if ($featuredProjects): ?>
<section class="section section-dark">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <p class="eyebrow eyebrow-light">Selected work</p>
        <h2 class="section-title">Featured projects</h2>
      </div>
      <a class="text-link text-link-light" href="<?= e(url('projects.php')) ?>">All projects <span aria-hidden="true">&rarr;</span></a>
    </div>
    <div class="project-grid">
      <?php foreach ($featuredProjects as $p): ?>
      <a class="project-card reveal" href="<?= e(url('project-detail.php?slug=' . urlencode($p['slug']))) ?>">
        <div class="project-media">
          <img src="<?= e(image_url($p['main_image'])) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
        </div>
        <div class="project-meta">
          <?php if ($p['category_name']): ?><span class="card-tag card-tag-light"><?= e($p['category_name']) ?></span><?php endif; ?>
          <h3><?= e($p['title']) ?></h3>
          <?php if ($p['location']): ?><p><?= e($p['location']) ?></p><?php endif; ?>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Why choose us -->
<section class="section">
  <div class="container why-grid">
    <div class="reveal">
      <p class="eyebrow">Our promise</p>
      <h2 class="section-title"><?= e(setting('why_choose_us_title')) ?></h2>
    </div>
    <div class="why-content reveal">
      <?= setting('why_choose_us_content') ?>
    </div>
  </div>
</section>

<!-- Testimonials -->
<?php if (trim((string)setting('home_testimonials')) !== ''): ?>
<section class="section section-alt">
  <div class="container">
    <p class="eyebrow reveal">Client words</p>
    <h2 class="section-title reveal">Testimonials</h2>
    <div class="testimonial-list reveal">
      <?= setting('home_testimonials') ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- CTA -->
<section class="section cta-band">
  <div class="container cta-inner reveal">
    <h2><?= e(setting('cta_title')) ?></h2>
    <p><?= e(setting('cta_text')) ?></p>
    <a class="btn btn-primary btn-lg" href="<?= e(url('contact.php')) ?>">Get in touch</a>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
