<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/lead-capture.php';
require_login();
enforce_password_change();

$id = (int)($_GET['id'] ?? 0);
$service = $id > 0 ? db_one('SELECT * FROM services WHERE id = ? AND deleted_at IS NULL', [$id]) : null;
if ($id > 0 && !$service) not_found();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = post_str('title', 190);
    $slug = slugify(post_str('slug', 220) !== '' ? post_str('slug', 220) : $title);
    $icon = post_str('icon', 64);
    $shortDesc = post_str('short_description', 500);
    $description = (string)($_POST['description'] ?? '');
    $featured = isset($_POST['featured']) ? 1 : 0;
    $status = $_POST['status'] === 'published' ? 'published' : 'draft';
    $metaTitle = post_str('meta_title', 190);
    $metaDescription = post_str('meta_description', 300);

    if ($title === '') $errors['title'] = 'Service title is required.';

    $image = $service['image'] ?? '';
    if (!$errors && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        try {
            $uploaded = upload_image($_FILES['image'], 'services');
            if ($image !== '') delete_upload($image);
            $image = $uploaded;
        } catch (RuntimeException $e) {
            $errors['image'] = $e->getMessage();
        }
    }

    if (!$errors) {
        $slug = unique_slug($slug, 'services', $id);
        if ($id > 0) {
            db()->prepare('UPDATE services SET title=?, slug=?, icon=?, short_description=?, description=?, image=?, featured=?, status=?, meta_title=?, meta_description=? WHERE id=?')
                ->execute([$title, $slug, $icon, $shortDesc, $description, $image, $featured, $status, $metaTitle, $metaDescription, $id]);
        } else {
            db()->prepare('INSERT INTO services (title, slug, icon, short_description, description, image, featured, status, meta_title, meta_description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$title, $slug, $icon, $shortDesc, $description, $image, $featured, $status, $metaTitle, $metaDescription]);
            $id = (int)db()->lastInsertId();
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Service saved.'];
        redirect('admin/services/edit.php?id=' . $id);
    }
    $service = array_merge($service ?? [], compact('title', 'slug', 'icon', 'shortDesc', 'description', 'image', 'featured', 'status', 'metaTitle', 'metaDescription'));
}
$adminPage = 'services';
$adminTitle = $id > 0 ? 'Edit Service' : 'Add Service';
require __DIR__ . '/../includes/header.php';
?>
<form method="post" action="<?= e(url('admin/services/edit.php' . ($id ? '?id=' . $id : ''))) ?>" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <div class="form-columns">
    <div class="panel">
      <div class="panel-head"><h2>Service details</h2></div>
      <div class="panel-body">
        <div class="form-field">
          <label for="title">Service title *</label>
          <input id="title" name="title" type="text" required value="<?= e($service['title'] ?? '') ?>">
          <?php if (isset($errors['title'])): ?><p class="field-error"><?= e($errors['title']) ?></p><?php endif; ?>
        </div>
        <div class="form-field">
          <label for="slug">Slug (auto if left blank)</label>
          <input id="slug" name="slug" type="text" value="<?= e($service['slug'] ?? '') ?>">
        </div>
        <div class="form-field">
          <label for="short_description">Short description</label>
          <textarea id="short_description" name="short_description" rows="2" maxlength="500"><?= e($service['short_description'] ?? '') ?></textarea>
        </div>
        <div class="form-field">
          <label for="description">Full description</label>
          <textarea id="description" name="description" rows="10" class="rich-editor"><?= e($service['description'] ?? '') ?></textarea>
        </div>
      </div>
    </div>
    <div class="panel">
      <div class="panel-head"><h2>Appearance & status</h2></div>
      <div class="panel-body">
        <div class="form-field">
          <label for="icon">Icon (Bootstrap Icons class)</label>
          <input id="icon" name="icon" type="text" placeholder="bi-hammer" value="<?= e($service['icon'] ?? '') ?>">
        </div>
        <div class="form-field">
          <label for="image">Featured image (JPG/PNG/WebP/GIF, max 4 MB)</label>
          <?php if (!empty($service['image'])): ?>
            <img class="thumb-lg" src="<?= e(image_url((string)$service['image'])) ?>" alt="Current service image">
          <?php endif; ?>
          <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
          <?php if (isset($errors['image'])): ?><p class="field-error"><?= e($errors['image']) ?></p><?php endif; ?>
        </div>
        <label class="check-row"><input type="checkbox" name="featured" <?= !empty($service['featured']) ? 'checked' : '' ?>> Featured on homepage</label>
        <div class="form-field">
          <label for="status">Status</label>
          <select id="status" name="status">
            <option value="published" <?= ($service['status'] ?? 'draft') === 'published' ? 'selected' : '' ?>>Published</option>
            <option value="draft" <?= ($service['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
          </select>
        </div>
        <div class="form-field">
          <label for="meta_title">Meta title</label>
          <input id="meta_title" name="meta_title" type="text" maxlength="190" value="<?= e($service['meta_title'] ?? '') ?>">
        </div>
        <div class="form-field">
          <label for="meta_description">Meta description</label>
          <textarea id="meta_description" name="meta_description" rows="3" maxlength="300"><?= e($service['meta_description'] ?? '') ?></textarea>
        </div>
      </div>
    </div>
  </div>
  <div class="form-actions">
    <button class="btn btn-primary" type="submit">Save service</button>
    <a class="btn btn-ghost" href="<?= e(url('admin/services/index.php')) ?>">Cancel</a>
  </div>
</form>
<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.3/tinymce.min.js" referrerpolicy="origin"></script>
<script>tinymce?.init({ selector: '.rich-editor', height: 320, menubar: false, plugins: 'lists link table', toolbar: 'undo redo | blocks | bold italic | bullist numlist | link table' });</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
