<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/lead-capture.php';

$slug = (string)($_GET['slug'] ?? '');
$service = db_one("SELECT * FROM services WHERE slug = ? AND status = 'published' AND deleted_at IS NULL", [$slug]);
if (!$service) not_found();

$pageTitle = $service['meta_title'] ?: $service['title'];
$metaDesc = $service['meta_description'] ?: ($service['short_description'] ?: mb_substr(strip_tags((string)$service['description']), 0, 160));
$canonical = url('service-detail.php?slug=' . urlencode($service['slug']));
$ogImage = image_url((string)$service['image']);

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
            'message' => $message, 'source' => 'service_enquiry',
            'reference_type' => 'service', 'reference_id' => (int)$service['id'],
            'reference_title' => $service['title'],
        ]);
        notify_new_enquiry(['name' => $name, 'email' => $email, 'phone' => $phone, 'source' => 'service_enquiry', 'reference_title' => $service['title'], 'message' => $message]);
        $leadSaved = true;
    }
}
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
      <a href="<?= e(url('services.php')) ?>">Services</a>
      <span aria-current="page"><?= e($service['title']) ?></span>
    </nav>
    <h1 class="page-title reveal"><?= e($service['title']) ?></h1>
    <?php if ($service['short_description']): ?><p class="page-sub reveal"><?= e($service['short_description']) ?></p><?php endif; ?>
  </div>
</section>

<?php if ($service['image'] !== ''): ?>
<section class="section section-tight">
  <div class="container">
    <div class="page-banner reveal"><img src="<?= e(image_url($service['image'])) ?>" alt="<?= e($service['title']) ?>" loading="lazy"></div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container narrow prose reveal">
    <?= $service['description'] ?>
  </div>
</section>

<section class="section section-alt" id="enquire">
  <div class="container narrow">
    <p class="eyebrow reveal">Enquire</p>
    <h2 class="section-title reveal">Ask about <?= e($service['title']) ?></h2>
    <?php if ($leadSaved): ?>
      <div class="alert alert-success" role="status">Thank you — your enquiry has been received. Our team will contact you within one business day.</div>
    <?php else: ?>
      <?php if (isset($errors['form'])): ?><div class="alert alert-error"><?= e($errors['form']) ?></div><?php endif; ?>
      <form class="form-card reveal" method="post" action="#enquire" novalidate>
        <?= csrf_field() ?>
        <input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
        <div class="form-row">
          <div class="form-field">
            <label for="sname">Name *</label>
            <input id="sname" name="name" type="text" required value="<?= e(post_str('name')) ?>">
            <?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
          </div>
          <div class="form-field">
            <label for="sphone">Phone *</label>
            <input id="sphone" name="phone" type="tel" required value="<?= e(post_str('phone')) ?>">
            <?php if (isset($errors['phone'])): ?><p class="field-error"><?= e($errors['phone']) ?></p><?php endif; ?>
          </div>
        </div>
        <div class="form-field">
          <label for="semail">Email</label>
          <input id="semail" name="email" type="email" value="<?= e(post_str('email')) ?>">
          <?php if (isset($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
        </div>
        <div class="form-field">
          <label for="smessage">Your requirement *</label>
          <textarea id="smessage" name="message" rows="4" required><?= e(post_str('message')) ?></textarea>
          <?php if (isset($errors['message'])): ?><p class="field-error"><?= e($errors['message']) ?></p><?php endif; ?>
        </div>
        <button class="btn btn-primary" type="submit">Send enquiry</button>
      </form>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
