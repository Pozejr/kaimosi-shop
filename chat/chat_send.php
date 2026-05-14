<?php
// chat/chat_send.php

session_start();
require_once "../config.php";

// ================= SECURITY =================

if (!isset($_SESSION['user_id'])) {

    http_response_code(401);

    echo json_encode([
        "status" => "error",
        "message" => "Unauthorized access."
    ]);

    exit();
}

// JSON response
header("Content-Type: application/json");

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

$current_user_id   = intval($_SESSION['user_id']);
$current_user_type = $_SESSION['user_type'] ?? 'customer';

// ================= VALIDATE INPUT =================

if (!isset($_POST['message'])) {

    echo json_encode([
        "status" => "error",
        "message" => "Message is required."
    ]);

    exit();
}

$message = trim($_POST['message']);

// ================= VALIDATIONS =================

// Empty message
if (empty($message)) {

    echo json_encode([
        "status" => "error",
        "message" => "Message cannot be empty."
    ]);

    exit();
}

// Length limit
if (strlen($message) > 2000) {

    echo json_encode([
        "status" => "error",
        "message" => "Message too long."
    ]);

    exit();
}

// ================= DETERMINE RECEIVER =================

$receiver_id = null;

// 🔹 CUSTOMER → send to ANY staff/admin
if ($current_user_type === 'customer') {

    $staffQuery = $conn->prepare("
        SELECT id
        FROM users
        WHERE user_type IN ('admin','staff')
        ORDER BY id ASC
        LIMIT 1
    ");

    $staffQuery->execute();
    $staffResult = $staffQuery->get_result();

    if ($staffResult->num_rows === 0) {

        echo json_encode([
            "status" => "error",
            "message" => "No support staff available."
        ]);

        exit();
    }

    $staff = $staffResult->fetch_assoc();
    $receiver_id = intval($staff['id']);
}

// 🔹 STAFF/ADMIN → must reply to a specific customer
else {

    if (!isset($_POST['receiver_id'])) {

        echo json_encode([
            "status" => "error",
            "message" => "Customer not specified."
        ]);

        exit();
    }

    $receiver_id = intval($_POST['receiver_id']);

    // Prevent self messaging
    if ($receiver_id === $current_user_id) {

        echo json_encode([
            "status" => "error",
            "message" => "Invalid receiver."
        ]);

        exit();
    }

    // Ensure receiver exists and is a customer
    $checkUser = $conn->prepare("
        SELECT id
        FROM users
        WHERE id = ?
        AND user_type = 'customer'
        LIMIT 1
    ");

    $checkUser->bind_param("i", $receiver_id);
    $checkUser->execute();

    if ($checkUser->get_result()->num_rows === 0) {

        echo json_encode([
            "status" => "error",
            "message" => "Customer not found."
        ]);

        exit();
    }

    $checkUser->close();
}

// ================= RATE LIMIT =================

$rateLimit = $conn->prepare("
    SELECT id
    FROM chat_messages
    WHERE sender_id = ?
    AND created_at >= (NOW() - INTERVAL 2 SECOND)
    LIMIT 1
");

$rateLimit->bind_param("i", $current_user_id);
$rateLimit->execute();

if ($rateLimit->get_result()->num_rows > 0) {

    echo json_encode([
        "status" => "error",
        "message" => "You're sending messages too fast."
    ]);

    exit();
}

$rateLimit->close();

// ================= INSERT MESSAGE =================

$stmt = $conn->prepare("
    INSERT INTO chat_messages
    (
        sender_id,
        receiver_id,
        message,
        is_read,
        created_at
    )
    VALUES
    (
        ?, ?, ?, 0, NOW()
    )
");

$stmt->bind_param(
    "iis",
    $current_user_id,
    $receiver_id,
    $message
);

if ($stmt->execute()) {

    echo json_encode([
        "status" => "success",
        "message" => "Message sent successfully."
    ]);

} else {

    echo json_encode([
        "status" => "error",
        "message" => "Failed to send message."
    ]);
}

$stmt->close();