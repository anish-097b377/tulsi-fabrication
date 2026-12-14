<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/lead-capture.php';

$pageTitle = 'Contact Us';
$metaDesc = 'Contact ' . setting('site_name') . ' for quotes and enquiries — phone, email, WhatsApp or the enquiry form. We reply within one business day.';
$canonical = url('contact.php');

$saved = false;
$isSpam = false;
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = post_str('name', 150);
    $email = post_str('email', 190);
    $phone = post_str('phone', 30);
    $company = post_str('company', 190);
    $message = post_str('message', 5000);

    if ($name === '') $errors['name'] = 'Name is required.';
    if (!valid_email($email)) $errors['email'] = 'Enter a valid email address.';
    if ($message === '') $errors['message'] = 'Message is required.';

    if (!$errors && looks_like_spam($message, post_str('website'))) {
        $isSpam = true; // silently accept to not tip off bots, but do not store
        $saved = true;
    }
    if (!$errors && !$isSpam) {
        // Save the contact message
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        if ($ip && str_contains($ip, ':') && strlen($ip) > 21) $ip = substr($ip, 0, 21);
        db()->prepare('INSERT INTO contact_messages (name, email, phone, company, message, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$name, $email, $phone ?: null, $company ?: null, $message, $ip, mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255)]);

        // Every contact submission is also a lead
        $leadId = capture_lead([
            'name' => $name, 'email' => $email, 'phone' => $phone, 'company' => $company,
            'message' => $message, 'source' => 'contact_form',
        ]);
        notify_new_enquiry(['name' => $name, 'email' => $email, 'phone' => $phone, 'company' => $company, 'source' => 'contact_form', 'reference_title' => 'General', 'message' => $message]);
        $saved = true;
    }
}
require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <p class="eyebrow reveal">Contact</p>
    <h1 class="page-title reveal">Let's talk about your project</h1>
    <p class="page-sub reveal">Call, WhatsApp or send the form — we reply within one business day.</p>
  </div>
</section>

<section class="section">
  <div class="container contact-grid">
    <div class="reveal">
      <div class="contact-cards">
        <div class="contact-card">
          <h3>Call us</h3>
          <a href="tel:<?= e(preg_replace('/[\s()-]/', '', setting('contact_phone'))) ?>"><?= e(setting('contact_phone')) ?></a>
        </div>
        <div class="contact-card">
          <h3>Email</h3>
          <a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a>
        </div>
        <div class="contact-card">
          <h3>WhatsApp</h3>
          <a href="<?= e(whatsapp_link('Hello ' . setting('site_name') . ', I have an enquiry.')) ?>" target="_blank" rel="noopener">Chat with us</a>
        </div>
        <div class="contact-card">
          <h3>Visit</h3>
          <p><?= e(setting('office_address')) ?></p>
        </div>
      </div>
      <?php if (trim((string)setting('google_maps_embed')) !== ''): ?>
      <div class="map-embed reveal"><?= setting('google_maps_embed') ?></div>
      <?php endif; ?>
    </div>

    <div class="reveal">
      <?php if ($saved): ?>
        <div class="alert alert-success" role="status">Thank you — your message has been received. We will get back to you shortly.</div>
      <?php else: ?>
        <?php if (isset($errors['email'])): ?><div class="alert alert-error"><?= e($errors['email']) ?></div><?php endif; ?>
        <form class="form-card" method="post" action="<?= e(url('contact.php')) ?>" novalidate>
          <?= csrf_field() ?>
          <input type="text" name="website" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
          <div class="form-row">
            <div class="form-field">
              <label for="cname">Name *</label>
              <input id="cname" name="name" type="text" required value="<?= e(post_str('name')) ?>">
              <?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
            </div>
            <div class="form-field">
              <label for="cphone">Phone</label>
              <input id="cphone" name="phone" type="tel" value="<?= e(post_str('phone')) ?>">
            </div>
          </div>
          <div class="form-row">
            <div class="form-field">
              <label for="cemail">Email *</label>
              <input id="cemail" name="email" type="email" required value="<?= e(post_str('email')) ?>">
            </div>
            <div class="form-field">
              <label for="ccompany">Company</label>
              <input id="ccompany" name="company" type="text" value="<?= e(post_str('company')) ?>">
            </div>
          </div>
          <div class="form-field">
            <label for="cmessage">Message *</label>
            <textarea id="cmessage" name="message" rows="5" required><?= e(post_str('message')) ?></textarea>
            <?php if (isset($errors['message'])): ?><p class="field-error"><?= e($errors['message']) ?></p><?php endif; ?>
          </div>
          <button class="btn btn-primary" type="submit">Send message</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
