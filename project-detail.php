<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/lead-capture.php';

$slug = (string)($_GET['slug'] ?? '');
$project = db_one(
    "SELECT p.*, c.name AS category_name
     FROM projects p LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.slug = ? AND p.status = 'published' AND p.deleted_at IS NULL",
    [$slug]
);
if (!$project) not_found();

$images = db_all('SELECT * FROM project_images WHERE project_id = ? ORDER BY is_main DESC, sort_order ASC', [$project['id']]);

$pageTitle = $project['meta_title'] ?: $project['title'];
$metaDesc = $project['meta_description'] ?: ($project['short_description'] ?: mb_substr(strip_tags((string)$project['description']), 0, 160));
$canonical = url('project-detail.php?slug=' . urlencode($project['slug']));
$ogImage = image_url($images[0]['image'] ?? '');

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
    if ($message === '') $errors['message'] = 'Tell us briefly about your project.';
    if (!$errors && looks_like_spam($message, post_str('website'))) {
        $errors['form'] = 'Your message could not be accepted. Please contact us directly.';
    }
    if (!$errors) {
        $leadId = capture_lead([
            'name' => $name, 'email' => $email, 'phone' => $phone,
            'message' => $message, 'source' => 'project_enquiry',
            'reference_type' => 'project', 'reference_id' => (int)$project['id'],
            'reference_title' => $project['title'],
        ]);
        notify_new_enquiry(['name' => $name, 'email' => $email, 'phone' => $phone, 'source' => 'project_enquiry', 'reference_title' => $project['title'], 'message' => $message]);
        $leadSaved = true;
    }
}
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
      <a href="<?= e(url('projects.php')) ?>">Projects</a>
      <span aria-current="page"><?= e($project['title']) ?></span>
    </nav>
    <h1 class="page-title reveal"><?= e($project['title']) ?></h1>
  </div>
</section>

<section class="section section-tight">
  <div class="container">
    <div class="detail-facts reveal">
      <?php if ($project['category_name']): ?><div><span class="fact-label">Category</span><span><?= e($project['category_name']) ?></span></div><?php endif; ?>
      <?php if ($project['client_name']): ?><div><span class="fact-label">Client</span><span><?= e($project['client_name']) ?></span></div><?php endif; ?>
      <?php if ($project['location']): ?><div><span class="fact-label">Location</span><span><?= e($project['location']) ?></span></div><?php endif; ?>
      <?php if ($project['completion_date']): ?><div><span class="fact-label">Completed</span><span><?= e(fmt_date($project['completion_date'])) ?></span></div><?php endif; ?>
    </div>
  </div>
</section>

<?php if ($images): ?>
<section class="section section-tight">
  <div class="container">
    <div class="gallery gallery-full reveal">
      <div class="gallery-main"><img id="galleryMain" src="<?= e(image_url($images[0]['image'])) ?>" alt="<?= e($project['title']) ?>"></div>
      <?php if (count($images) > 1): ?>
      <div class="gallery-thumbs" role="listbox" aria-label="Project images">
        <?php foreach ($images as $img): ?>
        <button type="button" class="gallery-thumb" data-src="<?= e(image_url($img['image'])) ?>">
          <img src="<?= e(image_url($img['image'])) ?>" alt="<?= e($project['title']) ?> — additional view" loading="lazy">
        </button>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container narrow prose reveal">
    <?= $project['description'] ?>
  </div>
</section>

<section class="section section-alt" id="enquire">
  <div class="container narrow">
    <p class="eyebrow reveal">Similar project?</p>
    <h2 class="section-title reveal">Get a quote for your project</h2>
    <?php if ($leadSaved): ?>
      <div class="alert alert-success" role="status">Thank you — your enquiry has been received. Our team will contact you within one business day.</div>
    <?php else: ?>
      <?php if (isset($errors['form'])): ?><div class="alert alert-error"><?= e($errors['form']) ?></div><?php endif; ?>
      <form class="form-card reveal" method="post" action="#enquire" novalidate>
        <?= csrf_field() ?>
        <input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
        <div class="form-row">
          <div class="form-field">
            <label for="pname">Name *</label>
            <input id="pname" name="name" type="text" required value="<?= e(post_str('name')) ?>">
            <?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
          </div>
          <div class="form-field">
            <label for="pphone">Phone *</label>
            <input id="pphone" name="phone" type="tel" required value="<?= e(post_str('phone')) ?>">
            <?php if (isset($errors['phone'])): ?><p class="field-error"><?= e($errors['phone']) ?></p><?php endif; ?>
          </div>
        </div>
        <div class="form-field">
          <label for="pemail">Email</label>
          <input id="pemail" name="email" type="email" value="<?= e(post_str('email')) ?>">
          <?php if (isset($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
        </div>
        <div class="form-field">
          <label for="pmessage">About your project *</label>
          <textarea id="pmessage" name="message" rows="4" required><?= e(post_str('message')) ?></textarea>
          <?php if (isset($errors['message'])): ?><p class="field-error"><?= e($errors['message']) ?></p><?php endif; ?>
        </div>
        <button class="btn btn-primary" type="submit">Send enquiry</button>
      </form>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
