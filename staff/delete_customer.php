<?php
// staff/delete_customer.php
session_start();
include("../config.php");
include("../functions.php");

// ✅ Ensure staff is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'staff') {
    header("Location: login.php");
    exit;
}

// ✅ Validate customer ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid customer ID.";
    header("Location: customers.php");
    exit;
}

$customer_id = intval($_GET['id']);

// ✅ Prevent deleting self accidentally
if ($customer_id == $_SESSION['user_id']) {
    $_SESSION['error'] = "You cannot delete your own account.";
    header("Location: customers.php");
    exit;
}

// ✅ Check if customer exists
$stmt = $conn->prepare("
    SELECT id, name 
    FROM users 
    WHERE id = ? 
    AND user_type = 'customer'
    LIMIT 1
");

$stmt->bind_param("i", $customer_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    $_SESSION['error'] = "Customer not found.";
    header("Location: customers.php");
    exit;
}

$customer = $result->fetch_assoc();

// ==============================
// OPTIONAL CLEANUP
// ==============================

// Delete customer chat messages
$chat_delete = $conn->prepare("
    DELETE FROM chat_messages 
    WHERE sender_id = ? 
    OR receiver_id = ?
");
$chat_delete->bind_param("ii", $customer_id, $customer_id);
$chat_delete->execute();

// Delete customer order items first
$order_items_delete = $conn->prepare("
    DELETE oi FROM order_items oi
    INNER JOIN orders o ON oi.order_id = o.id
    WHERE o.user_id = ?
");
$order_items_delete->bind_param("i", $customer_id);
$order_items_delete->execute();

// Delete customer orders
$orders_delete = $conn->prepare("
    DELETE FROM orders 
    WHERE user_id = ?
");
$orders_delete->bind_param("i", $customer_id);
$orders_delete->execute();

// Finally delete customer
$delete_stmt = $conn->prepare("
    DELETE FROM users 
    WHERE id = ? 
    AND user_type = 'customer'
");

$delete_stmt->bind_param("i", $customer_id);

if ($delete_stmt->execute()) {

    $_SESSION['success'] = "Customer '" . htmlspecialchars($customer['name']) . "' deleted successfully.";

} else {

    $_SESSION['error'] = "Error deleting customer: " . $conn->error;

}

// Redirect back
header("Location: customers.php");
exit;
?>