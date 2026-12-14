<?php
/**
 * Server-side input validation. Every form funnels values through these
 * before touching the database.
 */
declare(strict_types=1);

/** Trim a POST string; null becomes ''. */
function post_str(string $key, int $maxLen = 65535): string
{
    $v = trim((string)($_POST[$key] ?? ''));
    return mb_substr($v, 0, $maxLen);
}

/** Validate an email address. */
function valid_email(string $email): bool
{
    return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/** Validate a phone: 7–15 digits after removing spaces, +, -, (). */
function valid_phone(string $phone): bool
{
    $digits = preg_replace('/[\s()+-]/', '', $phone);
    return $digits !== null && strlen($digits) >= 7 && strlen($digits) <= 15 && ctype_digit($digits);
}

/** Validate a date in Y-m-d. */
function valid_date(string $date): bool
{
    if ($date === '') return true; // optional field
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

/** Basic spam heuristic: honeypot filled, or body stuffed with links. */
function looks_like_spam(string $message, string $honeypot): bool
{
    if (trim($honeypot) !== '') return true;
    if (preg_match_all('/https?:\/\//i', $message, $m) >= 4) return true;
    return false;
}

/** Collect a leading set of validation errors into one array. */
function validate_required(array $fields): array
{
    $errors = [];
    foreach ($fields as $key => $label) {
        if (trim((string)($_POST[$key] ?? '')) === '') {
            $errors[$key] = $label . ' is required.';
        }
    }
    return $errors;
}
