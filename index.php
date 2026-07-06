<?php
/**
 * Yatta Municipality – Entry Point
 * Redirects to admin dashboard or login.
 */
require_once __DIR__ . '/includes/config.php';

if (is_logged_in()) {
    header('Location: ' . ADMIN_URL . '/dashboard.php');
} else {
    header('Location: ' . ADMIN_URL . '/login.php');
}
exit;
