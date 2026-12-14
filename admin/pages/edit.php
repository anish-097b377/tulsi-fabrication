<?php
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/lead-capture.php';
require_login();
enforce_password_change();

$id = (int)($_GET['id'] ?? 0);
$page = $id > 0 ? db_one('SELECT * FROM pages WHERE id = ?', [$id]) : null;
if ($id > 0 && !$page) not_found();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = post_str('title', 190);
    $slug = slugify(post_str('slug', 220) !== '' ? post_str('slug', 220) : $title);
    $content = (string)($_POST['content'] ?? '');
    $metaTitle = post_str('meta_title', 190);
    $metaDescription = post_str('meta_description', 300);
    $status = $_POST['status'] === 'published' ? 'published' : 'draft';

    if ($title === '') $errors['title'] = 'Page title is required.';

    if (!$errors) {
        $slug = unique_slug($slug, 'pages', $id);
        if ($id > 0) {
            db()->prepare('UPDATE pages SET title=?, slug=?, content=?, meta_title=?, meta_description=?, status=? WHERE id=?')
                ->execute([$title, $slug, $content, $metaTitle, $metaDescription, $status, $id]);
        } else {
            db()->prepare('INSERT INTO pages (title, slug, content, meta_title, meta_description, status) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$title, $slug, $content, $metaTitle, $metaDescription, $status]);
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Page saved.'];
        redirect('admin/pages/edit.php?id=' . ($id ?: (int)db()->lastInsertId()));
    }
    $page = array_merge($page ?? [], compact('title', 'slug', 'content', 'metaTitle', 'metaDescription', 'status'));
}
$adminPage = 'pages';
$adminTitle = $id > 0 ? 'Edit Page' : 'Add Page';
require __DIR__ . '/../includes/header.php';
?>
<form method="post" action="<?= e(url('admin/pages/edit.php' . ($id ? '?id=' . $id : ''))) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="form-columns">
    <div class="panel">
      <div class="panel-head"><h2>Page content</h2></div>
      <div class="panel-body">
        <div class="form-field">
          <label for="title">Page title *</label>
          <input id="title" name="title" type="text" required value="<?= e($page['title'] ?? '') ?>">
          <?php if (isset($errors['title'])): ?><p class="field-error"><?= e($errors['title']) ?></p><?php endif; ?>
        </div>
        <div class="form-field">
          <label for="slug">Slug (auto if left blank)</label>
          <input id="slug" name="slug" type="text" value="<?= e($page['slug'] ?? '') ?>">
        </div>
        <div class="form-field">
          <label for="content">Content (rich text)</label>
          <textarea id="content" name="content" rows="18" class="rich-editor"><?= e($page['content'] ?? '') ?></textarea>
        </div>
      </div>
    </div>
    <div class="panel">
      <div class="panel-head"><h2>SEO & status</h2></div>
      <div class="panel-body">
        <div class="form-field">
          <label for="meta_title">Meta title</label>
          <input id="meta_title" name="meta_title" type="text" maxlength="190" value="<?= e($page['meta_title'] ?? '') ?>">
        </div>
        <div class="form-field">
          <label for="meta_description">Meta description</label>
          <textarea id="meta_description" name="meta_description" rows="3" maxlength="300"><?= e($page['meta_description'] ?? '') ?></textarea>
        </div>
        <div class="form-field">
          <label for="status">Status</label>
          <select id="status" name="status">
            <option value="published" <?= ($page['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>Published</option>
            <option value="draft" <?= ($page['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
          </select>
        </div>
      </div>
    </div>
  </div>
  <div class="form-actions">
    <button class="btn btn-primary" type="submit">Save page</button>
    <a class="btn btn-ghost" href="<?= e(url('admin/pages/index.php')) ?>">Cancel</a>
  </div>
</form>
<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.3/tinymce.min.js" referrerpolicy="origin"></script>
<script>tinymce?.init({ selector: '.rich-editor', height: 460, menubar: false, plugins: 'lists link table code', toolbar: 'undo redo | blocks | bold italic | bullist numlist | link table | code' });</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
