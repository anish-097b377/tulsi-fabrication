<?php
/**
 * Single bootstrap for every request: error handling, session hardening,
 * config, database and helper loading. Public and admin pages both
 * include this once — never open their own session or connection.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

// ---- Error handling: never leak paths/SQL to visitors ---------------------
if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL & ~E_DEPRECATED);
}

// ---- Hardened session cookie (set before session_start) -------------------
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $https,          // cookie only over HTTPS when available
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_name('tulsisess');
    session_start();
}

// ---- Base URL helper constant ---------------------------------------------
if (BASE_URL_OVERRIDE !== '') {
    define('BASE_URL', rtrim(BASE_URL_OVERRIDE, '/'));
} else {
    $scheme = $https ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // Directory of the project root relative to the document root
    $docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    $base    = str_replace($docRoot, '', str_replace('\\', '/', APP_ROOT));
    define('BASE_URL', $scheme . '://' . $host . ($base === APP_ROOT ? '' : $base));
}

// ---- Library loading (db first; others may use it) -------------------------
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/slug.php';
require_once __DIR__ . '/upload.php';
require_once __DIR__ . '/pagination.php';
require_once __DIR__ . '/auth.php';
