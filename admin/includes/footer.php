<?php declare(strict_types=1); ?>
    </div>
    <footer class="admin-footer"><?= e(setting('site_name')) ?> admin panel</footer>
  </div>
</div>
<div class="flash-area">
  <?php if (!empty($_SESSION['flash'])): ?>
    <div class="flash flash-<?= e($_SESSION['flash']['type']) ?>" role="status"><?= e($_SESSION['flash']['message']) ?></div>
    <?php unset($_SESSION['flash']); ?>
  <?php endif; ?>
</div>
<script src="<?= e(url('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
