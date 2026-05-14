<?php
// admin/delete_user.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ================= SECURITY =================

// Only admin can access
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: users.php");
    exit();
}

// CSRF Protection
if (
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $_SESSION['error'] = "Invalid security token.";
    header("Location: users.php");
    exit();
}

// Validate user ID
if (!isset($_POST['user_id']) || !is_numeric($_POST['user_id'])) {
    $_SESSION['error'] = "Invalid user ID.";
    header("Location: users.php");
    exit();
}

$user_id = intval($_POST['user_id']);
$current_admin_id = intval($_SESSION['user_id']);

// ================= PREVENT SELF DELETE =================

if ($user_id === $current_admin_id) {

    $_SESSION['error'] = "You cannot delete your own account.";

    header("Location: users.php");
    exit();
}

// ================= CHECK USER EXISTS =================

$check = $conn->prepare("
    SELECT
        id,
        name,
        email,
        user_type
    FROM users
    WHERE id = ?
    LIMIT 1
");

$check->bind_param("i", $user_id);
$check->execute();

$result = $check->get_result();

if ($result->num_rows === 0) {

    $_SESSION['error'] = "User not found.";

    header("Location: users.php");
    exit();
}

$user = $result->fetch_assoc();

$target_name  = $user['name'];
$target_email = $user['email'];
$target_role  = $user['user_type'];

$check->close();

// ================= OPTIONAL ROLE PROTECTION =================

// Prevent deleting main super admin
// Uncomment if needed

/*
if ($target_role === 'super_admin') {

    $_SESSION['error'] = "Super Admin cannot be deleted.";

    header("Location: users.php");
    exit();
}
*/

// ================= CHECK RELATED RECORDS =================

// Check if customer has orders

$orderCheck = $conn->prepare("
    SELECT id
    FROM orders
    WHERE user_id = ?
    LIMIT 1
");

$orderCheck->bind_param("i", $user_id);
$orderCheck->execute();

$orderResult = $orderCheck->get_result();

if ($orderResult->num_rows > 0) {

    $_SESSION['error'] = "Cannot delete user with existing orders.";

    header("Location: users.php");
    exit();
}

$orderCheck->close();

// ================= DELETE USER =================

$delete = $conn->prepare("
    DELETE FROM users
    WHERE id = ?
");

$delete->bind_param("i", $user_id);

if ($delete->execute()) {

    // ================= ACTIVITY LOGGING =================
    // Optional future audit table support

    /*
    $admin_id = $_SESSION['user_id'];

    $log = $conn->prepare("
        INSERT INTO activity_logs
        (admin_id, action, target_id, created_at)
        VALUES (?, ?, ?, NOW())
    ");

    $action = 'Deleted user';

    $log->bind_param("isi", $admin_id, $action, $user_id);
    $log->execute();
    */

    $_SESSION['success'] =
        "User deleted successfully: " .
        htmlspecialchars($target_name);

} else {

    $_SESSION['error'] = "Failed to delete user.";
}

$delete->close();

// ================= REDIRECT =================

header("Location: users.php");
exit();

?>