<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/lead-capture.php';

$slug = (string)($_GET['slug'] ?? '');
$product = db_one(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.slug = ? AND p.status = 'published' AND p.deleted_at IS NULL",
    [$slug]
);
if (!$product) not_found();

$images = db_all('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_main DESC, sort_order ASC', [$product['id']]);
$mainImage = $images[0]['image'] ?? '';
$related = db_all(
    "SELECT p.*, (SELECT pi.image FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_main DESC, pi.sort_order ASC LIMIT 1) AS main_image
     FROM products p
     WHERE p.category_id = ? AND p.id != ? AND p.status = 'published' AND p.deleted_at IS NULL
     ORDER BY p.featured DESC LIMIT 3",
    [$product['category_id'], $product['id']]
);

$pageTitle = $product['meta_title'] ?: $product['name'];
$metaDesc = $product['meta_description'] ?: ($product['short_description'] ?: mb_substr(strip_tags((string)$product['description']), 0, 160));
$canonical = url('product-detail.php?slug=' . urlencode($product['slug']));
$ogImage = image_url($mainImage);

$leadSaved = false;
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = post_str('name', 150);
    $email = post_str('email', 190);
    $phone = post_str('phone', 30);
    $message = post_str('message', 5000);

    if ($name === '') $errors['name'] = 'Name is required.';
    if (!valid_email($email) && $email !== '') $errors['email'] = 'Enter a valid email address.';
    if (!valid_phone($phone)) $errors['phone'] = 'Enter a valid phone number.';
    if ($message === '') $errors['message'] = 'Tell us briefly what you need.';

    if (!$errors && looks_like_spam($message, post_str('website'))) {
        $errors['form'] = 'Your message could not be accepted. Please contact us directly.';
    }
    if (!$errors) {
        $leadId = capture_lead([
            'name' => $name, 'email' => $email, 'phone' => $phone,
            'message' => $message, 'source' => 'quote_request',
            'reference_type' => 'product', 'reference_id' => (int)$product['id'],
            'reference_title' => $product['name'],
        ]);
        notify_new_enquiry(['name' => $name, 'email' => $email, 'phone' => $phone, 'source' => 'quote_request', 'reference_title' => $product['name'], 'message' => $message]);
        $leadSaved = true;
    }
}

$specLines = array_filter(array_map('trim', explode("\n", (string)$product['specifications'])));
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
      <a href="<?= e(url('products.php')) ?>">Products</a>
      <?php if ($product['category_name']): ?><a href="<?= e(url('products.php?category=' . (int)$product['category_id'])) ?>"><?= e($product['category_name']) ?></a><?php endif; ?>
      <span aria-current="page"><?= e($product['name']) ?></span>
    </nav>
    <h1 class="page-title reveal"><?= e($product['name']) ?></h1>
    <?php if ($product['short_description']): ?><p class="page-sub reveal"><?= e($product['short_description']) ?></p><?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="container detail-grid">
    <div class="reveal">
      <div class="gallery">
        <div class="gallery-main"><img id="galleryMain" src="<?= e(image_url($mainImage)) ?>" alt="<?= e($product['name']) ?>"></div>
        <?php if (count($images) > 1): ?>
        <div class="gallery-thumbs" role="listbox" aria-label="Product images">
          <?php foreach ($images as $img): ?>
          <button type="button" class="gallery-thumb" data-src="<?= e(image_url($img['image'])) ?>">
            <img src="<?= e(image_url($img['image'])) ?>" alt="<?= e($product['name']) ?> — additional view" loading="lazy">
          </button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <div class="reveal">
      <?php if ($product['category_name']): ?><p class="card-tag"><?= e($product['category_name']) ?></p><?php endif; ?>
      <p class="detail-price"><?= e(price_label($product)) ?></p>
      <div class="prose"><?= $product['description'] ?></div>

      <?php if ($specLines): ?>
      <h3 class="sub-heading">Specifications</h3>
      <table class="spec-table">
        <?php foreach ($specLines as $line): [$k, $v] = array_pad(explode(':', $line, 2), 2, ''); ?>
        <tr><th><?= e(trim($k)) ?></th><td><?= e(trim($v)) ?></td></tr>
        <?php endforeach; ?>
      </table>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Quote / enquiry -->
<section class="section section-alt" id="enquire">
  <div class="container narrow">
    <p class="eyebrow reveal">Request a quote</p>
    <h2 class="section-title reveal">Enquire about <?= e($product['name']) ?></h2>
    <?php if ($leadSaved): ?>
      <div class="alert alert-success" role="status">Thank you — your enquiry has been received. Our team will contact you within one business day.</div>
    <?php else: ?>
      <?php if (isset($errors['form'])): ?><div class="alert alert-error"><?= e($errors['form']) ?></div><?php endif; ?>
      <form class="form-card reveal" method="post" action="#enquire" novalidate>
        <?= csrf_field() ?>
        <input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
        <div class="form-row">
          <div class="form-field">
            <label for="qname">Name *</label>
            <input id="qname" name="name" type="text" required value="<?= e(post_str('name')) ?>">
            <?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
          </div>
          <div class="form-field">
            <label for="qphone">Phone *</label>
            <input id="qphone" name="phone" type="tel" required value="<?= e(post_str('phone')) ?>">
            <?php if (isset($errors['phone'])): ?><p class="field-error"><?= e($errors['phone']) ?></p><?php endif; ?>
          </div>
        </div>
        <div class="form-field">
          <label for="qemail">Email</label>
          <input id="qemail" name="email" type="email" value="<?= e(post_str('email')) ?>">
          <?php if (isset($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
        </div>
        <div class="form-field">
          <label for="qmessage">Your requirement *</label>
          <textarea id="qmessage" name="message" rows="4" required><?= e(post_str('message')) ?></textarea>
          <?php if (isset($errors['message'])): ?><p class="field-error"><?= e($errors['message']) ?></p><?php endif; ?>
        </div>
        <button class="btn btn-primary" type="submit">Send enquiry</button>
        <p class="form-note">Your enquiry is saved instantly — even if email delivery is delayed, our team still sees it.</p>
      </form>
    <?php endif; ?>
  </div>
</section>

<?php if ($related): ?>
<section class="section">
  <div class="container">
    <h2 class="section-title reveal">Related products</h2>
    <div class="card-grid cols-3">
      <?php foreach ($related as $p): ?>
      <a class="card reveal" href="<?= e(url('product-detail.php?slug=' . urlencode($p['slug']))) ?>">
        <div class="card-media"><img src="<?= e(image_url($p['main_image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy"></div>
        <div class="card-body">
          <h3 class="card-title"><?= e($p['name']) ?></h3>
          <p class="card-text"><?= e(mb_substr((string)$p['short_description'], 0, 100)) ?></p>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
