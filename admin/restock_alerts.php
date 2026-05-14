<?php
// admin/restock_alerts.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// =========================================
// SECURITY
// =========================================

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['user_type'] !== 'admin'
) {
    header("Location: login.php");
    exit();
}

// =========================================
// LOW STOCK LIMIT
// =========================================

$restock_limit = 5;

// =========================================
// FETCH LOW STOCK PRODUCTS
// =========================================

$products = $conn->query("
    SELECT
        id,
        name,
        price,
        quantity,
        image,
        created_at
    FROM products
    WHERE quantity <= {$restock_limit}
    ORDER BY quantity ASC, name ASC
");

// =========================================
// TOTAL ALERTS
// =========================================

$total_alerts = ($products)
    ? $products->num_rows
    : 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Restock Alerts
    </title>

    <!-- Bootstrap -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Font Awesome -->

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

        body{
    background:#f4f6f9;
    font-family:Arial, sans-serif;
}

/* PAGE HEADER */
.page-header{
    background:#111827;
    color:#ffffff;
    padding:20px;
    border-radius:16px;
    margin-bottom:25px;
    box-shadow:0 6px 18px rgba(0,0,0,0.08);
}

/* CARDS */
.card{
    border:none;
    border-radius:16px;
    box-shadow:0 6px 18px rgba(0,0,0,0.08);
    overflow:hidden;
}

.card-header{
    background:#111827;
    color:#ffffff;
    border-bottom:none;
}

/* TABLE */
.table thead{
    background:#111827;
    color:#ffffff;
}

.table tbody tr:hover{
    background:#f1f5f9;
}

/* IMAGE */
.product-image{
    width:65px;
    height:65px;
    object-fit:cover;
    border-radius:12px;
    border:1px solid #e5e7eb;
}

/* BADGES (CLEAN BLUE/GREEN SYSTEM) */
.badge-low{
    background:#111827;
    font-size:13px;
    padding:8px 14px;
    border-radius:999px;
    font-weight:600;
}

/* STATUS COLORS */
.badge-critical{
    background:#111827;
    color:#ffffff;
}

.badge-low-state{
    background:#2563eb;
    color:#ffffff;
}

.badge-normal{
    background:#16a34a;
    color:#ffffff;
}

/* SUMMARY BOX */
.summary-box{
    background:linear-gradient(135deg,#2563eb,#1d4ed8);
    color:#ffffff;
    border-radius:16px;
    padding:20px;
    margin-bottom:25px;
    box-shadow:0 6px 18px rgba(0,0,0,0.08);
}

/* RESTOCK BUTTON */
.btn-restock{
    background:#2563eb;
    color:#ffffff;
    border:none;
    border-radius:10px;
    padding:8px 14px;
    font-weight:600;
    text-decoration:none;
}

.btn-restock:hover{
    background:#1d4ed8;
    color:#ffffff;
}

/* EMPTY STATE */
.empty-box{
    padding:60px 20px;
}

/* FOOTER */
.footer{
    margin-top:50px;
    padding:20px;
    text-align:center;
    background:#111827;
    color:#ffffff;
    border-radius:12px;
}

.footer span{
    color:#16a34a;
    font-weight:bold;
}

    </style>

</head>

<body>

<div class="container-fluid py-4">

    <!-- PAGE HEADER -->

    <div class="page-header d-flex justify-content-between align-items-center">

        <div>

            <h2 class="mb-1">

                <i class="fa fa-triangle-exclamation"></i>
                Restock Alerts

            </h2>

            <p class="mb-0">

                Products running low on quantity

            </p>

        </div>

        <a href="dashboard.php"
           class="btn btn-light">

            <i class="fa fa-arrow-left"></i>
            Dashboard

        </a>

    </div>

    <!-- SUMMARY -->

    <div class="summary-box">

        <div class="d-flex justify-content-between align-items-center">

            <div>

                <h3 class="mb-1">

                    <?= $total_alerts; ?>

                </h3>

                <p class="mb-0">

                    Products Need Restocking

                </p>

            </div>

            <div>

                <i class="fa fa-box-open fa-3x"></i>

            </div>

        </div>

    </div>

    <!-- PRODUCTS TABLE -->

    <div class="card">

        <div class="card-header">

            <h5 class="mb-0">

                <i class="fa fa-warehouse"></i>
                Low Quantity Products

            </h5>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>

                        <tr>

                            <th>ID</th>
                            <th>Image</th>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity Left</th>
                            <th>Added Date</th>
                            <th>Action</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if($products && $products->num_rows > 0): ?>

                        <?php while($row = $products->fetch_assoc()): ?>

                            <?php

                                $qty = intval($row['quantity']);

                                if ($qty <= 2) {

                                    $stockText = "Critical";

                                } elseif ($qty <= 5) {

                                    $stockText = "Low";

                                } else {

                                    $stockText = "Normal";
                                }

                            ?>

                            <tr>

                                <td>

                                    #<?= $row['id']; ?>

                                </td>

                                <td>

                                    <?php if(
                                        !empty($row['image']) &&
                                        file_exists("../assets/images/" . $row['image'])
                                    ): ?>

                                        <img src="../assets/images/<?= htmlspecialchars($row['image']); ?>"
                                             class="product-image"
                                             alt="<?= htmlspecialchars($row['name']); ?>">

                                    <?php else: ?>

                                        <div class="text-muted">
                                            No Image
                                        </div>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <strong>

                                        <?= htmlspecialchars($row['name']); ?>

                                    </strong>

                                </td>

                                <td>

                                    KES <?= number_format($row['price'], 2); ?>

                                </td>

                                <td>

                                    <span class="badge badge-low text-white">

                                        <?= $qty; ?>
                                        Left
                                        (<?= $stockText; ?>)

                                    </span>

                                </td>

                                <td>

                                    <?= date(
                                        "d M Y",
                                        strtotime($row['created_at'])
                                    ); ?>

                                </td>

                                <td>

                                    <a href="purchases.php"
                                       class="btn btn-restock">

                                        <i class="fa fa-plus"></i>
                                        Restock

                                    </a>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="7"
                                class="text-center text-muted empty-box">

                                <i class="fa fa-circle-check fa-3x text-success mb-3"></i>

                                <h5 class="mt-3">

                                    All Products Are Well Stocked

                                </h5>

                                <p class="mb-0">

                                    No products currently require restocking.

                                </p>

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>
<!-- FOOTER -->
<div class="container">
    <div class="footer">
        © <?= date("Y"); ?> 
        <span>Quantum Hydra Technologies</span>
        — All Rights Reserved
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>