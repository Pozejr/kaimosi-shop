<?php
// staff/auth.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include_once("../config.php");
include_once("../functions.php");

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
    header("Location: login.php");
    exit;
}

// Check if user is staff
if ($_SESSION['user_type'] !== 'staff') {
    session_destroy();
    header("Location: login.php?error=Unauthorized+Access");
    exit;
}

// Fetch logged-in staff details
$staff_id = intval($_SESSION['user_id']);

$stmt = $conn->prepare("SELECT id, name, email, status, user_type FROM users WHERE id = ? AND user_type = 'staff' LIMIT 1");
$stmt->bind_param("i", $staff_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    session_destroy();
    header("Location: login.php?error=Account+Not+Found");
    exit;
}

$staff = $result->fetch_assoc();

// Optional account status check
if (isset($staff['status']) && strtolower($staff['status']) !== 'active') {
    session_destroy();
    header("Location: login.php?error=Account+Disabled");
    exit;
}

// Useful reusable variables
$staff_name  = $staff['name'];
$staff_email = $staff['email'];
?>