<?php
/**
 * Unique, URL-safe slug generation with collision handling.
 */
declare(strict_types=1);

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? substr($text, 0, 180) : 'item-' . random_int(1000, 9999);
}

/**
 * Make a slug unique against a table (slug column), excluding a record id.
 * $table must be an internal, hardcoded table name — never user input.
 */
function unique_slug(string $text, string $table, int $excludeId = 0): string
{
    $allowed = ['products', 'categories', 'services', 'projects', 'pages'];
    if (!in_array($table, $allowed, true)) {
        throw new InvalidArgumentException('Unknown table for slug generation.');
    }
    $base = slugify($text);
    $slug = $base;
    $i = 2;
    while (true) {
        $sql = "SELECT COUNT(*) FROM `$table` WHERE slug = ? AND deleted_at IS NULL";
        $params = [$slug];
        if ($excludeId > 0) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }
        if ((int)db_val($sql, $params) === 0) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
    }
}
