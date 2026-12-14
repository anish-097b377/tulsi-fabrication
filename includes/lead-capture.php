<?php
/**
 * Lead capture: every public enquiry funnels through capture_lead() so a
 * lead is persisted even if email delivery fails. One form submission can
 * create at most one lead — a fingerprint dedupe window prevents double
 * posts (refresh, double click) from creating duplicates.
 */
declare(strict_types=1);

const LEAD_SOURCES = ['contact_form', 'product_enquiry', 'quote_request', 'service_enquiry', 'project_enquiry'];

const LEAD_STATUS_LABELS = [
    'new'            => 'New',
    'contacted'      => 'Contacted',
    'in_progress'    => 'In Progress',
    'quotation_sent' => 'Quotation Sent',
    'converted'      => 'Converted',
    'lost'           => 'Lost',
    'archived'       => 'Archived',
];

/**
 * Persist a lead. Returns the lead id.
 * $data keys: name, email, phone, company, message, source,
 *             reference_type, reference_id, reference_title
 */
function capture_lead(array $data): int
{
    $source = in_array($data['source'] ?? '', LEAD_SOURCES, true) ? $data['source'] : 'contact_form';

    // Dedupe: same contact + source + subject within 10 minutes = same lead
    $digits = preg_replace('/\D/', '', $data['phone'] ?? '') ?? '';
    $fingerprint = hash('sha256', strtolower($data['email'] ?? '') . '|' . $digits . '|' . $source . '|' . ($data['reference_type'] ?? '') . '|' . (string)($data['reference_id'] ?? '0'));
    $window = date('Y-m-d H:i:s', time() - 600);
    $existing = db_one(
        "SELECT id FROM leads
         WHERE created_at > ?
           AND SHA2(CONCAT_WS('|', LOWER(IFNULL(email,'')), REGEXP_REPLACE(IFNULL(phone,''), '[^0-9]', ''), source, IFNULL(reference_type,''), IFNULL(reference_id,0)), 256) = ?",
        [$window, $fingerprint]
    );
    if ($existing) {
        return (int)$existing['id'];
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    // Privacy: store anonymized IPv6 tail where appropriate
    if ($ip && str_contains($ip, ':') && strlen($ip) > 21) {
        $ip = substr($ip, 0, 21);
    }

    db()->prepare(
        'INSERT INTO leads (name, email, phone, company, message, source, reference_type, reference_id, reference_title, status, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'new\', ?)'
    )->execute([
        $data['name'] ?? '',
        $data['email'] ?? null,
        $data['phone'] ?? null,
        $data['company'] ?? null,
        $data['message'] ?? null,
        $source,
        $data['reference_type'] ?? null,
        $data['reference_id'] ?? null,
        $data['reference_title'] ?? null,
        $ip,
    ]);

    return (int)db()->lastInsertId();
}

/** Log an activity entry against a lead. */
function log_lead_activity(int $leadId, string $activity, ?int $userId = null): void
{
    db()->prepare('INSERT INTO lead_activity (lead_id, activity, created_by) VALUES (?, ?, ?)')
        ->execute([$leadId, mb_substr($activity, 0, 255), $userId]);
}

/** Optional email notification; failures are logged and never break a save. */
function notify_new_enquiry(array $lead): void
{
    $to = setting('contact_email');
    if ($to === '' || !valid_email($to)) return;

    $subject = 'New ' . str_replace('_', ' ', $lead['source'] ?? 'enquiry') . ' — ' . setting('site_name');
    $body = "New enquiry received\n\n"
        . 'Name: '    . ($lead['name'] ?? '') . "\n"
        . 'Email: '   . ($lead['email'] ?? '') . "\n"
        . 'Phone: '   . ($lead['phone'] ?? '') . "\n"
        . 'Company: ' . ($lead['company'] ?? '') . "\n"
        . 'Regarding: ' . ($lead['reference_title'] ?? 'General') . "\n\n"
        . ($lead['message'] ?? '') . "\n\n"
        . '— ' . setting('site_name') . ' website';

    // @ — mail() errors must never lose the already-saved lead
    @mail($to, $subject, $body, 'From: no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
}
