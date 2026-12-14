<?php
/**
 * Shared helpers: output escaping, settings cache, formatting, redirects.
 */
declare(strict_types=1);

/** Escape every piece of dynamic output with this — never echo raw data. */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an absolute URL from a project-relative path. */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * Settings with a per-request cache. One query the first time a page needs
 * settings; every later call is free.
 */
function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (db_all('SELECT setting_key, setting_value FROM settings') as $row) {
            $cache[$row['setting_key']] = (string)$row['setting_value'];
        }
    }
    return $cache[$key] ?? $default;
}

/** All settings as key => value (admin settings form). */
function settings_all(): array
{
    $out = [];
    foreach (db_all('SELECT setting_key, setting_value FROM settings') as $row) {
        $out[$row['setting_key']] = (string)$row['setting_value'];
    }
    return $out;
}

/** Upsert a settings key. */
function setting_save(string $key, string $value): void
{
    db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
                   ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)')
        ->execute([$key, $value]);
}

/** Human "time ago" for admin lists. */
function time_ago(?string $datetime): string
{
    if (!$datetime) return '—';
    $ts = strtotime($datetime);
    $diff = time() - $ts;
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff / 60) . ' min ago';
    if ($diff < 86400)  return floor($diff / 3600) . ' hr ago';
    if ($diff < 2592000) return floor($diff / 86400) . ' days ago';
    return date('d M Y', $ts);
}

/** Format a datetime for admin display. */
function fmt_datetime(?string $datetime): string
{
    return $datetime ? date('d M Y, h:i A', strtotime($datetime)) : '—';
}

/** Format a date for public display. */
function fmt_date(?string $date): string
{
    return $date ? date('d M Y', strtotime($date)) : '';
}

/** Product price display: amount or "Request a Quote". */
function price_label(?array $product): string
{
    if (!empty($product['price_on_request']) || $product['price'] === null) {
        return 'Price on request';
    }
    return '₹' . number_format((float)$product['price'], 2);
}

/** Redirect and stop. */
function redirect(string $path): never
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

/** 404 with the custom error page. */
function not_found(): never
{
    http_response_code(404);
    require APP_ROOT . '/404.php';
    exit;
}

/** WhatsApp deep link (number stored without + or spaces). */
function whatsapp_link(string $text = ''): string
{
    $num = preg_replace('/\D+/', '', setting('whatsapp_number'));
    $q = $text !== '' ? '?text=' . rawurlencode($text) : '';
    return 'https://wa.me/' . $num . $q;
}

/** Logo <img> or styled site-name fallback. */
function site_logo_html(): string
{
    $logo = setting('logo');
    if ($logo !== '' && is_file(UPLOAD_DIR . '/' . $logo)) {
        return '<img class="site-logo" src="' . e(url('uploads/' . $logo)) . '" alt="' . e(setting('site_name')) . ' logo">';
    }
    return '<span class="site-logo-text">' . e(setting('site_name')) . '</span>';
}

/** Image URL for a stored upload (or the shared placeholder). */
function image_url(?string $file, string $subdir = ''): string
{
    if ($file !== '' && is_file(UPLOAD_DIR . '/' . ltrim($subdir . '/', '/') . $file)) {
        return url('uploads/' . ($subdir !== '' ? $subdir . '/' : '') . $file);
    }
    return url('assets/images/placeholder.svg');
}
