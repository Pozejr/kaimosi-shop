<?php
// customer/cart.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ================= SECURITY =================

// Prevent cache
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// Require login
if (!isset($_SESSION['user_id'])) {

    header("Location: login.php");
    exit();
}

// ================= INITIALIZE CART =================

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// ================= REMOVE ITEM =================

if (isset($_GET['remove'])) {

    $remove_id = intval($_GET['remove']);

    if (isset($_SESSION['cart'][$remove_id])) {

        unset($_SESSION['cart'][$remove_id]);

        $_SESSION['success'] = "Item removed from cart.";
    }

    header("Location: cart.php");
    exit();
}

// ================= CLEAR CART =================

if (isset($_GET['clear'])) {

    $_SESSION['cart'] = [];

    $_SESSION['success'] = "Cart cleared successfully.";

    header("Location: cart.php");
    exit();
}

// ================= UPDATE QUANTITY =================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {

    foreach ($_POST['qty'] as $product_id => $qty) {

        $product_id = intval($product_id);
        $qty = intval($qty);

        if ($qty <= 0) {

            unset($_SESSION['cart'][$product_id]);

        } else {

            $_SESSION['cart'][$product_id]['qty'] = $qty;
        }
    }

    $_SESSION['success'] = "Cart updated successfully.";

    header("Location: cart.php");
    exit();
}

// ================= ADD TO CART =================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {

    $product_id = intval($_POST['product_id']);
    $qty = intval($_POST['qty']);

    if ($qty <= 0) {
        $qty = 1;
    }

    // Fetch product
    $stmt = $conn->prepare("
        SELECT *
        FROM products
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->bind_param("i", $product_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows > 0) {

        $product = $result->fetch_assoc();

        if (
            !empty($product['name']) &&
            isset($product['price'])
        ) {

            if (isset($_SESSION['cart'][$product_id])) {

                $_SESSION['cart'][$product_id]['qty'] += $qty;

            } else {

                $_SESSION['cart'][$product_id] = [

                    "id"    => $product['id'],
                    "name"  => $product['name'],
                    "price" => $product['price'],
                    "image" => $product['image'],
                    "qty"   => $qty
                ];
            }

            $_SESSION['success'] = "Product added to cart.";
        }
    }

    $stmt->close();

    header("Location: cart.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Shopping Cart</title>

    <!-- Bootstrap -->

    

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
.wrapper{
    max-width:1200px;
    margin:0 auto;
    padding:40px 20px;
}

.topbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
}

.title h2{
    margin:0;
    font-size:24px;
}

.title p{
    margin:5px 0 0;
    color:#6b7280;
}

/* buttons */
.btn{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:10px 16px;
    border-radius:12px;
    text-decoration:none;
    font-size:14px;
    font-weight:500;
    cursor:pointer;
}

.btn-primary{
    background:#2563eb;
    color:#fff;
}

.btn-success{
    background:#16a34a;
    color:#fff;
}

.btn-danger{
    background:#dc2626;
    color:#fff;
}

.btn-outline{
    border:1px solid #2563eb;
    color:#2563eb;
    background:#fff;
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
    box-shadow:0 10px 25px rgba(0,0,0,0.06);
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
    padding:14px;
    font-size:13px;
    text-align:left;
}

.table td{
    padding:16px;
    border-bottom:1px solid #f1f5f9;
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
    padding:20px;
    border-radius:18px;
    background:#fff;
    box-shadow:0 10px 25px rgba(0,0,0,0.06);
    position:sticky;
    top:20px;
}

.summary h3{
    margin-top:0;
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

/* empty */
.empty{
    text-align:center;
    padding:60px;
}

.empty i{
    font-size:70px;
    color:#cbd5e1;
}
</style>
</head>

<body>

<div class="wrapper">

    <div class="topbar">

        <div class="title">
            <h2>🛒 Shopping Cart</h2>
            <p>Review your selected products</p>
        </div>

        <a href="product_view.php" class="btn btn-outline">
            ← Continue Shopping
        </a>

    </div>

    <?php if (!empty($_SESSION['cart'])) : ?>

    <div class="grid">

        <!-- CART -->
        <div class="card">

            <form method="POST">

                <table class="table">

                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Qty</th>
                            <th>Total</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php $grand_total = 0; ?>

                    <?php foreach ($_SESSION['cart'] as $item): ?>

                        <?php
                            $price = (float)$item['price'];
                            $qty = (int)$item['qty'];
                            $total = $price * $qty;
                            $grand_total += $total;
                        ?>

                        <tr>

                            <td style="display:flex; gap:10px; align-items:center;">
                                <img class="product-img" src="../assets/images/<?= $item['image']; ?>">
                                <div>
                                    <div><?= $item['name']; ?></div>
                                    <small>ID: <?= $item['id']; ?></small>
                                </div>
                            </td>

                            <td>KES <?= number_format($price); ?></td>

                            <td>
                                <input type="number"
                                       name="qty[<?= $item['id']; ?>]"
                                       value="<?= $qty; ?>"
                                       style="width:60px;padding:5px;border-radius:8px;border:1px solid #ddd;">
                            </td>

                            <td style="color:#16a34a;font-weight:bold;">
                                KES <?= number_format($total); ?>
                            </td>

                            <td>
                                <a class="btn btn-danger" href="cart.php?remove=<?= $item['id']; ?>">X</a>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

                <div style="display:flex;justify-content:space-between;padding:15px;">
                    <a href="cart.php?clear=1" class="btn btn-danger">Clear</a>
                    <button class="btn btn-primary" name="update_cart">Update</button>
                </div>

            </form>

        </div>

        <!-- SUMMARY -->
        <div class="summary">

            <h3>Order Summary</h3>

            <div class="row">
                <span>Items</span>
                <b><?= count($_SESSION['cart']); ?></b>
            </div>

            <div class="row">
                <span>Subtotal</span>
                <b>KES <?= number_format($grand_total); ?></b>
            </div>

            <div class="row">
                <span>Delivery</span>
                <b style="color:#16a34a;">Free</b>
            </div>

            <hr>

            <div class="row total">
                <span>Total</span>
                <span>KES <?= number_format($grand_total); ?></span>
            </div>

            <a href="checkout.php" class="btn btn-success" style="width:100%;margin-top:15px;">
                Checkout
            </a>

        </div>

    </div>

    <?php else : ?>

        <div class="card empty">
            <i class="fa fa-cart-shopping"></i>
            <h2>Your cart is empty</h2>
            <a href="product_view.php" class="btn btn-primary">Start Shopping</a>
        </div>

    <?php endif; ?>

</div>
</html>