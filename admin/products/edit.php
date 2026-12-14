<?php
/**
 * Product add/edit: fields, gallery upload, main-image selection and
 * per-image delete. Slug is auto-generated but manually overridable.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/lead-capture.php';
require_login();
enforce_password_change();

$id = (int)($_GET['id'] ?? 0);
$product = $id > 0
    ? db_one('SELECT * FROM products WHERE id = ? AND deleted_at IS NULL', [$id])
    : null;
if ($id > 0 && !$product) not_found();

$categories = db_all("SELECT id, name FROM categories WHERE type = 'product' AND status = 'published' AND deleted_at IS NULL ORDER BY name");
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'save';

    // --- Gallery actions ---
    if ($action === 'delete_image') {
        $imgId = (int)($_POST['image_id'] ?? 0);
        $img = db_one('SELECT * FROM product_images WHERE id = ? AND product_id = ?', [$imgId, $id]);
        if ($img) {
            delete_upload($img['image']);
            db()->prepare('DELETE FROM product_images WHERE id = ?')->execute([$imgId]);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Image removed.'];
        }
        redirect('admin/products/edit.php?id=' . $id);
    }
    if ($action === 'set_main') {
        $imgId = (int)($_POST['image_id'] ?? 0);
        db()->prepare('UPDATE product_images SET is_main = 0 WHERE product_id = ?')->execute([$id]);
        db()->prepare('UPDATE product_images SET is_main = 1 WHERE id = ? AND product_id = ?')->execute([$imgId, $id]);
        redirect('admin/products/edit.php?id=' . $id);
    }

    // --- Main save ---
    $name = post_str('name', 190);
    $slug = slugify(post_str('slug', 220) !== '' ? post_str('slug', 220) : $name);
    $categoryId = (int)($_POST['category_id'] ?? 0) ?: null;
    $shortDesc = post_str('short_description', 500);
    $description = (string)($_POST['description'] ?? '');
    $specifications = post_str('specifications', 65535);
    $priceOnRequest = isset($_POST['price_on_request']);
    $price = $priceOnRequest ? null : ($_POST['price'] === '' ? null : (float)$_POST['price']);
    $featured = isset($_POST['featured']) ? 1 : 0;
    $status = $_POST['status'] === 'published' ? 'published' : 'draft';
    $metaTitle = post_str('meta_title', 190);
    $metaDescription = post_str('meta_description', 300);

    if ($name === '') $errors['name'] = 'Product name is required.';
    if ($price === null && !$priceOnRequest) $priceOnRequest = true;

    if (!$errors) {
        $slug = unique_slug($slug, 'products', $id);
        if ($id > 0) {
            db()->prepare(
                'UPDATE products SET category_id=?, name=?, slug=?, short_description=?, description=?,
                 specifications=?, price=?, price_on_request=?, featured=?, status=?, meta_title=?, meta_description=?
                 WHERE id=?'
            )->execute([$categoryId, $name, $slug, $shortDesc, $description, $specifications,
                        $price, (int)$priceOnRequest, $featured, $status, $metaTitle, $metaDescription, $id]);
        } else {
            db()->prepare(
                'INSERT INTO products (category_id, name, slug, short_description, description, specifications,
                 price, price_on_request, featured, status, meta_title, meta_description)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$categoryId, $name, $slug, $shortDesc, $description, $specifications,
                        $price, (int)$priceOnRequest, $featured, $status, $metaTitle, $metaDescription]);
            $id = (int)db()->lastInsertId();
        }

        // Gallery additions
        if (!empty($_FILES['images']['name'][0])) {
            try {
                $count = count($_FILES['images']['name']);
                $isFirst = (int)db_val('SELECT COUNT(*) FROM product_images WHERE product_id = ?', [$id]) === 0;
                for ($i = 0; $i < $count; $i++) {
                    if (($_FILES['images']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                    $file = [
                        'name' => $_FILES['images']['name'][$i],
                        'type' => $_FILES['images']['type'][$i],
                        'tmp_name' => $_FILES['images']['tmp_name'][$i],
                        'error' => $_FILES['images']['error'][$i],
                        'size' => $_FILES['images']['size'][$i],
                    ];
                    $stored = upload_image($file, 'products');
                    db()->prepare('INSERT INTO product_images (product_id, image, is_main, sort_order) VALUES (?, ?, ?, ?)')
                        ->execute([$id, $stored, $isFirst && $i === 0 ? 1 : 0, $i]);
                }
            } catch (RuntimeException $e) {
                $errors['images'] = $e->getMessage();
            }
        }
    }

    if (!$errors) {
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Product saved.'];
        redirect('admin/products/edit.php?id=' . $id);
    }
    $product = array_merge($product ?? [], compact('name', 'slug', 'categoryId', 'shortDesc', 'description', 'specifications', 'price', 'priceOnRequest', 'featured', 'status', 'metaTitle', 'metaDescription'));
}

$images = $id > 0 ? db_all('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_main DESC, sort_order ASC', [$id]) : [];
$adminPage = 'products';
$adminTitle = $id > 0 ? 'Edit Product' : 'Add Product';
require __DIR__ . '/../includes/header.php';
?>
<form method="post" action="<?= e(url('admin/products/edit.php' . ($id ? '?id=' . $id : ''))) ?>" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <div class="form-columns">
    <div class="panel">
      <div class="panel-head"><h2>Product details</h2></div>
      <div class="panel-body">
        <div class="form-field">
          <label for="name">Product name *</label>
          <input id="name" name="name" type="text" required value="<?= e($product['name'] ?? '') ?>">
          <?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
        </div>
        <div class="form-field">
          <label for="slug">Slug (auto if left blank)</label>
          <input id="slug" name="slug" type="text" value="<?= e($product['slug'] ?? '') ?>" placeholder="auto-generated">
        </div>
        <div class="form-field">
          <label for="short_description">Short description</label>
          <textarea id="short_description" name="short_description" rows="2" maxlength="500"><?= e($product['short_description'] ?? '') ?></textarea>
        </div>
        <div class="form-field">
          <label for="description">Full description</label>
          <textarea id="description" name="description" rows="10" class="rich-editor"><?= e($product['description'] ?? '') ?></textarea>
        </div>
        <div class="form-field">
          <label for="specifications">Specifications (one "Label: Value" per line)</label>
          <textarea id="specifications" name="specifications" rows="6" placeholder="Material: IS 2062 E250 MS"><?= e($product['specifications'] ?? '') ?></textarea>
        </div>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><h2>Organization & pricing</h2></div>
      <div class="panel-body">
        <div class="form-field">
          <label for="category_id">Category</label>
          <select id="category_id" name="category_id">
            <option value="">— None —</option>
            <?php foreach ($categories as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= (int)($product['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-field">
          <label for="price">Price (₹)</label>
          <input id="price" name="price" type="number" step="0.01" min="0" value="<?= e(isset($product['price']) && $product['price'] !== null ? $product['price'] : '') ?>" <?= !empty($product['price_on_request']) ? 'disabled' : '' ?>>
        </div>
        <label class="check-row"><input type="checkbox" name="price_on_request" <?= !empty($product['price_on_request']) ? 'checked' : '' ?>> Price on request</label>
        <label class="check-row"><input type="checkbox" name="featured" <?= !empty($product['featured']) ? 'checked' : '' ?>> Featured product</label>
        <div class="form-field">
          <label for="status">Status</label>
          <select id="status" name="status">
            <option value="published" <?= ($product['status'] ?? 'draft') === 'published' ? 'selected' : '' ?>>Published</option>
            <option value="draft" <?= ($product['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
          </select>
        </div>
        <div class="form-field">
          <label for="meta_title">Meta title</label>
          <input id="meta_title" name="meta_title" type="text" maxlength="190" value="<?= e($product['meta_title'] ?? '') ?>">
        </div>
        <div class="form-field">
          <label for="meta_description">Meta description</label>
          <textarea id="meta_description" name="meta_description" rows="3" maxlength="300"><?= e($product['meta_description'] ?? '') ?></textarea>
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
          <form method="post" action="<?= e(url('admin/products/edit.php?id=' . $id)) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="set_main">
            <input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>">
            <button class="tile-btn" type="submit">Set main</button>
          </form>
        <?php endif; ?>
        <form method="post" action="<?= e(url('admin/products/edit.php?id=' . $id)) ?>" data-confirm="Remove this image?">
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
    <button class="btn btn-primary" type="submit" name="action" value="save">Save product</button>
    <a class="btn btn-ghost" href="<?= e(url('admin/products/index.php')) ?>">Cancel</a>
  </div>
</form>
<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.3/tinymce.min.js" referrerpolicy="origin"></script>
<script>tinymce?.init({ selector: '.rich-editor', height: 320, menubar: false, plugins: 'lists link table', toolbar: 'undo redo | blocks | bold italic | bullist numlist | link table' });</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
