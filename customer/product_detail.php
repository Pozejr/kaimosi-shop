<?php
// customer/product_detail.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ================= SECURITY =================

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'customer') {
    header("Location: login.php");
    exit();
}

// ================= VALIDATE PRODUCT ID =================

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {

    $_SESSION['error'] = "Invalid product selected.";

    header("Location: product_view.php");
    exit();
}

$product_id = intval($_GET['id']);

// ================= FETCH PRODUCT =================

$stmt = $conn->prepare("
    SELECT *
    FROM products
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $product_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {

    $_SESSION['error'] = "Product not found.";

    header("Location: product_view.php");
    exit();
}

$product = $result->fetch_assoc();

// ================= RELATED PRODUCTS =================

$related = $conn->prepare("
    SELECT id, name, price, image
    FROM products
    WHERE id != ?
    ORDER BY RAND()
    LIMIT 4
");

$related->bind_param("i", $product_id);
$related->execute();

$related_products = $related->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo htmlspecialchars($product['name']); ?>
        - Kaimosi Shop
    </title>

    <!-- Bootstrap -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- FontAwesome -->

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

       body{
    background:#f4f6f9;
    font-family:Segoe UI, sans-serif;
    color:#111827;
}

/* CARD */
.card{
    border:none;
    border-radius:18px;
    background:#ffffff;
    box-shadow:0 8px 22px rgba(0,0,0,0.06);
}

/* PRODUCT IMAGE */
.product-image{
    width:100%;
    height:450px;
    object-fit:cover;
    border-radius:18px;
    background:#fff;
    box-shadow:0 6px 18px rgba(0,0,0,0.06);
}

/* PRICE (PRIMARY BLUE INSTEAD OF GREEN) */
.price{
    font-size:32px;
    font-weight:700;
    color:#2563eb;
}

/* STOCK BADGES */
.stock-badge{
    font-size:13px;
    padding:8px 14px;
    border-radius:50px;
}

.badge-success{
    background:#16a34a !important;
}

.badge-danger{
    background:#111827 !important;
    color:#fff;
}

/* BUTTONS */
.btn-primary{
    background:#2563eb;
    border:none;
    border-radius:12px;
}

.btn-primary:hover{
    background:#1d4ed8;
}

.btn-secondary{
    background:#111827;
    border:none;
    border-radius:12px;
}

/* ADD TO CART BUTTON */
.btn-cart{
    background:#2563eb;
    border:none;
    padding:12px 20px;
    font-weight:600;
    border-radius:12px;
}

.btn-cart:hover{
    background:#1d4ed8;
}

/* RELATED CARD */
.related-card{
    border-radius:16px;
    transition:0.2s;
}

.related-card:hover{
    transform:translateY(-4px);
    box-shadow:0 10px 24px rgba(0,0,0,0.08);
}

/* TEXT */
.product-description{
    line-height:1.8;
    color:#4b5563;
}

/* RELATED IMAGE */
.related-card img{
    height:180px;
    object-fit:cover;
    border-radius:12px;
}

/* HEADINGS */
h1,h3,h6{
    color:#111827;
}
    </style>

</head>

<body>

<div class="container py-5">

    <!-- ALERT -->

    <?php if(isset($_SESSION['success'])): ?>

        <div class="alert alert-success alert-dismissible fade show">

            <?php
                echo htmlspecialchars($_SESSION['success']);
                unset($_SESSION['success']);
            ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>

    <!-- BACK BUTTON -->

    <a href="product_view.php"
       class="btn btn-dark mb-4">

        <i class="fa fa-arrow-left"></i>
        Back to Products

    </a>

    <!-- PRODUCT SECTION -->

    <div class="card p-4 mb-5">

        <div class="row g-4 align-items-center">

            <!-- IMAGE -->

            <div class="col-lg-6">

                <?php if(!empty($product['image'])): ?>

                    <img src="../assets/images/<?php echo htmlspecialchars($product['image']); ?>"
                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                         class="product-image shadow-sm">

                <?php else: ?>

                    <img src="../assets/images/default.png"
                         alt="No Image"
                         class="product-image shadow-sm">

                <?php endif; ?>

            </div>

            <!-- DETAILS -->

            <div class="col-lg-6">

                <h1 class="fw-bold mb-3">

                    <?php echo htmlspecialchars($product['name']); ?>

                </h1>

                <!-- STOCK STATUS -->

                <div class="mb-3">

                    <?php if(isset($product['quantity']) && $product['quantity'] > 0): ?>

                        <span class="badge bg-success stock-badge">

                            In Stock
                            (<?php echo intval($product['quantity']); ?> available)

                        </span>

                    <?php else: ?>

                        <span class="badge bg-danger stock-badge">

                            Out of Stock

                        </span>

                    <?php endif; ?>

                </div>

                <!-- PRICE -->

                <div class="price mb-4">

                    KES <?php echo number_format($product['price'], 2); ?>

                </div>

                <!-- DESCRIPTION -->

                <div class="product-description mb-4">

                    <?php
                        echo nl2br(
                            htmlspecialchars(
                                $product['description']
                                ?? 'No description available.'
                            )
                        );
                    ?>

                </div>

                <!-- ADD TO CART -->

                <?php if(isset($product['quantity']) && $product['quantity'] > 0): ?>

                    <form method="POST"
                          action="cart.php">

                        <input type="hidden"
                               name="product_id"
                               value="<?php echo $product['id']; ?>">

                        <div class="row align-items-center">

                            <div class="col-md-4 mb-3">

                                <label class="form-label fw-semibold">

                                    Quantity

                                </label>

                                <input type="number"
                                       name="qty"
                                       value="1"
                                       min="1"
                                       max="<?php echo intval($product['quantity']); ?>"
                                       class="form-control"
                                       required>

                            </div>

                        </div>

                        <button type="submit"
                                name="add_to_cart"
                                class="btn btn-cart btn-lg text-white">

                            <i class="fa fa-cart-plus"></i>
                            Add to Cart

                        </button>

                    </form>

                <?php else: ?>

                    <button class="btn btn-secondary btn-lg"
                            disabled>

                        Out of Stock

                    </button>

                <?php endif; ?>

            </div>

        </div>

    </div>

    <!-- RELATED PRODUCTS -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h3 class="fw-bold mb-0">

            Related Products

        </h3>

        <a href="product_view.php"
           class="btn btn-outline-dark btn-sm">

            View All

        </a>

    </div>

    <div class="row">

        <?php if($related_products->num_rows > 0): ?>

            <?php while($item = $related_products->fetch_assoc()): ?>

                <div class="col-md-3 mb-4">

                    <div class="card related-card h-100 p-3">

                        <?php if(!empty($item['image'])): ?>

                            <img src="../assets/images/<?php echo htmlspecialchars($item['image']); ?>"
                                 class="w-100 mb-3"
                                 alt="<?php echo htmlspecialchars($item['name']); ?>">

                        <?php else: ?>

                            <img src="../assets/images/default.png"
                                 class="w-100 mb-3"
                                 alt="No Image">

                        <?php endif; ?>

                        <h6 class="fw-bold">

                            <?php echo htmlspecialchars($item['name']); ?>

                        </h6>

                        <p class="text-success fw-bold mb-3">

                            KES <?php echo number_format($item['price'], 2); ?>

                        </p>

                        <a href="product_detail.php?id=<?php echo $item['id']; ?>"
                           class="btn btn-dark btn-sm mt-auto">

                            View Product

                        </a>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="col-12">

                <div class="alert alert-info">

                    No related products found.

                </div>

            </div>

        <?php endif; ?>

    </div>

</div>

<!-- Bootstrap -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>