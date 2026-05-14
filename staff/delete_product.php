<?php
// staff/delete_product.php
session_start();
include("../config.php");
include("../functions.php");

// ✅ Ensure staff/admin is logged in
if (
    !isset($_SESSION['user_id']) ||
    !in_array($_SESSION['user_type'], ['staff', 'admin'])
) {
    header("Location: login.php");
    exit;
}

// ✅ Validate product ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid product ID.";
    header("Location: products.php");
    exit;
}

$product_id = intval($_GET['id']);

// ✅ Fetch product details first
$stmt = $conn->prepare("
    SELECT id, name, image 
    FROM products 
    WHERE id = ? 
    LIMIT 1
");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    $_SESSION['error'] = "Product not found.";
    header("Location: products.php");
    exit;
}

$product = $result->fetch_assoc();
$imageFile = $product['image'] ?? '';

// ✅ Delete product securely
$deleteStmt = $conn->prepare("DELETE FROM products WHERE id = ?");
$deleteStmt->bind_param("i", $product_id);

if ($deleteStmt->execute()) {

    // ✅ Delete image from server
    if (
        !empty($imageFile) &&
        file_exists("../assets/images/" . $imageFile)
    ) {
        unlink("../assets/images/" . $imageFile);
    }

    $_SESSION['success'] =
        "✅ Product \"" . htmlspecialchars($product['name']) . "\" deleted successfully!";
} else {
    $_SESSION['error'] = "❌ Failed to delete product.";
}

// ✅ Redirect back
header("Location: products.php");
exit;
?>