<?php
/**
 * Central configuration. Edit these values after uploading to hosting.
 * Keep this file outside any web-readable listing; the root .htaccess
 * denies direct access to /config.
 */
declare(strict_types=1);

// ---- Database -------------------------------------------------------------
define('DB_HOST', 'localhost');
define('DB_NAME', 'tulsi_fabrication');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_CHARSET', 'utf8mb4');

// ---- Environment ----------------------------------------------------------
// Set to false in production: hides errors from visitors and logs them instead.
define('APP_DEBUG', false);

// ---- Paths ----------------------------------------------------------------
define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_DIR', APP_ROOT . '/uploads');

// ---- Base URL -------------------------------------------------------------
// Auto-detected from the request; override here if behind a proxy or CDN,
// e.g. define('BASE_URL_OVERRIDE', 'https://tulsifabrication.com');
define('BASE_URL_OVERRIDE', '');

// ---- Uploads --------------------------------------------------------------
define('UPLOAD_MAX_BYTES', 4 * 1024 * 1024); // 4 MB per image
define('UPLOAD_ALLOWED_MIME', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);

// ---- Security -------------------------------------------------------------
// Login lockout: N failed attempts locks the account for N minutes.
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCK_MINUTES', 15);
