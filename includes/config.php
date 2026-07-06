<?php
/**
 * Yatta Municipality – System Configuration
 */

// ── Error reporting (set to 0 in production) ─────────────────────────────────
ini_set('display_errors', 0);
error_reporting(E_ALL);

// ── Database ──────────────────────────────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_NAME',    'yatta_municipality');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

// ── Paths & URLs ──────────────────────────────────────────────────────────────
define('ROOT_PATH',    dirname(__DIR__));
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('UPLOAD_PATH',   ROOT_PATH . '/uploads');
define('SITE_URL',      'http://localhost/yatta-municipality');
define('ADMIN_URL',     SITE_URL . '/admin');
define('ASSETS_URL',    SITE_URL . '/assets');

// ── Application ───────────────────────────────────────────────────────────────
define('SITE_NAME',     'نظام شكاوى بلدية يطا');
define('ITEMS_PER_PAGE', 20);
define('CSRF_TOKEN_NAME', '_csrf_token');

// ── Session ───────────────────────────────────────────────────────────────────
define('SESSION_NAME',     'yatta_sess');
define('SESSION_LIFETIME', 7200); // 2 hours in seconds

// ── Timezone ──────────────────────────────────────────────────────────────────
date_default_timezone_set('Asia/Jerusalem');

// ── Start session (once) ──────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => false,   // set true when using HTTPS
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// ── Auto-load core helpers ────────────────────────────────────────────────────
require_once INCLUDES_PATH . '/database.php';
require_once INCLUDES_PATH . '/functions.php';
require_once INCLUDES_PATH . '/auth.php';
