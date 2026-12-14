<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/lead-capture.php';
require_login();
enforce_password_change();

$id = (int)($_GET['id'] ?? 0);
$category = $id > 0 ? db_one('SELECT * FROM categories WHERE id = ? AND deleted_at IS NULL', [$id]) : null;
if ($id > 0 && !$category) not_found();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = post_str('name', 150);
    $slug = slugify(post_str('slug', 220) !== '' ? post_str('slug', 220) : $name);
    $type = $_POST['type'] === 'project' ? 'project' : 'product';
    $description = post_str('description', 65535);
    $status = $_POST['status'] === 'published' ? 'published' : 'draft';

    if ($name === '') $errors['name'] = 'Category name is required.';

    if (!$errors) {
        $slug = unique_slug($slug, 'categories', $id);
        if ($id > 0) {
            db()->prepare('UPDATE categories SET type=?, name=?, slug=?, description=?, status=? WHERE id=?')
                ->execute([$type, $name, $slug, $description, $status, $id]);
        } else {
            db()->prepare('INSERT INTO categories (type, name, slug, description, status) VALUES (?, ?, ?, ?, ?)')
                ->execute([$type, $name, $slug, $description, $status]);
            $id = (int)db()->lastInsertId();
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Category saved.'];
        redirect('admin/categories/edit.php?id=' . $id);
    }
    $category = array_merge($category ?? [], compact('name', 'slug', 'type', 'description', 'status'));
}
$adminPage = 'categories';
$adminTitle = $id > 0 ? 'Edit Category' : 'Add Category';
require __DIR__ . '/../includes/header.php';
?>
<form method="post" action="<?= e(url('admin/categories/edit.php' . ($id ? '?id=' . $id : ''))) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="panel">
    <div class="panel-body narrow-panel">
      <div class="form-field">
        <label for="name">Category name *</label>
        <input id="name" name="name" type="text" required value="<?= e($category['name'] ?? '') ?>">
        <?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
      </div>
      <div class="form-field">
        <label for="slug">Slug (auto if left blank)</label>
        <input id="slug" name="slug" type="text" value="<?= e($category['slug'] ?? '') ?>">
      </div>
      <div class="form-field">
        <label for="type">Category type</label>
        <select id="type" name="type">
          <option value="product" <?= ($category['type'] ?? '') === 'product' ? 'selected' : '' ?>>Product category</option>
          <option value="project" <?= ($category['type'] ?? '') === 'project' ? 'selected' : '' ?>>Project category</option>
        </select>
      </div>
      <div class="form-field">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="4"><?= e($category['description'] ?? '') ?></textarea>
      </div>
      <div class="form-field">
        <label for="status">Status</label>
        <select id="status" name="status">
          <option value="published" <?= ($category['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>Published</option>
          <option value="draft" <?= ($category['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
        </select>
      </div>
      <div class="form-actions">
        <button class="btn btn-primary" type="submit">Save category</button>
        <a class="btn btn-ghost" href="<?= e(url('admin/categories/index.php')) ?>">Cancel</a>
      </div>
    </div>
  </div>
</form>
<?php require __DIR__ . '/../includes/footer.php'; ?>
