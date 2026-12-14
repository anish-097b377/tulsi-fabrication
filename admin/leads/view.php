<?php
/**
 * Lead detail: full enquiry, status updates (with activity history),
 * internal notes, and quick contact links.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/lead-capture.php';
require_login();
enforce_password_change();

$id = (int)($_GET['id'] ?? 0);
$lead = db_one('SELECT * FROM leads WHERE id = ? AND deleted_at IS NULL', [$id]);
if (!$lead) not_found();

$userId = (int)current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'status') {
        $newStatus = $_POST['status'] ?? '';
        if (array_key_exists($newStatus, LEAD_STATUS_LABELS)) {
            db()->prepare('UPDATE leads SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
            log_lead_activity($id, 'Status changed to ' . LEAD_STATUS_LABELS[$newStatus], $userId);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Lead status updated.'];
        }
        redirect('admin/leads/view.php?id=' . $id);
    }

    if ($action === 'note') {
        $note = post_str('note', 5000);
        if ($note !== '') {
            db()->prepare('INSERT INTO lead_notes (lead_id, note, created_by) VALUES (?, ?, ?)')->execute([$id, $note, $userId]);
            log_lead_activity($id, 'Note added', $userId);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Note added.'];
        }
        redirect('admin/leads/view.php?id=' . $id);
    }
}

$notes = db_all(
    'SELECT ln.*, u.name AS author FROM lead_notes ln
     LEFT JOIN users u ON u.id = ln.created_by
     WHERE ln.lead_id = ? ORDER BY ln.created_at DESC',
    [$id]
);
$activity = db_all('SELECT * FROM lead_activity WHERE lead_id = ? ORDER BY created_at DESC LIMIT 20', [$id]);

// Source breakdown for this lead's reference type
$adminPage = 'leads';
$adminTitle = 'Lead #' . $lead['id'];
require __DIR__ . '/../includes/header.php';
?>
<div class="toolbar">
  <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/leads/index.php')) ?>">&larr; All leads</a>
</div>

<div class="form-columns">
  <div class="panel">
    <div class="panel-head"><h2>Enquiry details</h2>
      <span class="status-badge status-<?= e($lead['status']) ?>"><?= e(LEAD_STATUS_LABELS[$lead['status']] ?? $lead['status']) ?></span>
    </div>
    <div class="panel-body">
      <dl class="detail-list">
        <div><dt>Name</dt><dd><?= e($lead['name']) ?></dd></div>
        <div><dt>Email</dt><dd><?= $lead['email'] ? '<a href="mailto:' . e($lead['email']) . '">' . e($lead['email']) . '</a>' : '—' ?></dd></div>
        <div><dt>Phone</dt><dd><?= $lead['phone'] ? '<a href="tel:' . e(preg_replace('/[\s()-]/', '', $lead['phone'])) . '">' . e($lead['phone']) . '</a>' : '—' ?></dd></div>
        <div><dt>Company</dt><dd><?= e($lead['company'] ?: '—') ?></dd></div>
        <div><dt>Source</dt><dd><span class="source-tag"><?= e(str_replace('_', ' ', $lead['source'])) ?></span></dd></div>
        <div><dt>Regarding</dt><dd><?= e($lead['reference_title'] ?: 'General enquiry') ?></dd></div>
        <div><dt>Received</dt><dd><?= e(fmt_datetime($lead['created_at'])) ?></dd></div>
        <div><dt>IP</dt><dd class="cell-muted"><?= e($lead['ip_address'] ?: '—') ?></dd></div>
      </dl>
      <h3 class="sub-heading">Message</h3>
      <p class="lead-message"><?= nl2br(e($lead['message'] ?: '—')) ?></p>

      <h3 class="sub-heading">Update status</h3>
      <form method="post" class="inline-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="status">
        <select name="status">
          <?php foreach (LEAD_STATUS_LABELS as $key => $label): ?>
          <option value="<?= e($key) ?>" <?= $lead['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-primary btn-sm" type="submit">Update</button>
      </form>
    </div>
  </div>

  <div class="panel">
    <div class="panel-head"><h2>Internal notes</h2></div>
    <div class="panel-body">
      <form method="post" class="note-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="note">
        <div class="form-field">
          <label for="note">Add a note (internal only)</label>
          <textarea id="note" name="note" rows="3" required></textarea>
        </div>
        <button class="btn btn-primary btn-sm" type="submit">Add note</button>
      </form>

      <?php foreach ($notes as $n): ?>
      <div class="note">
        <p><?= nl2br(e($n['note'])) ?></p>
        <span class="note-meta"><?= e($n['author'] ?? 'System') ?> · <?= e(time_ago($n['created_at'])) ?></span>
      </div>
      <?php endforeach; ?>
      <?php if (!$notes): ?><p class="table-empty">No notes yet.</p><?php endif; ?>

      <h3 class="sub-heading">History</h3>
      <ul class="activity-list">
        <?php foreach ($activity as $a): ?>
        <li><?= e($a['activity']) ?> <span class="cell-muted">· <?= e(time_ago($a['created_at'])) ?></span></li>
        <?php endforeach; ?>
        <?php if (!$activity): ?><li>Lead created · <?= e(time_ago($lead['created_at'])) ?></li><?php endif; ?>
      </ul>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
