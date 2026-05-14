<?php
// customer/product_view.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ================= SECURITY =================

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['user_type'] !== 'customer'
) {
    header("Location: login.php");
    exit();
}

// ================= CATEGORY FILTER =================

$selected_category = $_GET['category'] ?? 'all';
$search            = trim($_GET['search'] ?? '');

// ================= FETCH CATEGORIES =================

$categories = [];

$cat_sql = "
    SELECT id, name
    FROM categories
    ORDER BY name ASC
";

$cat_result = $conn->query($cat_sql);

if ($cat_result && $cat_result->num_rows > 0) {

    while ($cat = $cat_result->fetch_assoc()) {
        $categories[] = $cat;
    }
}

// ================= FETCH PRODUCTS =================

$params = [];
$types  = "";

$sql = "
    SELECT
        p.*,
        c.name AS category_name
    FROM products p
    LEFT JOIN categories c
        ON p.category_id = c.id
    WHERE 1
";

// Category filter
if ($selected_category !== "all" && is_numeric($selected_category)) {

    $sql .= " AND p.category_id = ? ";

    $params[] = intval($selected_category);
    $types .= "i";
}

// Search filter
if (!empty($search)) {

    $sql .= "
        AND (
            p.name LIKE ?
            OR p.description LIKE ?
        )
    ";

    $search_term = "%" . $search . "%";

    $params[] = $search_term;
    $params[] = $search_term;

    $types .= "ss";
}

$sql .= " ORDER BY p.id DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {

    $stmt->bind_param($types, ...$params);
}

$stmt->execute();

$result = $stmt->get_result();

// ================= CART COUNT =================

$cart_count = 0;

