<?php
// customer/logout.php

session_start();

require_once "../config.php";

// ================= SECURITY HEADERS =================

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

header("Pragma: no-cache");

header("Expires: Sat, 01 Jan 2000 00:00:00 GMT");

// ================= UPDATE LOGIN LOG =================

if (isset($_SESSION['login_log_id'])) {

    $log_id =
        intval($_SESSION['login_log_id']);

    $stmt = $conn->prepare("
        UPDATE login_logs
        SET
            logout_time = NOW(),
            status = 'offline'
        WHERE id = ?
    ");

    if ($stmt) {

        $stmt->bind_param(
            "i",
            $log_id
        );

        $stmt->execute();

        $stmt->close();
    }
}

// ================= OPTIONAL ACTIVITY LOG =================

if (isset($_SESSION['user_id'])) {

    $user_id =
        intval($_SESSION['user_id']);

    /*
    $action = "Customer Logged Out";

    $log = $conn->prepare("
        INSERT INTO activity_logs
        (
            user_id,
            action,
            created_at
        )
        VALUES (?, ?, NOW())
    ");

    $log->bind_param(
        "is",
        $user_id,
        $action
    );

    $log->execute();

    $log->close();
    */
}

// ================= CLEAR SESSION =================

// Unset all session variables
$_SESSION = [];

// Destroy session cookie
if (ini_get("session.use_cookies")) {

    $params =
        session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Remove remember-me cookie
if (isset($_COOKIE['customer_email'])) {

    setcookie(
        "customer_email",
        "",
        time() - 3600,
        "/"
    );
}

// Destroy session
session_unset();

session_destroy();

// ================= REDIRECT =================

header("Location: login.php?logout=success");

exit;
?>