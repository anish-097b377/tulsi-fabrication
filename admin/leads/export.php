<?php
/**
 * CSV export of leads, honouring the current filters. Streams directly;
 * no third-party library needed.
 */
declare(strict_types=1);
require_once __DIR__ . '/../../includes/init.php';
require_once __DIR__ . '/../../includes/lead-capture.php';
require_login();
enforce_password_change();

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

$rows = db_all('SELECT * FROM leads WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC', $params);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="leads-' . date('Y-m-d-His') . '.csv"');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM for Excel
fputcsv($out, ['ID', 'Name', 'Email', 'Phone', 'Company', 'Source', 'Regarding', 'Status', 'Message', 'Received']);

foreach ($rows as $r) {
    fputcsv($out, [
        $r['id'], $r['name'], $r['email'], $r['phone'], $r['company'],
        $r['source'], $r['reference_title'],
        LEAD_STATUS_LABELS[$r['status']] ?? $r['status'],
        $r['message'], $r['created_at'],
    ]);
}
fclose($out);
exit;
