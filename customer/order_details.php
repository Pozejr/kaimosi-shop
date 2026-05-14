<?php
// customer/order_details.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ================= SECURITY =================

// Ensure customer is logged in
if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['user_type'] !== 'customer'
) {
    header("Location: login.php");
    exit();
}

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// ================= GET CUSTOMER =================

$customer_id = intval($_SESSION['user_id']);

// ================= VALIDATE ORDER ID =================

if (
    !isset($_GET['id']) ||
    !is_numeric($_GET['id'])
) {

    $_SESSION['error'] = "Invalid order ID.";

    header("Location: orders.php");
    exit();
}

$order_id = intval($_GET['id']);

// ================= FETCH ORDER =================

$orderStmt = $conn->prepare("
    SELECT *
    FROM orders
    WHERE id = ?
    AND user_id = ?
    LIMIT 1
");

$orderStmt->bind_param("ii", $order_id, $customer_id);
$orderStmt->execute();

$orderResult = $orderStmt->get_result();

if ($orderResult->num_rows === 0) {

    $_SESSION['error'] = "Order not found.";

    header("Location: orders.php");
    exit();
}

$order = $orderResult->fetch_assoc();

// ================= FETCH ORDER ITEMS =================

$itemStmt = $conn->prepare("
    SELECT
        oi.*,
        p.name,
        p.image
    FROM order_items oi
    JOIN products p
        ON oi.product_id = p.id
    WHERE oi.order_id = ?
    ORDER BY oi.id DESC
");

$itemStmt->bind_param("i", $order_id);
$itemStmt->execute();

$order_items = $itemStmt->get_result();

// ================= STATUS COLORS =================

$status = strtolower($order['status']);

$status_badge = "secondary";

if ($status === "pending") {
    $status_badge = "warning";
}
elseif ($status === "paid") {
    $status_badge = "success";
}
elseif ($status === "processing") {
    $status_badge = "info";
}
elseif ($status === "completed") {
    $status_badge = "primary";
}
elseif ($status === "cancelled") {
    $status_badge = "danger";
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Order Details - Kaimosi Shop</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

body{
    background:#f4f6f9;
    font-family:Segoe UI, sans-serif;
}

/* PAGE HEADER */
.page-header{
    background:linear-gradient(135deg,#2563eb,#1d4ed8);
    color:#fff;
    padding:20px;
    border-radius:16px;
    margin-bottom:20px;
    box-shadow:0 6px 18px rgba(0,0,0,0.08);
}

/* CARDS */
.card{
    border:none;
    border-radius:16px;
    box-shadow:0 6px 18px rgba(0,0,0,0.06);
    overflow:hidden;
}

.summary-box{
    background:#fff;
    border-radius:16px;
    padding:18px;
    box-shadow:0 4px 14px rgba(0,0,0,0.05);
    transition:0.2s;
}

.summary-box:hover{
    transform:translateY(-3px);
}

/* TABLE */
.table thead{
    background:#111827;
    color:#fff;
}

.table tbody tr:hover{
    background:#f1f5f9;
}

/* PRODUCT IMAGE */
.product-img{
    width:65px;
    height:65px;
    object-fit:cover;
    border-radius:12px;
    border:1px solid #e5e7eb;
}

/* BADGES */
.badge{
    font-size:13px;
    padding:7px 12px;
    border-radius:20px;
}

/* BUTTONS */
.btn{
    border-radius:12px;
    padding:10px 14px;
}

.btn-primary{
    background:#2563eb;
    border:none;
}

.btn-success{
    background:#16a34a;
    border:none;
}

.btn-dark{
    background:#111827;
    border:none;
}

.btn:hover{
    opacity:0.92;
}

/* TOTAL HIGHLIGHT */
.total-box{
    background:#ecfdf5;
    border:1px solid #10b98133;
    padding:15px;
    border-radius:14px;
}

</style>

</head>

<body>

<div class="container py-4">

    <!-- HEADER -->
    <div class="page-header d-flex justify-content-between align-items-center flex-wrap">

        <div>
            <h3 class="mb-1">
                <i class="fa-solid fa-box-open"></i>
                Order #<?= $order['id']; ?>
            </h3>
            <small>Order details and purchased items overview</small>
        </div>

        <a href="orders.php" class="btn btn-light">
            <i class="fa fa-arrow-left"></i> Back
        </a>

    </div>

    <!-- SUMMARY -->
    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="summary-box text-center">
                <h6 class="text-muted">Status</h6>
                <span class="badge bg-<?= $status_badge; ?>">
                    <?= ucfirst($order['status']); ?>
                </span>
            </div>
        </div>

        <div class="col-md-4">
            <div class="summary-box text-center">
                <h6 class="text-muted">Order Date</h6>
                <strong>
                    <?= date("d M Y, h:i A", strtotime($order['created_at'])); ?>
                </strong>
            </div>
        </div>

        <div class="col-md-4">
            <div class="summary-box text-center total-box">
                <h6 class="text-muted">Total Amount</h6>
                <h4 class="text-success fw-bold">
                    <?= $currency . " " . number_format($order['total'], 2); ?>
                </h4>
            </div>
        </div>

    </div>

    <!-- TABLE -->
    <div class="card">

        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">

            <h5 class="mb-0">
                <i class="fa fa-shopping-cart"></i> Items
            </h5>

            <span class="badge bg-light text-dark">
                Order #<?= $order['id']; ?>
            </span>

        </div>

        <div class="card-body table-responsive">

            <table class="table align-middle mb-0">

                <thead>
                <tr>
                    <th>#</th>
                    <th>Product</th>
                    <th>Image</th>
                    <th>Price</th>
                    <th>Qty</th>
                    <th>Total</th>
                </tr>
                </thead>

                <tbody>

                <?php $i=1; $grand=0; while($item=$order_items->fetch_assoc()):
                    $sub = $item['price']*$item['quantity'];
                    $grand += $sub;
                ?>

                <tr>
                    <td><?= $i++; ?></td>

                    <td class="fw-semibold">
                        <?= htmlspecialchars($item['name']); ?>
                    </td>

                    <td>
                        <img src="../assets/images/<?= htmlspecialchars($item['image']); ?>"
                             class="product-img">
                    </td>

                    <td><?= $currency." ".number_format($item['price'],2); ?></td>

                    <td>
                        <span class="badge bg-primary">
                            <?= $item['quantity']; ?>
                        </span>
                    </td>

                    <td class="text-success fw-bold">
                        <?= $currency." ".number_format($sub,2); ?>
                    </td>

                </tr>

                <?php endwhile; ?>

                </tbody>

                <tfoot>
                <tr class="table-light">
                    <th colspan="5" class="text-end">Grand Total</th>
                    <th class="text-success fs-5">
                        <?= $currency." ".number_format($grand,2); ?>
                    </th>
                </tr>
                </tfoot>

            </table>

        </div>
    </div>

    <!-- ACTIONS -->
    <div class="mt-4 d-flex flex-wrap gap-2">

        <a href="product_view.php" class="btn btn-primary">
            <i class="fa fa-store"></i> Shop More
        </a>

        <a href="orders.php" class="btn btn-dark">
            <i class="fa fa-box"></i> My Orders
        </a>

        <?php if (strtolower($order['status']) !== 'paid'): ?>
        <a href="order_confirmation.php?id=<?= $order['id']; ?>" class="btn btn-success">
            <i class="fa fa-credit-card"></i> Pay Now
        </a>
        <?php endif; ?>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>