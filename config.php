<?php
/**
 * =========================================
 * KAIMOSI ONLINE SHOP - SYSTEM CONFIG
 * =========================================
 * Author: Quantum Hydra Technologies Ltd
 * Environment: Development / Production
 */

// =========================================
// PREVENT MULTIPLE LOADS
// =========================================
if (defined('KAIMOSI_CONFIG_LOADED')) {
    return;
}

define('KAIMOSI_CONFIG_LOADED', true);

// =========================================
// APPLICATION SETTINGS
// =========================================
$site_name = "Kaimosi Online Shop";
$site_url  = "http://localhost/kaimosi-shop";
$currency  = "Ksh";
$timezone  = "Africa/Nairobi";

date_default_timezone_set($timezone);

// =========================================
// ENVIRONMENT SETTINGS
// =========================================
if (!defined('ENVIRONMENT')) {

    define('ENVIRONMENT', 'development');

    // FOR LIVE SERVER:
    // define('ENVIRONMENT', 'production');
}

// =========================================
// ERROR REPORTING
// =========================================
if (ENVIRONMENT === 'development') {

    error_reporting(E_ALL);
    ini_set('display_errors', 1);

} else {

    error_reporting(0);
    ini_set('display_errors', 0);

    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/logs/error.log');
}

// =========================================
// SESSION SECURITY
// =========================================
if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);

    // ENABLE ONLY ON HTTPS
    // ini_set('session.cookie_secure', 1);

    session_start();
}

// =========================================
// DATABASE SETTINGS
// =========================================
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "kaimosi_shop";

// =========================================
// DATABASE CONNECTION
// =========================================
$conn = new mysqli(
    $db_host,
    $db_user,
    $db_pass,
    $db_name
);

// =========================================
// DATABASE ERROR CHECK
// =========================================
if ($conn->connect_error) {

    if (ENVIRONMENT === 'development') {

        die(
            "Database connection failed: " .
            $conn->connect_error
        );

    } else {

        die("A database error occurred.");
    }
}

// =========================================
// DATABASE CHARACTER SET
// =========================================
$conn->set_charset("utf8mb4");

// =========================================
// SECURITY HEADERS
// =========================================
if (!headers_sent()) {

    header("X-Frame-Options: SAMEORIGIN");
    header("X-XSS-Protection: 1; mode=block");
    header("X-Content-Type-Options: nosniff");
}

// =========================================
// FILE UPLOAD SETTINGS
// =========================================
if (!defined('UPLOAD_DIR')) {

    define(
        'UPLOAD_DIR',
        __DIR__ . '/assets/images/'
    );
}

if (!defined('MAX_FILE_SIZE')) {

    define(
        'MAX_FILE_SIZE',
        2 * 1024 * 1024
    ); // 2MB
}

// =========================================
// ALLOWED IMAGE TYPES
// =========================================
$allowed_image_types = [
    'jpg',
    'jpeg',
    'png',
    'webp'
];

// =========================================
// ORDER STATUS CONSTANTS
// =========================================
if (!defined('ORDER_PENDING')) {
    define('ORDER_PENDING', 'Pending');
}

if (!defined('ORDER_PROCESSING')) {
    define('ORDER_PROCESSING', 'Processing');
}

if (!defined('ORDER_SHIPPED')) {
    define('ORDER_SHIPPED', 'Shipped');
}

if (!defined('ORDER_DELIVERED')) {
    define('ORDER_DELIVERED', 'Delivered');
}

// =========================================
// CSRF TOKEN GENERATION
// =========================================
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] = bin2hex(
        random_bytes(32)
    );
}

?>