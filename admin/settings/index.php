<?php
/**
 * Website settings: branding, contact, homepage content, SEO, footer.
 * One form, saved as individual key/value rows. Logo and favicon are
 * validated image uploads.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/lead-capture.php';
require_login();
enforce_password_change();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $textKeys = [
        'site_name', 'site_tagline', 'brand_color', 'contact_email', 'contact_phone',
        'whatsapp_number', 'office_address', 'social_facebook', 'social_instagram',
        'social_linkedin', 'social_twitter', 'google_maps_embed',
        'seo_default_title', 'seo_default_description', 'footer_about', 'footer_copyright',
        'hero_title', 'hero_subtitle', 'hero_cta_text', 'home_intro_title', 'home_intro_text',
        'why_choose_us_title', 'why_choose_us_content', 'cta_title', 'cta_text',
        'home_testimonials', 'stat_years', 'stat_projects', 'stat_clients',
    ];
    foreach ($textKeys as $key) {
        $max = in_array($key, ['seo_default_description', 'footer_about', 'cta_text', 'home_intro_text', 'hero_subtitle', 'home_testimonials', 'why_choose_us_content'], true) ? 2000 : 500;
        setting_save($key, post_str($key, $max));
    }

    if (!valid_email(setting('contact_email')) && setting('contact_email') !== '') {
        $errors['contact_email'] = 'Contact email is not a valid address.';
    }

    foreach (['logo' => 'logo', 'favicon' => 'favicon'] as $field => $key) {
        if (($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $uploaded = upload_image($_FILES[$field], 'site');
                $old = setting($key);
                if ($old !== '') delete_upload($old);
                setting_save($key, $uploaded);
            } catch (RuntimeException $e) {
                $errors[$field] = $e->getMessage();
            }
        }
    }

    if (!$errors) {
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Settings saved. Changes are live on the website.'];
        redirect('admin/settings/index.php');
    }
}

$adminPage = 'settings';
$adminTitle = 'Website Settings';
$s = settings_all();
$sv = fn(string $k, string $d = '') => e($s[$k] ?? $d);
require __DIR__ . '/../includes/header.php';
?>
<form method="post" action="<?= e(url('admin/settings/index.php')) ?>" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <div class="form-columns">
    <div class="panel">
      <div class="panel-head"><h2>Branding</h2></div>
      <div class="panel-body">
        <div class="form-field">
          <label for="site_name">Website name</label>
          <input id="site_name" name="site_name" type="text" value="<?= $sv('site_name') ?>">
        </div>
        <div class="form-field">
          <label for="site_tagline">Tagline</label>
          <input id="site_tagline" name="site_tagline" type="text" value="<?= $sv('site_tagline') ?>">
        </div>
        <div class="form-field">
          <label for="brand_color">Brand color (hex, e.g. #0E7A4B)</label>
          <input id="brand_color" name="brand_color" type="text" value="<?= $sv('brand_color', '#0E7A4B') ?>">
        </div>
        <div class="form-field">
          <label for="logo">Logo (JPG/PNG/WebP/GIF, max 4 MB)</label>
          <?php if (($s['logo'] ?? '') !== ''): ?><img class="thumb-lg" src="<?= e(image_url((string)$s['logo'])) ?>" alt="Current logo"><?php endif; ?>
          <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
          <?php if (isset($errors['logo'])): ?><p class="field-error"><?= e($errors['logo']) ?></p><?php endif; ?>
        </div>
        <div class="form-field">
          <label for="favicon">Favicon (square image works best)</label>
          <input id="favicon" name="favicon" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
          <?php if (isset($errors['favicon'])): ?><p class="field-error"><?= e($errors['favicon']) ?></p><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="panel">
      <div class="panel-head"><h2>Contact & social</h2></div>
      <div class="panel-body">
        <div class="form-field">
          <label for="contact_email">Contact email</label>
          <input id="contact_email" name="contact_email" type="email" value="<?= $sv('contact_email') ?>">
          <?php if (isset($errors['contact_email'])): ?><p class="field-error"><?= e($errors['contact_email']) ?></p><?php endif; ?>
        </div>
        <div class="form-field">
          <label for="contact_phone">Phone number</label>
          <input id="contact_phone" name="contact_phone" type="text" value="<?= $sv('contact_phone') ?>">
        </div>
        <div class="form-field">
          <label for="whatsapp_number">WhatsApp number (digits only, with country code, e.g. 919000000000)</label>
          <input id="whatsapp_number" name="whatsapp_number" type="text" value="<?= $sv('whatsapp_number') ?>">
        </div>
        <div class="form-field">
          <label for="office_address">Office address</label>
          <textarea id="office_address" name="office_address" rows="2"><?= $sv('office_address') ?></textarea>
        </div>
        <div class="form-field">
          <label for="google_maps_embed">Google Maps embed (paste the iframe src URL or the full iframe code)</label>
          <textarea id="google_maps_embed" name="google_maps_embed" rows="3" placeholder="https://www.google.com/maps/embed?pb=..."><?= $sv('google_maps_embed') ?></textarea>
        </div>
        <div class="form-row">
          <div class="form-field"><label for="social_facebook">Facebook URL</label><input id="social_facebook" name="social_facebook" type="url" value="<?= $sv('social_facebook') ?>"></div>
          <div class="form-field"><label for="social_instagram">Instagram URL</label><input id="social_instagram" name="social_instagram" type="url" value="<?= $sv('social_instagram') ?>"></div>
          <div class="form-field"><label for="social_linkedin">LinkedIn URL</label><input id="social_linkedin" name="social_linkedin" type="url" value="<?= $sv('social_linkedin') ?>"></div>
          <div class="form-field"><label for="social_twitter">X / Twitter URL</label><input id="social_twitter" name="social_twitter" type="url" value="<?= $sv('social_twitter') ?>"></div>
        </div>
      </div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head"><h2>Homepage content</h2></div>
    <div class="panel-body form-columns">
      <div>
        <div class="form-field"><label for="hero_title">Hero title</label><input id="hero_title" name="hero_title" type="text" value="<?= $sv('hero_title') ?>"></div>
        <div class="form-field"><label for="hero_subtitle">Hero subtitle</label><textarea id="hero_subtitle" name="hero_subtitle" rows="3"><?= $sv('hero_subtitle') ?></textarea></div>
        <div class="form-field"><label for="hero_cta_text">Hero button text</label><input id="hero_cta_text" name="hero_cta_text" type="text" value="<?= $sv('hero_cta_text') ?>"></div>
        <div class="form-row">
          <div class="form-field"><label for="stat_years">Stat: years</label><input id="stat_years" name="stat_years" type="text" value="<?= $sv('stat_years') ?>"></div>
          <div class="form-field"><label for="stat_projects">Stat: projects</label><input id="stat_projects" name="stat_projects" type="text" value="<?= $sv('stat_projects') ?>"></div>
          <div class="form-field"><label for="stat_clients">Stat: clients</label><input id="stat_clients" name="stat_clients" type="text" value="<?= $sv('stat_clients') ?>"></div>
        </div>
        <div class="form-field"><label for="home_intro_title">Intro title</label><input id="home_intro_title" name="home_intro_title" type="text" value="<?= $sv('home_intro_title') ?>"></div>
        <div class="form-field"><label for="home_intro_text">Intro text</label><textarea id="home_intro_text" name="home_intro_text" rows="3"><?= $sv('home_intro_text') ?></textarea></div>
      </div>
      <div>
        <div class="form-field"><label for="why_choose_us_title">"Why choose us" title</label><input id="why_choose_us_title" name="why_choose_us_title" type="text" value="<?= $sv('why_choose_us_title') ?>"></div>
        <div class="form-field"><label for="why_choose_us_content">"Why choose us" content (rich text)</label><textarea id="why_choose_us_content" name="why_choose_us_content" rows="6" class="rich-editor-sm"><?= $sv('why_choose_us_content') ?></textarea></div>
        <div class="form-field"><label for="home_testimonials">Testimonials (rich text, one paragraph per testimonial)</label><textarea id="home_testimonials" name="home_testimonials" rows="6" class="rich-editor-sm"><?= $sv('home_testimonials') ?></textarea></div>
        <div class="form-field"><label for="cta_title">CTA title</label><input id="cta_title" name="cta_title" type="text" value="<?= $sv('cta_title') ?>"></div>
        <div class="form-field"><label for="cta_text">CTA text</label><textarea id="cta_text" name="cta_text" rows="2"><?= $sv('cta_text') ?></textarea></div>
      </div>
    </div>
  </div>

  <div class="form-columns">
    <div class="panel">
      <div class="panel-head"><h2>SEO defaults</h2></div>
      <div class="panel-body">
        <div class="form-field"><label for="seo_default_title">Default meta title</label><input id="seo_default_title" name="seo_default_title" type="text" value="<?= $sv('seo_default_title') ?>"></div>
        <div class="form-field"><label for="seo_default_description">Default meta description</label><textarea id="seo_default_description" name="seo_default_description" rows="3" maxlength="300"><?= $sv('seo_default_description') ?></textarea></div>
      </div>
    </div>
    <div class="panel">
      <div class="panel-head"><h2>Footer</h2></div>
      <div class="panel-body">
        <div class="form-field"><label for="footer_about">Footer about text</label><textarea id="footer_about" name="footer_about" rows="3"><?= $sv('footer_about') ?></textarea></div>
        <div class="form-field"><label for="footer_copyright">Copyright line ({year} is replaced automatically)</label><input id="footer_copyright" name="footer_copyright" type="text" value="<?= $sv('footer_copyright') ?>"></div>
      </div>
    </div>
  </div>

  <div class="form-actions">
    <button class="btn btn-primary" type="submit">Save settings</button>
  </div>
</form>
<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.3/tinymce.min.js" referrerpolicy="origin"></script>
<script>tinymce?.init({ selector: '.rich-editor-sm', height: 220, menubar: false, plugins: 'lists', toolbar: 'bold italic | bullist numlist' });</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
