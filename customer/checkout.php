<?php
// customer/checkout.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ================= SECURITY =================

// Prevent cache
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// Require customer login
if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['user_type'] !== 'customer'
) {

    header("Location: login.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$customer_id = intval($_SESSION['user_id']);

// ================= EMPTY CART CHECK =================

if (
    !isset($_SESSION['cart']) ||
    empty($_SESSION['cart'])
) {

    $_SESSION['error'] = "Your cart is empty.";

    header("Location: cart.php");
    exit();
}

// ================= REMOVE PRODUCT =================

if (isset($_GET['remove'])) {

    $remove_id = intval($_GET['remove']);

    if (isset($_SESSION['cart'][$remove_id])) {

        unset($_SESSION['cart'][$remove_id]);

        $_SESSION['success'] = "Item removed successfully.";
    }

    header("Location: checkout.php");
    exit();
}

// ================= UPDATE QUANTITY =================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['update_qty'])
) {

    // Validate CSRF
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token']
        )
    ) {

        die("Invalid CSRF token.");
    }

    $product_id = intval($_POST['product_id']);
    $new_qty    = intval($_POST['qty']);

    if ($new_qty <= 0) {

        unset($_SESSION['cart'][$product_id]);

    } else {

        $_SESSION['cart'][$product_id]['qty'] = $new_qty;
    }

    $_SESSION['success'] = "Cart updated successfully.";

    header("Location: checkout.php");
    exit();
}

// ================= FETCH CART PRODUCTS =================

$cart_items = [];
$total = 0;

$ids = array_keys($_SESSION['cart']);

if (!empty($ids)) {

    $placeholders = implode(",", array_fill(0, count($ids), "?"));

    $query = "
        SELECT *
        FROM products
        WHERE id IN ($placeholders)
    ";

    $stmt = $conn->prepare($query);

    $types = str_repeat("i", count($ids));

    $stmt->bind_param($types, ...$ids);

    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {

        $qty = intval($_SESSION['cart'][$row['id']]['qty']);

        $subtotal = $row['price'] * $qty;

        $row['cart_quantity'] = $qty;
        $row['subtotal']      = $subtotal;

        $cart_items[] = $row;

        $total += $subtotal;
    }

    $stmt->close();
}