if (!empty($_SESSION['cart'])) {

    foreach ($_SESSION['cart'] as $item) {

        if (isset($item['qty'])) {
            $cart_count += $item['qty'];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Products - Kaimosi Shop</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
body{
    background:#f4f6f9;
    font-family:Segoe UI, sans-serif;
    color:#111827;
}

/* LAYOUT */
.layout{
    display:flex;
    min-height:100vh;
}

/* SIDEBAR */
.sidebar{
    width:260px;
    background:#111827;
    color:#fff;
    padding:20px;
    position:fixed;
    height:100%;
}

.sidebar h4{
    font-weight:700;
    margin-bottom:25px;
}

.sidebar a{
    display:block;
    color:#d1d5db;
    padding:10px 12px;
    border-radius:10px;
    text-decoration:none;
    margin-bottom:6px;
    transition:0.2s;
}

.sidebar a:hover,
.sidebar a.active{
    background:#2563eb;
    color:#fff;
}

/* MAIN */
.main{
    margin-left:260px;
    width:100%;
    padding:25px;
}

/* TOP BAR */
.topbar{
    background:#fff;
    padding:15px 20px;
    border-radius:16px;
    box-shadow:0 4px 15px rgba(0,0,0,0.06);
    margin-bottom:25px;
}

/* PRODUCT CARD */
.product-card{
    background:#fff;
    border:none;
    border-radius:18px;
    overflow:hidden;
    box-shadow:0 4px 15px rgba(0,0,0,0.06);
    transition:0.3s;
}

.product-card:hover{
    transform:translateY(-6px);
    box-shadow:0 10px 25px rgba(0,0,0,0.12);
}

.product-image{
    height:220px;
    width:100%;
    object-fit:cover;
}

/* BADGE */
.badge-stock{
    position:absolute;
    top:12px;
    right:12px;
    font-size:12px;
    border-radius:20px;
}

/* TEXT */
.product-title{
    font-weight:700;
    color:#111827;
}

.product-price{
    color:#16a34a;
    font-size:20px;
    font-weight:700;
}

.product-desc{
    color:#6b7280;
    font-size:14px;
    min-height:55px;
}

/* BUTTONS */
.btn-primary-ui{
    background:#2563eb;
    border:none;
    border-radius:12px;
}

.btn-primary-ui:hover{
    background:#1d4ed8;
}

.btn-cart{
    background:#16a34a;
    border:none;
    border-radius:12px;
}

.btn-cart:hover{
    background:#15803d;
}

/* FILTER */
.filter-box{
    background:#fff;
    border-radius:16px;
    padding:18px;
    box-shadow:0 4px 15px rgba(0,0,0,0.06);
}
</style>

</head>

<body>

<!-- TOPBAR -->

<div class="layout">

    <!-- SIDEBAR -->
    <div class="sidebar">
        <h4>Kaimosi Shop</h4>

        <a href="dashboard.php"><i class="fa fa-home"></i> Dashboard</a>
        <a href="product_view.php" class="active"><i class="fa fa-store"></i> Products</a>
        <a href="cart.php"><i class="fa fa-shopping-cart"></i> Cart</a>
        <a href="orders.php"><i class="fa fa-box"></i> Orders</a>
        <a href="logout.php"><i class="fa fa-sign-out"></i> Logout</a>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main">

<div class="container">

    <!-- SEARCH + FILTER -->

    <div class="card search-card mb-4">

        <div class="card-body">

            <form method="GET">

                <div class="row g-3">

                    <!-- SEARCH -->

                    <div class="col-lg-5">

                        <input type="text"
                               name="search"
                               class="form-control"
                               placeholder="Search products..."
                               value="<?= htmlspecialchars($search); ?>">

                    </div>

                    <!-- CATEGORY -->

                    <div class="col-lg-4">

                        <select name="category"
                                class="form-select">

                            <option value="all">
                                All Categories
                            </option>

                            <?php foreach ($categories as $cat): ?>

                                <option value="<?= $cat['id']; ?>"
                                    <?= ($selected_category == $cat['id']) ? 'selected' : ''; ?>>

                                    <?= htmlspecialchars($cat['name']); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- BUTTON -->

                    <div class="col-lg-3 d-grid">

                        <button type="submit"
                                class="btn btn-dark">

                            <i class="fa fa-search"></i>
                            Search Products

                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <!-- PRODUCTS -->

    <div class="row g-4">

        <?php if ($result && $result->num_rows > 0): ?>

            <?php while ($product = $result->fetch_assoc()): ?>

                <?php

                    // ✅ FIXED: USE quantity INSTEAD OF stock
                    $quantity = intval($product['quantity'] ?? 0);

                    $description = trim($product['description'] ?? '');

                    $short_desc = mb_strimwidth(
                        $description,
                        0,
                        100,
                        "..."
                    );
                ?>

                <div class="col-lg-3 col-md-6">

                    <div class="product-card position-relative">

                        <!-- STOCK BADGE -->

                        <?php if ($quantity > 0): ?>

                            <span class="badge bg-success badge-stock">
                                <?= $quantity; ?> In Stock
                            </span>

                        <?php else: ?>

                            <span class="badge bg-danger badge-stock">
                                Out of Stock
                            </span>

                        <?php endif; ?>

                        <!-- IMAGE -->

                        <img src="../assets/images/<?= htmlspecialchars($product['image'] ?: 'default.jpg'); ?>"
                             alt="<?= htmlspecialchars($product['name']); ?>"
                             class="product-image">

                        <!-- BODY -->

                        <div class="product-body d-flex flex-column">

                            <div class="product-category">

                                <i class="fa fa-tag"></i>

                                <?= htmlspecialchars(
                                    $product['category_name'] ?? 'Uncategorized'
                                ); ?>

                            </div>

                            <div class="product-title">

                                <?= htmlspecialchars($product['name']); ?>

                            </div>

                            <div class="product-price mb-2">

                                KES <?= number_format($product['price'], 2); ?>

                            </div>

                            <div class="product-desc mb-3">

                                <?= nl2br(htmlspecialchars($short_desc)); ?>

                            </div>

                            <!-- ACTIONS -->

                            <div class="mt-auto">

                                <div class="d-grid gap-2">

                                    <a href="product_detail.php?id=<?= $product['id']; ?>"
                                       class="btn btn-outline-dark btn-sm">

                                        <i class="fa fa-eye"></i>
                                        View Details

                                    </a>

                                    <?php if ($quantity > 0): ?>

                                        <form method="POST"
                                              action="cart.php">

                                            <input type="hidden"
                                                   name="product_id"
                                                   value="<?= $product['id']; ?>">

                                            <div class="input-group mb-2">

                                                <input type="number"
                                                       name="qty"
                                                       class="form-control"
                                                       value="1"
                                                       min="1"
                                                       max="<?= $quantity; ?>"
                                                       required>

                                                <button type="submit"
                                                        name="add_to_cart"
                                                        class="btn btn-cart text-white">

                                                    <i class="fa fa-cart-plus"></i>

                                                </button>

                                            </div>

                                        </form>

                                    <?php else: ?>

                                        <button class="btn btn-secondary btn-sm"
                                                disabled>

                                            Out of Stock

                                        </button>

                                    <?php endif; ?>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="col-12">

                <div class="empty-box">

                    <i class="fa fa-box-open fa-4x text-secondary mb-3"></i>

                    <h3>No Products Found</h3>

                    <p class="text-muted">
                        Try another category or search term.
                    </p>

                </div>

            </div>

        <?php endif; ?>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>