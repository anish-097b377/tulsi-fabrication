<?php declare(strict_types=1); ?>
</main>

<footer class="site-footer">
  <div class="container footer-grid">
    <div class="footer-brand">
      <a class="brand" href="<?= e(url('index.php')) ?>"><?= site_logo_html() ?></a>
      <p><?= e(setting('footer_about')) ?></p>
    </div>
    <div class="footer-col">
      <h4>Company</h4>
      <a href="<?= e(url('about.php')) ?>">About Us</a>
      <a href="<?= e(url('projects.php')) ?>">Projects</a>
      <a href="<?= e(url('contact.php')) ?>">Contact</a>
    </div>
    <div class="footer-col">
      <h4>What we do</h4>
      <a href="<?= e(url('products.php')) ?>">Products</a>
      <a href="<?= e(url('services.php')) ?>">Services</a>
      <a href="<?= e(whatsapp_link('Hello ' . setting('site_name') . ', I have an enquiry.')) ?>" target="_blank" rel="noopener">WhatsApp us</a>
    </div>
    <div class="footer-col">
      <h4>Reach us</h4>
      <a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a>
      <a href="tel:<?= e(preg_replace('/[\s()-]/', '', setting('contact_phone'))) ?>"><?= e(setting('contact_phone')) ?></a>
      <p class="footer-address"><?= e(setting('office_address')) ?></p>
      <?php $socials = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'twitter' => 'X (Twitter)'];
      $links = array_filter(array_map(fn($k) => setting('social_' . $k), array_keys($socials)));
      if ($links): ?>
      <div class="footer-social">
        <?php foreach ($socials as $key => $label): if (setting('social_' . $key) === '') continue; ?>
        <a href="<?= e(setting('social_' . $key)) ?>" target="_blank" rel="noopener"><?= e($label) ?></a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="container footer-bottom">
    <p><?= e(str_replace('{year}', (string)date('Y'), setting('footer_copyright'))) ?></p>
  </div>
</footer>

<a class="whatsapp-float" href="<?= e(whatsapp_link('Hello ' . setting('site_name') . ', I would like to enquire about your services.')) ?>"
   target="_blank" rel="noopener" aria-label="Chat on WhatsApp">
  <svg viewBox="0 0 24 24" width="26" height="26" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.3 14.1c-.2.6-1.2 1.2-1.7 1.2-.4.1-1 .1-1.6-.1a13 13 0 0 1-5.8-5c-.4-.7-.7-1.5-.7-2.2 0-.8.4-1.4.7-1.7.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .6l-.4.6-.3.4c0 .2 0 .3.1.5.5.9 1.4 1.8 2.4 2.3.2.1.4.1.5 0l.7-.8c.2-.2.4-.2.6-.1l1.9.9c.2.1.4.2.4.4 0 0 0 .5-.3 1.1Z"/></svg>
</a>

<script src="<?= e(url('assets/js/main.js')) ?>" defer></script>
</body>
</html>
