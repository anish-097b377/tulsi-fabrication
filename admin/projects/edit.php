<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/lead-capture.php';
require_login();
enforce_password_change();

$id = (int)($_GET['id'] ?? 0);
$project = $id > 0 ? db_one('SELECT * FROM projects WHERE id = ? AND deleted_at IS NULL', [$id]) : null;
if ($id > 0 && !$project) not_found();

$categories = db_all("SELECT id, name FROM categories WHERE type = 'project' AND status = 'published' AND deleted_at IS NULL ORDER BY name");
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'save';

    if ($action === 'delete_image') {
        $imgId = (int)($_POST['image_id'] ?? 0);
        $img = db_one('SELECT * FROM project_images WHERE id = ? AND project_id = ?', [$imgId, $id]);
        if ($img) {
            delete_upload($img['image']);
            db()->prepare('DELETE FROM project_images WHERE id = ?')->execute([$imgId]);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Image removed.'];
        }
        redirect('admin/projects/edit.php?id=' . $id);
    }
    if ($action === 'set_main') {
        $imgId = (int)($_POST['image_id'] ?? 0);
        db()->prepare('UPDATE project_images SET is_main = 0 WHERE project_id = ?')->execute([$id]);
        db()->prepare('UPDATE project_images SET is_main = 1 WHERE id = ? AND project_id = ?')->execute([$imgId, $id]);
        redirect('admin/projects/edit.php?id=' . $id);
    }

    $title = post_str('title', 190);
    $slug = slugify(post_str('slug', 220) !== '' ? post_str('slug', 220) : $title);
    $categoryId = (int)($_POST['category_id'] ?? 0) ?: null;
    $clientName = post_str('client_name', 190);
    $location = post_str('location', 190);
    $completionDate = post_str('completion_date', 10);
    $shortDesc = post_str('short_description', 500);
    $description = (string)($_POST['description'] ?? '');
    $featured = isset($_POST['featured']) ? 1 : 0;
    $status = $_POST['status'] === 'published' ? 'published' : 'draft';
    $metaTitle = post_str('meta_title', 190);
    $metaDescription = post_str('meta_description', 300);

    if ($title === '') $errors['title'] = 'Project title is required.';
    if (!valid_date($completionDate)) $errors['completion_date'] = 'Use the YYYY-MM-DD format or leave it blank.';

    if (!$errors) {
        $slug = unique_slug($slug, 'projects', $id);
        if ($id > 0) {
            db()->prepare('UPDATE projects SET category_id=?, title=?, slug=?, client_name=?, location=?, completion_date=?, short_description=?, description=?, featured=?, status=?, meta_title=?, meta_description=? WHERE id=?')
                ->execute([$categoryId, $title, $slug, $clientName ?: null, $location ?: null, $completionDate ?: null, $shortDesc, $description, $featured, $status, $metaTitle, $metaDescription, $id]);
        } else {
            db()->prepare('INSERT INTO projects (category_id, title, slug, client_name, location, completion_date, short_description, description, featured, status, meta_title, meta_description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$categoryId, $title, $slug, $clientName ?: null, $location ?: null, $completionDate ?: null, $shortDesc, $description, $featured, $status, $metaTitle, $metaDescription]);
            $id = (int)db()->lastInsertId();
        }

        if (!empty($_FILES['images']['name'][0])) {
            try {
                $count = count($_FILES['images']['name']);
                $isFirst = (int)db_val('SELECT COUNT(*) FROM project_images WHERE project_id = ?', [$id]) === 0;
                for ($i = 0; $i < $count; $i++) {
                    if (($_FILES['images']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                    $file = [
                        'name' => $_FILES['images']['name'][$i],
                        'type' => $_FILES['images']['type'][$i],
                        'tmp_name' => $_FILES['images']['tmp_name'][$i],
                        'error' => $_FILES['images']['error'][$i],
                        'size' => $_FILES['images']['size'][$i],
                    ];
                    $stored = upload_image($file, 'projects');
                    db()->prepare('INSERT INTO project_images (project_id, image, is_main, sort_order) VALUES (?, ?, ?, ?)')
                        ->execute([$id, $stored, $isFirst && $i === 0 ? 1 : 0, $i]);
                }
            } catch (RuntimeException $e) {
                $errors['images'] = $e->getMessage();
            }
        }
    }

    if (!$errors) {
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Project saved.'];
        redirect('admin/projects/edit.php?id=' . $id);
    }
    $project = array_merge($project ?? [], compact('title', 'slug', 'categoryId', 'clientName', 'location', 'completionDate', 'shortDesc', 'description', 'featured', 'status', 'metaTitle', 'metaDescription'));
}

$images = $id > 0 ? db_all('SELECT * FROM project_images WHERE project_id = ? ORDER BY is_main DESC, sort_order ASC', [$id]) : [];
$adminPage = 'projects';
$adminTitle = $id > 0 ? 'Edit Project' : 'Add Project';
require __DIR__ . '/../includes/header.php';
?>
<form method="post" action="<?= e(url('admin/projects/edit.php' . ($id ? '?id=' . $id : ''))) ?>" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <div class="form-columns">
    <div class="panel">
      <div class="panel-head"><h2>Project details</h2></div>
      <div class="panel-body">
        <div class="form-field">
          <label for="title">Project title *</label>
          <input id="title" name="title" type="text" required value="<?= e($project['title'] ?? '') ?>">
          <?php if (isset($errors['title'])): ?><p class="field-error"><?= e($errors['title']) ?></p><?php endif; ?>
        </div>
        <div class="form-field">
          <label for="slug">Slug (auto if left blank)</label>
          <input id="slug" name="slug" type="text" value="<?= e($project['slug'] ?? '') ?>">
        </div>
        <div class="form-row">
          <div class="form-field">
            <label for="client_name">Client name (optional)</label>
            <input id="client_name" name="client_name" type="text" value="<?= e($project['client_name'] ?? '') ?>">
          </div>
          <div class="form-field">
            <label for="location">Location</label>
            <input id="location" name="location" type="text" value="<?= e($project['location'] ?? '') ?>">
          </div>
        </div>
        <div class="form-row">
          <div class="form-field">
            <label for="completion_date">Completion date (YYYY-MM-DD)</label>
            <input id="completion_date" name="completion_date" type="date" value="<?= e($project['completion_date'] ?? '') ?>">
            <?php if (isset($errors['completion_date'])): ?><p class="field-error"><?= e($errors['completion_date']) ?></p><?php endif; ?>
          </div>
          <div class="form-field">
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id">
              <option value="">— None —</option>
              <?php foreach ($categories as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= (int)($project['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-field">
          <label for="short_description">Short description</label>
          <textarea id="short_description" name="short_description" rows="2" maxlength="500"><?= e($project['short_description'] ?? '') ?></textarea>
        </div>
        <div class="form-field">
          <label for="description">Full description</label>
          <textarea id="description" name="description" rows="10" class="rich-editor"><?= e($project['description'] ?? '') ?></textarea>
        </div>
      </div>
    </div>
    <div class="panel">
      <div class="panel-head"><h2>Publishing</h2></div>
      <div class="panel-body">
        <label class="check-row"><input type="checkbox" name="featured" <?= !empty($project['featured']) ? 'checked' : '' ?>> Featured project</label>
        <div class="form-field">
          <label for="status">Status</label>
          <select id="status" name="status">
            <option value="published" <?= ($project['status'] ?? 'draft') === 'published' ? 'selected' : '' ?>>Published</option>
            <option value="draft" <?= ($project['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
          </select>
        </div>
        <div class="form-field">
          <label for="meta_title">Meta title</label>
          <input id="meta_title" name="meta_title" type="text" maxlength="190" value="<?= e($project['meta_title'] ?? '') ?>">
        </div>
        <div class="form-field">
          <label for="meta_description">Meta description</label>
          <textarea id="meta_description" name="meta_description" rows="3" maxlength="300"><?= e($project['meta_description'] ?? '') ?></textarea>
        </div>
        <div class="form-field">
          <label for="images">Add gallery images (JPG/PNG/WebP/GIF, max 4 MB each)</label>
          <input id="images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
          <?php if (isset($errors['images'])): ?><p class="field-error"><?= e($errors['images']) ?></p><?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <?php if ($images): ?>
  <div class="panel">
    <div class="panel-head"><h2>Gallery (<?= count($images) ?>)</h2></div>
    <div class="panel-body image-grid">
      <?php foreach ($images as $img): ?>
      <div class="image-tile">
        <img src="<?= e(image_url($img['image'])) ?>" alt="">
        <?php if ($img['is_main']): ?>
          <span class="main-tag">Main</span>
        <?php else: ?>
          <form method="post" action="<?= e(url('admin/projects/edit.php?id=' . $id)) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="set_main">
            <input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>">
            <button class="tile-btn" type="submit">Set main</button>
          </form>
        <?php endif; ?>
        <form method="post" action="<?= e(url('admin/projects/edit.php?id=' . $id)) ?>" data-confirm="Remove this image?">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="delete_image">
          <input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>">
          <button class="tile-btn tile-danger" type="submit">Delete</button>
        </form>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="form-actions">
    <button class="btn btn-primary" type="submit" name="action" value="save">Save project</button>
    <a class="btn btn-ghost" href="<?= e(url('admin/projects/index.php')) ?>">Cancel</a>
  </div>
</form>
<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.3/tinymce.min.js" referrerpolicy="origin"></script>
<script>tinymce?.init({ selector: '.rich-editor', height: 320, menubar: false, plugins: 'lists link table', toolbar: 'undo redo | blocks | bold italic | bullist numlist | link table' });</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
