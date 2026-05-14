<?php
// customer/product_list.php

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

// ================= SETTINGS =================

$currency = "KES";

// ================= FILTERS =================

$selected_category = $_GET['category'] ?? 'all';
$search             = trim($_GET['search'] ?? '');

// ================= FETCH CATEGORIES =================

$cat_sql = "
    SELECT id, name
    FROM categories
    ORDER BY name ASC
";

$cat_result = $conn->query($cat_sql);

// ================= FETCH PRODUCTS =================

$query = "
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c
    ON p.category_id = c.id
    WHERE 1
";

$params = [];
$types  = "";

// Filter by category

if ($selected_category !== 'all' && is_numeric($selected_category)) {

    $query .= " AND p.category_id = ? ";

    $params[] = intval($selected_category);

    $types .= "i";
}

// Search filter

if (!empty($search)) {

    $query .= "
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

$query .= " ORDER BY p.id DESC";

// Prepare query

$stmt = $conn->prepare($query);

if (!empty($params)) {

    $stmt->bind_param($types, ...$params);
}

$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Products - Kaimosi Shop
    </title>

    <!-- Bootstrap -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- FontAwesome -->

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

        :root{
    --primary:#2563eb;
    --secondary:#16a34a;
    --dark:#111827;
    --bg:#f4f6f9;
    --card:#ffffff;
    --muted:#d1d5db;
}

body{
    background:var(--bg);
    font-family:Segoe UI, sans-serif;
    color:var(--dark);
}

/* HEADER */
.page-header{
    background:linear-gradient(135deg,#2563eb,#1d4ed8);
    color:#fff;
    padding:40px;
    border-radius:20px;
    margin-bottom:30px;
    box-shadow:0 8px 22px rgba(0,0,0,0.08);
}

/* FILTER BOX */
.filter-box{
    background:var(--card);
    padding:20px;
    border-radius:18px;
    box-shadow:0 6px 18px rgba(0,0,0,0.06);
    margin-bottom:30px;
}

/* PRODUCT CARD */
.product-card{
    border:none;
    border-radius:18px;
    overflow:hidden;
    background:var(--card);
    box-shadow:0 6px 18px rgba(0,0,0,0.06);
    transition:0.25s ease;
    height:100%;
}

.product-card:hover{
    transform:translateY(-5px);
    box-shadow:0 12px 28px rgba(0,0,0,0.10);
}

/* IMAGE */
.product-image{
    width:100%;
    height:230px;
    object-fit:cover;
    background:#f1f1f1;
}

/* PRICE */
.price{
    color:var(--primary);
    font-size:20px;
    font-weight:700;
}

/* CATEGORY */
.category-badge{
    background:var(--primary) !important;
    border-radius:50px;
    padding:6px 10px;
    font-size:12px;
}

/* STOCK */
.stock{
    font-size:13px;
    font-weight:600;
}

.text-success{
    color:var(--secondary)!important;
}

.text-danger{
    color:var(--dark)!important;
}

/* DESCRIPTION */
.desc{
    font-size:14px;
    color:#4b5563;
    min-height:65px;
}

/* BUTTONS */
.btn-primary{
    background:var(--primary);
    border:none;
    border-radius:12px;
}

.btn-primary:hover{
    background:#1d4ed8;
}

.btn-outline-dark{
    border-radius:12px;
    border:1px solid var(--dark);
    color:var(--dark);
}

.btn-outline-dark:hover{
    background:var(--dark);
    color:#fff;
}

.btn-cart{
    background:var(--primary);
    border:none;
    font-weight:600;
    border-radius:12px;
}

.btn-cart:hover{
    background:#1d4ed8;
}

/* INPUTS */
.form-control,
.form-select{
    border-radius:12px;
    border:1px solid #e5e7eb;
    box-shadow:none;
}

.form-control:focus,
.form-select:focus{
    border-color:var(--primary);
    box-shadow:0 0 0 3px rgba(37,99,235,0.15);
}

    </style>

</head>

<body>

<div class="container py-4">

    <!-- HEADER -->

    <div class="page-header">

        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center">

            <div>

                <h1 class="fw-bold">

                    <i class="fa fa-store"></i>
                    Shop Products

                </h1>

                <p class="mb-0 text-light">

                    Browse our latest products and place orders instantly.

                </p>

            </div>

            <div class="mt-3 mt-lg-0">

                <a href="dashboard.php"
                   class="btn btn-light">

                    <i class="fa fa-arrow-left"></i>
                    Dashboard

                </a>

                <a href="cart.php"
                   class="btn btn-success">

                    <i class="fa fa-shopping-cart"></i>
                    My Cart

                </a>

            </div>

        </div>

    </div>

    <!-- FILTERS -->

    <div class="filter-box">

        <form method="GET">

            <div class="row g-3">

                <!-- SEARCH -->

                <div class="col-md-5">

                    <input type="text"
                           name="search"
                           class="form-control"
                           placeholder="Search products..."
                           value="<?php echo htmlspecialchars($search); ?>">

                </div>

                <!-- CATEGORY -->

                <div class="col-md-4">

                    <select name="category"
                            class="form-select">

                        <option value="all">

                            All Categories

                        </option>

                        <?php if($cat_result && $cat_result->num_rows > 0): ?>

                            <?php while($cat = $cat_result->fetch_assoc()): ?>

                                <option value="<?php echo $cat['id']; ?>"
                                    <?php echo ($selected_category == $cat['id']) ? 'selected' : ''; ?>>

                                    <?php echo htmlspecialchars($cat['name']); ?>

                                </option>

                            <?php endwhile; ?>

                        <?php endif; ?>

                    </select>

                </div>

                <!-- BUTTON -->

                <div class="col-md-3 d-grid">

                    <button type="submit"
                            class="btn btn-dark">

                        <i class="fa fa-search"></i>
                        Filter Products

                    </button>

                </div>

            </div>

        </form>

    </div>

    <!-- PRODUCTS -->

    <div class="row g-4">

        <?php if($result && $result->num_rows > 0): ?>

            <?php while($product = $result->fetch_assoc()): ?>

                <div class="col-lg-3 col-md-4 col-sm-6">

                    <div class="product-card">

                        <!-- IMAGE -->

                        <?php if(!empty($product['image'])): ?>

                            <img src="../assets/images/<?php echo htmlspecialchars($product['image']); ?>"
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 class="product-image">

                        <?php else: ?>

                            <img src="../assets/images/default.png"
                                 alt="No Image"
                                 class="product-image">

                        <?php endif; ?>

                        <!-- BODY -->

                        <div class="p-3 d-flex flex-column h-100">

                            <!-- CATEGORY -->

                            <div class="mb-2">

                                <span class="badge bg-primary category-badge">

                                    <?php
                                        echo htmlspecialchars(
                                            $product['category_name']
                                            ?? 'Uncategorized'
                                        );
                                    ?>

                                </span>

                            </div>

                            <!-- PRODUCT NAME -->

                            <h5 class="fw-bold">

                                <?php echo htmlspecialchars($product['name']); ?>

                            </h5>

                            <!-- PRICE -->

                            <div class="price mb-2">

                                <?php echo $currency; ?>
                                <?php echo number_format($product['price'], 2); ?>

                            </div>

                            <!-- STOCK -->

                            <div class="mb-2">

                                <?php if(isset($product['stock']) && $product['stock'] > 0): ?>

                                    <span class="text-success stock">

                                        <i class="fa fa-check-circle"></i>
                                        In Stock

                                    </span>

                                <?php else: ?>

                                    <span class="text-danger stock">

                                        <i class="fa fa-times-circle"></i>
                                        Out of Stock

                                    </span>

                                <?php endif; ?>

                            </div>

                            <!-- DESCRIPTION -->

                            <p class="desc">

                                <?php
                                    echo htmlspecialchars(
                                        mb_strimwidth(
                                            $product['description']
                                            ?? 'No description available.',
                                            0,
                                            90,
                                            "..."
                                        )
                                    );
                                ?>

                            </p>

                            <!-- ACTIONS -->

                            <div class="mt-auto">

                                <div class="d-grid gap-2">

                                    <a href="product_detail.php?id=<?php echo $product['id']; ?>"
                                       class="btn btn-outline-dark">

                                        <i class="fa fa-eye"></i>
                                        View Details

                                    </a>

                                    <?php if(isset($product['stock']) && $product['stock'] > 0): ?>

                                        <form method="POST"
                                              action="cart.php">

                                            <input type="hidden"
                                                   name="product_id"
                                                   value="<?php echo $product['id']; ?>">

                                            <input type="hidden"
                                                   name="qty"
                                                   value="1">

                                            <button type="submit"
                                                    name="add_to_cart"
                                                    class="btn btn-cart text-white w-100">

                                                <i class="fa fa-cart-plus"></i>
                                                Add to Cart

                                            </button>

                                        </form>

                                    <?php else: ?>

                                        <button class="btn btn-secondary w-100"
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

                <div class="alert alert-warning text-center p-4">

                    <h5 class="mb-2">

                        <i class="fa fa-box-open"></i>
                        No Products Found

                    </h5>

                    <p class="mb-0">

                        Try changing your filters or search keyword.

                    </p>

                </div>

            </div>

        <?php endif; ?>

    </div>

</div>

<!-- Bootstrap -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>