// ================= PLACE ORDER =================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['place_order'])
) {

    // Validate CSRF
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token']
        )
    ) {

        die("Invalid CSRF token.");
    }

    if (empty($cart_items)) {

        $_SESSION['error'] = "Your cart is empty.";

        header("Location: cart.php");
        exit();
    }

    // Start transaction
    $conn->begin_transaction();

    try {

        // ================= CREATE ORDER =================

        $orderStmt = $conn->prepare("
            INSERT INTO orders
            (
                user_id,
                total,
                status,
                created_at
            )
            VALUES
            (
                ?,
                ?,
                'Pending',
                NOW()
            )
        ");

        $orderStmt->bind_param(
            "id",
            $customer_id,
            $total
        );

        $orderStmt->execute();

        $order_id = $orderStmt->insert_id;

        $orderStmt->close();

        // ================= INSERT ORDER ITEMS =================

        $itemStmt = $conn->prepare("
            INSERT INTO order_items
            (
                order_id,
                product_id,
                quantity,
                price
            )
            VALUES
            (
                ?,
                ?,
                ?,
                ?
            )
        ");

        // ================= UPDATE PRODUCT QUANTITY =================

        $quantityStmt = $conn->prepare("
            UPDATE products
            SET quantity = quantity - ?
            WHERE id = ?
        ");

        foreach ($cart_items as $item) {

            // Check available quantity
            if ($item['quantity'] < $item['cart_quantity']) {

                throw new Exception(
                    "Insufficient quantity for " .
                    $item['name']
                );
            }

            // Insert order item
            $itemStmt->bind_param(
                "iiid",
                $order_id,
                $item['id'],
                $item['cart_quantity'],
                $item['price']
            );

            $itemStmt->execute();

            // Reduce quantity
            $quantityStmt->bind_param(
                "ii",
                $item['cart_quantity'],
                $item['id']
            );

            $quantityStmt->execute();
        }

        $itemStmt->close();
        $quantityStmt->close();

        // Commit transaction
        $conn->commit();

        // Clear cart
        $_SESSION['cart'] = [];

        $_SESSION['success'] =
            "Order placed successfully.";

        header(
            "Location: order_confirmation.php?id=" .
            $order_id
        );

        exit();

    } catch (Exception $e) {

        $conn->rollback();

        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Checkout</title>

    <!-- Bootstrap -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- FontAwesome -->

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

body{
    margin:0;
    background:#f4f6f9;
    font-family:Segoe UI, sans-serif;
    color:#111827;
}

/* layout */
.page{
    max-width:1200px;
    margin:0 auto;
    padding:40px 20px;
}

/* header */
.header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
}

.header h2{
    margin:0;
    font-size:24px;
}

.header p{
    margin:5px 0 0;
    color:#6b7280;
}

/* grid */
.grid{
    display:grid;
    grid-template-columns:2fr 1fr;
    gap:20px;
}

/* card */
.card{
    background:#fff;
    border-radius:18px;
    box-shadow:0 12px 30px rgba(0,0,0,0.06);
    overflow:hidden;
}

/* table */
.table{
    width:100%;
    border-collapse:collapse;
}

.table th{
    background:#111827;
    color:#fff;
    text-align:left;
    padding:14px;
    font-size:13px;
}

.table td{
    padding:16px;
    border-bottom:1px solid #f1f5f9;
    vertical-align:middle;
}

.product-img{
    width:55px;
    height:55px;
    border-radius:12px;
    object-fit:cover;
    border:1px solid #e5e7eb;
}

/* summary */
.summary{
    background:#fff;
    border-radius:18px;
    padding:22px;
    box-shadow:0 12px 30px rgba(0,0,0,0.06);
    position:sticky;
    top:20px;
}

.row{
    display:flex;
    justify-content:space-between;
    margin:10px 0;
    color:#374151;
}

.total{
    font-size:18px;
    font-weight:bold;
    color:#16a34a;
}

/* buttons */
.btn{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    gap:8px;
    padding:10px 14px;
    border-radius:12px;
    border:none;
    cursor:pointer;
    text-decoration:none;
    font-size:14px;
    font-weight:500;
}

.btn-primary{ background:#2563eb; color:#fff; }
.btn-success{ background:#16a34a; color:#fff; }
.btn-danger{ background:#dc2626; color:#fff; }
.btn-outline{ border:1px solid #2563eb; color:#2563eb; background:#fff; }

/* inputs */
input[type="number"]{
    width:80px;
    padding:6px;
    border-radius:10px;
    border:1px solid #e5e7eb;
}

input:focus{
    outline:none;
    border-color:#2563eb;
    box-shadow:0 0 0 3px rgba(37,99,235,0.15);
}

/* empty */
.empty{
    text-align:center;
    padding:70px;
}

.empty i{
    font-size:70px;
    color:#cbd5e1;
}

/* alerts */
.alert{
    background:#fff;
    padding:12px 15px;
    border-radius:12px;
    margin-bottom:15px;
    border-left:4px solid #16a34a;
}
</style>
    </style>

</head>

<body>

<div class="container py-5">

    <!-- HEADER -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="fw-bold mb-1">

                <i class="fa fa-credit-card text-success"></i>

                Checkout

            </h2>

            <p class="text-muted mb-0">

                Review and confirm your order

            </p>

        </div>

        <a href="cart.php"
           class="btn btn-outline-secondary">

            <i class="fa fa-arrow-left"></i>

            Back to Cart

        </a>

    </div>

    <!-- ALERTS -->

    <?php if(isset($error)) : ?>

        <div class="alert alert-danger">

            <?= htmlspecialchars($error); ?>

        </div>

    <?php endif; ?>

    <?php if(isset($_SESSION['success'])) : ?>

        <div class="alert alert-success alert-dismissible fade show">

            <?= htmlspecialchars($_SESSION['success']); ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>

        </div>

        <?php unset($_SESSION['success']); ?>

    <?php endif; ?>

    <div class="row">

        <!-- PRODUCTS -->

        <div class="col-lg-8">

            <div class="card checkout-card">

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table align-middle">

                            <thead>

                            <tr>

                                <th>Product</th>
                                <th>Price</th>
                                <th>Qty</th>
                                <th>Subtotal</th>
                                <th>Action</th>

                            </tr>

                            </thead>

                            <tbody>

                            <?php foreach ($cart_items as $item) : ?>

                                <tr>

                                    <!-- PRODUCT -->

                                    <td>

                                        <div class="d-flex align-items-center">

                                            <img src="../assets/images/<?= htmlspecialchars($item['image']); ?>"
                                                 class="me-3"
                                                 alt="Product">

                                            <div>

                                                <h6 class="mb-1">
                                                    <?= htmlspecialchars($item['name']); ?>
                                                </h6>

                                                <small class="text-muted">

                                                    Available Quantity:
                                                    <?= intval($item['quantity']); ?>

                                                </small>

                                            </div>

                                        </div>

                                    </td>

                                    <!-- PRICE -->

                                    <td>

                                        KES <?= number_format($item['price'], 2); ?>

                                    </td>

                                    <!-- QTY -->

                                    <td>

                                        <form method="POST"
                                              class="d-flex">

                                            <input type="hidden"
                                                   name="csrf_token"
                                                   value="<?= $_SESSION['csrf_token']; ?>">

                                            <input type="hidden"
                                                   name="product_id"
                                                   value="<?= $item['id']; ?>">

                                            <input type="number"
                                                   name="qty"
                                                   min="1"
                                                   max="<?= intval($item['quantity']); ?>"
                                                   value="<?= $item['cart_quantity']; ?>"
                                                   class="form-control me-2"
                                                   style="width:90px;">

                                            <button type="submit"
                                                    name="update_qty"
                                                    class="btn btn-primary btn-sm">

                                                Update

                                            </button>

                                        </form>

                                    </td>

                                    <!-- SUBTOTAL -->

                                    <td>

                                        <strong class="text-success">

                                            KES <?= number_format($item['subtotal'], 2); ?>

                                        </strong>

                                    </td>

                                    <!-- REMOVE -->

                                    <td>

                                        <a href="checkout.php?remove=<?= $item['id']; ?>"
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Remove item?')">

                                            <i class="fa fa-trash"></i>

                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

        <!-- ORDER SUMMARY -->

        <div class="col-lg-4 mt-4 mt-lg-0">

            <div class="summary-box">

                <h4 class="fw-bold mb-4">

                    Order Summary

                </h4>

                <div class="d-flex justify-content-between mb-3">

                    <span>Items</span>

                    <strong>

                        <?= count($cart_items); ?>

                    </strong>

                </div>

                <div class="d-flex justify-content-between mb-3">

                    <span>Delivery</span>

                    <strong class="text-success">

                        Free

                    </strong>

                </div>

                <div class="d-flex justify-content-between mb-3">

                    <span>Order Total</span>

                    <strong class="text-success">

                        KES <?= number_format($total, 2); ?>

                    </strong>

                </div>

                <hr>

                <form method="POST">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= $_SESSION['csrf_token']; ?>">

                    <button type="submit"
                            name="place_order"
                            class="btn btn-success w-100 btn-lg">

                        <i class="fa fa-check-circle"></i>

                        Place Order

                    </button>

                </form>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>