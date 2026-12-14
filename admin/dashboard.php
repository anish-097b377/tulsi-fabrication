<?php
/**
 * Admin dashboard: live counters from the database (never hardcoded),
 * recent leads/messages, a 14-day lead sparkline and lead-status breakdown.
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/lead-capture.php';
require_login();
enforce_password_change();

$adminPage = 'dashboard';
$adminTitle = 'Dashboard';

$stats = [
    'products_total'    => (int)db_val("SELECT COUNT(*) FROM products WHERE deleted_at IS NULL"),
    'products_pub'      => (int)db_val("SELECT COUNT(*) FROM products WHERE status = 'published' AND deleted_at IS NULL"),
    'services_total'    => (int)db_val("SELECT COUNT(*) FROM services WHERE deleted_at IS NULL"),
    'projects_total'    => (int)db_val("SELECT COUNT(*) FROM projects WHERE deleted_at IS NULL"),
    'enquiries_total'   => (int)db_val("SELECT COUNT(*) FROM contact_messages WHERE deleted_at IS NULL"),
    'enquiries_unread'  => (int)db_val("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0 AND deleted_at IS NULL"),
    'leads_total'       => (int)db_val("SELECT COUNT(*) FROM leads WHERE deleted_at IS NULL"),
    'leads_new'         => (int)db_val("SELECT COUNT(*) FROM leads WHERE status = 'new' AND deleted_at IS NULL"),
    'leads_today'       => (int)db_val("SELECT COUNT(*) FROM leads WHERE created_at >= CURDATE() AND deleted_at IS NULL"),
    'leads_month'       => (int)db_val("SELECT COUNT(*) FROM leads WHERE created_at >= DATE_FORMAT(NOW(), '%Y-%m-01') AND deleted_at IS NULL"),
    'leads_converted'   => (int)db_val("SELECT COUNT(*) FROM leads WHERE status = 'converted' AND deleted_at IS NULL"),
];

$statusCounts = [];
foreach (db_all("SELECT status, COUNT(*) AS n FROM leads WHERE deleted_at IS NULL GROUP BY status") as $row) {
    $statusCounts[$row['status']] = (int)$row['n'];
}

// Last 14 days of leads for the sparkline
$daily = [];
foreach (db_all("SELECT DATE(created_at) AS d, COUNT(*) AS n FROM leads
                 WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) AND deleted_at IS NULL
                 GROUP BY DATE(created_at)") as $row) {
    $daily[$row['d']] = (int)$row['n'];
}
$sparkline = [];
for ($i = 13; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $sparkline[] = ['day' => $day, 'count' => $daily[$day] ?? 0];
}
$sparkMax = max(1, max(array_column($sparkline, 'count')));

$recentLeads = db_all("SELECT * FROM leads WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT 6");
$recentMessages = db_all("SELECT * FROM contact_messages WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT 5");
$topProducts = db_all(
    "SELECT reference_title, COUNT(*) AS n FROM leads
     WHERE reference_type = 'product' AND deleted_at IS NULL AND reference_title IS NOT NULL
     GROUP BY reference_title ORDER BY n DESC LIMIT 5"
);

require __DIR__ . '/includes/header.php';
?>

<div class="stat-grid">
  <a class="stat-card" href="<?= e(url('admin/products/index.php')) ?>">
    <span class="stat-num"><?= $stats['products_total'] ?></span>
    <span class="stat-label">Products</span>
    <span class="stat-sub"><?= $stats['products_pub'] ?> published</span>
  </a>
  <a class="stat-card" href="<?= e(url('admin/services/index.php')) ?>">
    <span class="stat-num"><?= $stats['services_total'] ?></span>
    <span class="stat-label">Services</span>
  </a>
  <a class="stat-card" href="<?= e(url('admin/projects/index.php')) ?>">
    <span class="stat-num"><?= $stats['projects_total'] ?></span>
    <span class="stat-label">Projects</span>
  </a>
  <a class="stat-card" href="<?= e(url('admin/leads/index.php')) ?>">
    <span class="stat-num"><?= $stats['leads_total'] ?></span>
    <span class="stat-label">Total leads</span>
    <span class="stat-sub"><?= $stats['leads_new'] ?> new</span>
  </a>
  <a class="stat-card" href="<?= e(url('admin/messages/index.php')) ?>">
    <span class="stat-num"><?= $stats['enquiries_total'] ?></span>
    <span class="stat-label">Contact messages</span>
    <span class="stat-sub"><?= $stats['enquiries_unread'] ?> unread</span>
  </a>
  <a class="stat-card" href="<?= e(url('admin/leads/index.php?status=converted')) ?>">
    <span class="stat-num"><?= $stats['leads_converted'] ?></span>
    <span class="stat-label">Converted</span>
  </a>
</div>

<div class="panel-grid">
  <div class="panel">
    <div class="panel-head"><h2>Leads — last 14 days</h2></div>
    <div class="panel-body">
      <div class="sparkline" aria-hidden="true">
        <?php foreach ($sparkline as $d): ?>
          <span class="spark-bar" style="height: <?= max(4, (int)(100 * $d['count'] / $sparkMax)) ?>%" title="<?= e($d['day']) ?>: <?= $d['count'] ?>"></span>
        <?php endforeach; ?>
      </div>
      <p class="stat-sub" style="margin-top:10px">
        Today: <strong><?= $stats['leads_today'] ?></strong> · This month: <strong><?= $stats['leads_month'] ?></strong>
      </p>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head"><h2>Lead pipeline</h2></div>
    <div class="panel-body pipeline">
      <?php foreach (LEAD_STATUS_LABELS as $key => $label): if ($key === 'archived') continue; ?>
      <a class="pipeline-row" href="<?= e(url('admin/leads/index.php?status=' . $key)) ?>">
        <span class="status-badge status-<?= e($key) ?>"><?= e($label) ?></span>
        <strong><?= $statusCounts[$key] ?? 0 ?></strong>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<div class="panel-grid">
  <div class="panel">
    <div class="panel-head"><h2>Recent leads</h2><a class="text-link" href="<?= e(url('admin/leads/index.php')) ?>">All leads</a></div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Name</th><th>Source</th><th>Status</th><th>Received</th></tr></thead>
        <tbody>
          <?php foreach ($recentLeads as $l): ?>
          <tr>
            <td><a href="<?= e(url('admin/leads/view.php?id=' . (int)$l['id'])) ?>"><?= e($l['name']) ?></a></td>
            <td><span class="source-tag"><?= e(str_replace('_', ' ', $l['source'])) ?></span></td>
            <td><span class="status-badge status-<?= e($l['status']) ?>"><?= e(LEAD_STATUS_LABELS[$l['status']] ?? $l['status']) ?></span></td>
            <td><?= e(time_ago($l['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$recentLeads): ?><tr><td colspan="4" class="table-empty">No leads yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head"><h2>Recent messages</h2><a class="text-link" href="<?= e(url('admin/messages/index.php')) ?>">All messages</a></div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>From</th><th>Message</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($recentMessages as $m): ?>
          <tr>
            <td><a href="<?= e(url('admin/messages/view.php?id=' . (int)$m['id'])) ?>"><?= e($m['name']) ?></a></td>
            <td><?= e(mb_substr((string)$m['message'], 0, 60)) ?>…</td>
            <td><?= $m['is_read'] ? '<span class="status-badge status-contacted">Read</span>' : '<span class="status-badge status-new">Unread</span>' ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$recentMessages): ?><tr><td colspan="3" class="table-empty">No messages yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if ($topProducts): ?>
<div class="panel">
  <div class="panel-head"><h2>Most enquired products</h2></div>
  <div class="panel-body">
    <?php foreach ($topProducts as $tp): ?>
    <div class="pipeline-row">
      <span><?= e($tp['reference_title']) ?></span><strong><?= (int)$tp['n'] ?></strong>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
