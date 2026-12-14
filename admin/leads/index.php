<?php
/**
 * Leads module: searchable, filterable list with status pipeline,
 * date/source filters, pagination and CSV export hook.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/lead-capture.php';
require_login();
enforce_password_change();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete' && $id > 0) {
        db()->prepare('UPDATE leads SET deleted_at = NOW() WHERE id = ?')->execute([$id]);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Lead deleted.'];
    }
    if ($action === 'archive' && $id > 0) {
        db()->prepare("UPDATE leads SET status = 'archived' WHERE id = ?")->execute([$id]);
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Lead archived.'];
    }
    redirect('admin/leads/index.php?' . http_build_query(array_filter([
        'status' => $_GET['status'] ?? '', 'source' => $_GET['source'] ?? '',
        'from' => $_GET['from'] ?? '', 'to' => $_GET['to'] ?? '', 'q' => $_GET['q'] ?? '',
    ])));
}

$adminPage = 'leads';
$adminTitle = 'Leads';

$status = array_key_exists($_GET['status'] ?? '', LEAD_STATUS_LABELS) ? $_GET['status'] : '';
$source = in_array($_GET['source'] ?? '', LEAD_SOURCES, true) ? $_GET['source'] : '';
$from = ($_GET['from'] ?? '') !== '' && valid_date($_GET['from']) ? $_GET['from'] : '';
$to = ($_GET['to'] ?? '') !== '' && valid_date($_GET['to']) ? $_GET['to'] : '';
$q = trim((string)($_GET['q'] ?? ''));

$where = ['deleted_at IS NULL'];
$params = [];
if ($status !== '') { $where[] = 'status = ?'; $params[] = $status; }
if ($source !== '') { $where[] = 'source = ?'; $params[] = $source; }
if ($from !== '') { $where[] = 'created_at >= ?'; $params[] = $from . ' 00:00:00'; }
if ($to !== '') { $where[] = 'created_at <= ?'; $params[] = $to . ' 23:59:59'; }
if ($q !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ? OR reference_title LIKE ?)';
    array_push($params, "%{$q}%", "%{$q}%", "%{$q}%", "%{$q}%");
}
$whereSql = implode(' AND ', $where);

$total = (int)db_val("SELECT COUNT(*) FROM leads WHERE {$whereSql}", $params);
$pager = paginate($total, 20);
$leads = db_all(
    "SELECT * FROM leads WHERE {$whereSql} ORDER BY created_at DESC
     LIMIT {$pager['per_page']} OFFSET {$pager['offset']}",
    $params
);

$pipeline = [];
foreach (db_all("SELECT status, COUNT(*) AS n FROM leads WHERE deleted_at IS NULL GROUP BY status") as $row) {
    $pipeline[$row['status']] = (int)$row['n'];
}
$todayCount = (int)db_val("SELECT COUNT(*) FROM leads WHERE created_at >= CURDATE() AND deleted_at IS NULL");
$monthCount = (int)db_val("SELECT COUNT(*) FROM leads WHERE created_at >= DATE_FORMAT(NOW(), '%Y-%m-01') AND deleted_at IS NULL");

$exportQs = http_build_query(array_filter(['status' => $status, 'source' => $source, 'from' => $from, 'to' => $to, 'q' => $q]));
require __DIR__ . '/../includes/header.php';
?>

<div class="stat-grid stat-grid-sm">
  <div class="stat-card"><span class="stat-num"><?= $total ?></span><span class="stat-label">Matching leads</span></div>
  <a class="stat-card" href="<?= e(url('admin/leads/index.php?status=new')) ?>"><span class="stat-num"><?= $pipeline['new'] ?? 0 ?></span><span class="stat-label">New</span></a>
  <a class="stat-card" href="<?= e(url('admin/leads/index.php?status=in_progress')) ?>"><span class="stat-num"><?= $pipeline['in_progress'] ?? 0 ?></span><span class="stat-label">In progress</span></a>
  <a class="stat-card" href="<?= e(url('admin/leads/index.php?status=converted')) ?>"><span class="stat-num"><?= $pipeline['converted'] ?? 0 ?></span><span class="stat-label">Converted</span></a>
  <div class="stat-card"><span class="stat-num"><?= $todayCount ?></span><span class="stat-label">Today</span></div>
  <div class="stat-card"><span class="stat-num"><?= $monthCount ?></span><span class="stat-label">This month</span></div>
</div>

<div class="toolbar">
  <form class="toolbar-filters" method="get" action="<?= e(url('admin/leads/index.php')) ?>">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, email, phone…">
    <select name="status">
      <option value="">All statuses</option>
      <?php foreach (LEAD_STATUS_LABELS as $key => $label): ?>
      <option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="source">
      <option value="">All sources</option>
      <?php foreach (LEAD_SOURCES as $s): ?>
      <option value="<?= e($s) ?>" <?= $source === $s ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $s)) ?></option>
      <?php endforeach; ?>
    </select>
    <input type="date" name="from" value="<?= e($from) ?>" aria-label="From date">
    <input type="date" name="to" value="<?= e($to) ?>" aria-label="To date">
    <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
  </form>
  <a class="btn btn-primary" href="<?= e(url('admin/leads/export.php?' . $exportQs)) ?>">Export CSV</a>
</div>

<div class="panel">
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>ID</th><th>Name</th><th>Contact</th><th>Source</th><th>Regarding</th><th>Status</th><th>Received</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($leads as $l): ?>
        <tr>
          <td>#<?= (int)$l['id'] ?></td>
          <td><a href="<?= e(url('admin/leads/view.php?id=' . (int)$l['id'])) ?>"><?= e($l['name']) ?></a></td>
          <td class="cell-muted"><?= e($l['phone'] ?: $l['email'] ?: '—') ?></td>
          <td><span class="source-tag"><?= e(str_replace('_', ' ', $l['source'])) ?></span></td>
          <td><?= e($l['reference_title'] ?: 'General') ?></td>
          <td><span class="status-badge status-<?= e($l['status']) ?>"><?= e(LEAD_STATUS_LABELS[$l['status']] ?? $l['status']) ?></span></td>
          <td><?= e(time_ago($l['created_at'])) ?></td>
          <td class="row-actions">
            <a href="<?= e(url('admin/leads/view.php?id=' . (int)$l['id'])) ?>">Open</a>
            <form method="post" data-confirm="Archive this lead?">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="archive">
              <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
              <button type="submit">Archive</button>
            </form>
            <form method="post" data-confirm="Delete this lead?">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
              <button class="link-danger" type="submit">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$leads): ?><tr><td colspan="8" class="table-empty">No leads match these filters.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_pagination_links($pager['page'], (int)ceil($total / $pager['per_page']), 'admin/leads/index.php', array_filter(['status' => $status, 'source' => $source, 'from' => $from, 'to' => $to, 'q' => $q])); ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
