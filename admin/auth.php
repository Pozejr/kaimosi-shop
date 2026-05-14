<?php
// admin/auth.php



include("../config.php");

// ================= ADMIN AUTH CHECK =================

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['user_type']) ||
    $_SESSION['user_type'] !== 'admin'
) {

    $_SESSION['error'] = "Please login as admin.";

    header("Location: login.php");
    exit();
}

// ================= OPTIONAL: FETCH ADMIN INFO =================

$admin_id = intval($_SESSION['user_id']);

$stmt = $conn->prepare("
    SELECT id, name, email
    FROM users
    WHERE id = ?
    AND user_type = 'admin'
    LIMIT 1
");

$stmt->bind_param("i", $admin_id);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {

    session_unset();
    session_destroy();

    header("Location: login.php");
    exit();
}

$admin = $result->fetch_assoc();
?>