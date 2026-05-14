<?php
// admin/inventory_analysis.php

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
// SETTINGS
// =========================================

$low_stock_limit   = 10;
$overstock_limit   = 100;
$fast_moving_sales = 20;
$slow_moving_sales = 5;

// =========================================
// FAST MOVING PRODUCTS
// =========================================

$fast_products = $conn->query("
    SELECT
        p.id,
        p.name,
        p.quantity,
        IFNULL(SUM(oi.quantity),0) AS total_sold
    FROM products p
    LEFT JOIN order_items oi
        ON oi.product_id = p.id
    GROUP BY p.id
    HAVING total_sold >= {$fast_moving_sales}
    ORDER BY total_sold DESC
");

// =========================================
// SLOW MOVING PRODUCTS
// =========================================

$slow_products = $conn->query("
    SELECT
        p.id,
        p.name,
        p.quantity,
        IFNULL(SUM(oi.quantity),0) AS total_sold
    FROM products p
    LEFT JOIN order_items oi
        ON oi.product_id = p.id
    GROUP BY p.id
    HAVING total_sold <= {$slow_moving_sales}
    ORDER BY total_sold ASC
");

// =========================================
// OVERSTOCKED PRODUCTS
// =========================================

$overstocked = $conn->query("
    SELECT
        id,
        name,
        quantity
    FROM products
    WHERE quantity >= {$overstock_limit}
    ORDER BY quantity DESC
");

// =========================================
// LOW STOCK PRODUCTS
// =========================================

$low_stock = $conn->query("
    SELECT
        id,
        name,
        quantity
    FROM products
    WHERE quantity <= {$low_stock_limit}
    ORDER BY quantity ASC
");

// =========================================
// DEMAND ANALYSIS
// =========================================

$demand = $conn->query("
    SELECT
        p.id,
        p.name,
        p.quantity,
        IFNULL(SUM(oi.quantity),0) AS total_sold,

        CASE

            WHEN IFNULL(SUM(oi.quantity),0) >= {$fast_moving_sales}
            THEN 'High Demand'

            WHEN IFNULL(SUM(oi.quantity),0) >= 6
            THEN 'Medium Demand'

            ELSE 'Low Demand'

        END AS demand_level

    FROM products p

    LEFT JOIN order_items oi
        ON oi.product_id = p.id

    GROUP BY p.id

    ORDER BY total_sold DESC
");

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Inventory Analysis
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
    font-family:'Segoe UI', sans-serif;
    color:#111827;
}

/* THEME */
:root{
    --primary:#2563eb;
    --dark:#111827;
    --success:#16a34a;
    --bg:#f4f6f9;
    --card:#ffffff;
    --muted:#d1d5db;
}

/* HEADER */
.page-header{
    background:linear-gradient(135deg, var(--dark), #1f2937);
    color:#fff;
    padding:22px;
    border-radius:16px;
    margin-bottom:25px;
    box-shadow:0 6px 18px rgba(0,0,0,0.10);
}

/* CARDS */
.card{
    border:none;
    border-radius:16px;
    background:var(--card);
    box-shadow:0 6px 18px rgba(0,0,0,0.06);
    overflow:hidden;
}

.card-header{
    background:var(--dark);
    color:#fff;
    border:none;
    font-weight:600;
}

/* SUMMARY CARDS */
.summary-card{
    background:#fff;
    border-radius:16px;
    padding:18px;
    box-shadow:0 6px 18px rgba(0,0,0,0.06);
    height:100%;
}

.summary-card h3{
    color:var(--primary);
    font-weight:700;
}

.summary-card p{
    color:#6b7280;
    margin:0;
}

/* TABLE */
.table thead{
    background:var(--dark);
    color:#fff;
}

.table th,
.table td{
    padding:14px;
    vertical-align:middle;
}

.table tbody tr:hover{
    background:#f1f5f9;
}

/* BADGES (STRICT SYSTEM) */
.badge-fast{
    background:var(--success);
    color:#fff;
    border-radius:999px;
    padding:6px 10px;
}

.badge-slow{
    background:#374151;
    color:#fff;
    border-radius:999px;
    padding:6px 10px;
}

.badge-overstock{
    background:var(--primary);
    color:#fff;
    border-radius:999px;
    padding:6px 10px;
}

.badge-low{
    background:var(--dark);
    color:#fff;
    border-radius:999px;
    padding:6px 10px;
}

/* DEMAND */
.badge-demand-high{
    background:var(--success);
    color:#fff;
}

.badge-demand-medium{
    background:var(--primary);
    color:#fff;
}

.badge-demand-low{
    background:#374151;
    color:#fff;
}

/* BUTTON */
.btn-light{
    border-radius:10px;
    font-weight:600;
}

/* TEXT */
h2,h5{
    font-weight:700;
}

    </style>

</head>

<body>

<div class="container-fluid py-4">

    <!-- HEADER -->

    <div class="page-header d-flex justify-content-between align-items-center">

        <div>

            <h2 class="mb-1">

                <i class="fa fa-chart-line"></i>
                Inventory Analysis

            </h2>

            <p class="mb-0">

                Analyze inventory movement and product demand

            </p>

        </div>

        <a href="dashboard.php"
           class="btn btn-light">

            <i class="fa fa-arrow-left"></i>
            Dashboard

        </a>

    </div>

    <!-- SUMMARY -->

    <div class="row mb-4">

        <div class="col-lg-3 col-md-6 mb-3">

            <div class="summary-card bg-green">

                <h3>
                    <?= $fast_products->num_rows; ?>
                </h3>

                <p class="mb-0">
                    Fast Moving Products
                </p>

            </div>

        </div>

        <div class="col-lg-3 col-md-6 mb-3">

            <div class="summary-card bg-orange">

                <h3>
                    <?= $slow_products->num_rows; ?>
                </h3>

                <p class="mb-0">
                    Slow Moving Products
                </p>

            </div>

        </div>

        <div class="col-lg-3 col-md-6 mb-3">

            <div class="summary-card bg-blue">

                <h3>
                    <?= $overstocked->num_rows; ?>
                </h3>

                <p class="mb-0">
                    Overstocked Products
                </p>

            </div>

        </div>

        <div class="col-lg-3 col-md-6 mb-3">

            <div class="summary-card bg-red">

                <h3>
                    <?= $low_stock->num_rows; ?>
                </h3>

                <p class="mb-0">
                    Low Stock Alerts
                </p>

            </div>

        </div>

    </div>

    <!-- FAST & SLOW MOVING -->

    <div class="row">

        <!-- FAST -->

        <div class="col-lg-6">

            <div class="card">

                <div class="card-header">

                    <h5 class="mb-0">

                        <i class="fa fa-fire"></i>
                        Fast Moving Products

                    </h5>

                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-hover">

                            <thead>

                                <tr>

                                    <th>Product</th>
                                    <th>Quantity</th>
                                    <th>Total Sold</th>

                                </tr>

                            </thead>

                            <tbody>

                            <?php if($fast_products->num_rows > 0): ?>

                                <?php while($row = $fast_products->fetch_assoc()): ?>

                                    <tr>

                                        <td>
                                            <?= htmlspecialchars($row['name']); ?>
                                        </td>

                                        <td>
                                            <?= $row['quantity']; ?>
                                        </td>

                                        <td>

                                            <span class="badge badge-fast text-white">

                                                <?= $row['total_sold']; ?>

                                            </span>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="3"
                                        class="text-center text-muted">

                                        No fast moving products found.

                                    </td>

                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

        <!-- SLOW -->

        <div class="col-lg-6">

            <div class="card">

                <div class="card-header">

                    <h5 class="mb-0">

                        <i class="fa fa-clock"></i>
                        Slow Moving Products

                    </h5>

                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-hover">

                            <thead>

                                <tr>

                                    <th>Product</th>
                                    <th>Quantity</th>
                                    <th>Total Sold</th>

                                </tr>

                            </thead>

                            <tbody>

                            <?php if($slow_products->num_rows > 0): ?>

                                <?php while($row = $slow_products->fetch_assoc()): ?>

                                    <tr>

                                        <td>
                                            <?= htmlspecialchars($row['name']); ?>
                                        </td>

                                        <td>
                                            <?= $row['quantity']; ?>
                                        </td>

                                        <td>

                                            <span class="badge badge-slow text-white">

                                                <?= $row['total_sold']; ?>

                                            </span>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="3"
                                        class="text-center text-muted">

                                        No slow moving products found.

                                    </td>

                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- OVERSTOCK & LOW STOCK -->

    <div class="row">

        <!-- OVERSTOCK -->

        <div class="col-lg-6">

            <div class="card">

                <div class="card-header">

                    <h5 class="mb-0">

                        <i class="fa fa-boxes-stacked"></i>
                        Overstocked Products

                    </h5>

                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-hover">

                            <thead>

                                <tr>

                                    <th>Product</th>
                                    <th>Quantity</th>

                                </tr>

                            </thead>

                            <tbody>

                            <?php if($overstocked->num_rows > 0): ?>

                                <?php while($row = $overstocked->fetch_assoc()): ?>

                                    <tr>

                                        <td>
                                            <?= htmlspecialchars($row['name']); ?>
                                        </td>

                                        <td>

                                            <span class="badge badge-overstock text-white">

                                                <?= $row['quantity']; ?>

                                            </span>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="2"
                                        class="text-center text-muted">

                                        No overstocked products found.

                                    </td>

                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

        <!-- LOW STOCK -->

        <div class="col-lg-6">

            <div class="card">

                <div class="card-header">

                    <h5 class="mb-0">

                        <i class="fa fa-triangle-exclamation"></i>
                        Low Stock Alerts

                    </h5>

                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-hover">

                            <thead>

                                <tr>

                                    <th>Product</th>
                                    <th>Quantity</th>

                                </tr>

                            </thead>

                            <tbody>

                            <?php if($low_stock->num_rows > 0): ?>

                                <?php while($row = $low_stock->fetch_assoc()): ?>

                                    <tr>

                                        <td>
                                            <?= htmlspecialchars($row['name']); ?>
                                        </td>

                                        <td>

                                            <span class="badge badge-low text-white">

                                                <?= $row['quantity']; ?>

                                            </span>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="2"
                                        class="text-center text-muted">

                                        No low stock alerts.

                                    </td>

                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- DEMAND ANALYSIS -->

    <div class="card">

        <div class="card-header">

            <h5 class="mb-0">

                <i class="fa fa-chart-column"></i>
                Product Demand Levels

            </h5>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>

                        <tr>

                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Total Sold</th>
                            <th>Demand Level</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if($demand->num_rows > 0): ?>

                        <?php while($row = $demand->fetch_assoc()): ?>

                            <?php

                                $badgeClass = "badge-demand-low";

                                if($row['demand_level'] === 'High Demand'){

                                    $badgeClass = "badge-demand-high";

                                } elseif($row['demand_level'] === 'Medium Demand'){

                                    $badgeClass = "badge-demand-medium";
                                }

                            ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($row['name']); ?>
                                </td>

                                <td>
                                    <?= $row['quantity']; ?>
                                </td>

                                <td>
                                    <?= $row['total_sold']; ?>
                                </td>

                                <td>

                                    <span class="badge <?= $badgeClass; ?> text-white">

                                        <?= $row['demand_level']; ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="4"
                                class="text-center text-muted">

                                No demand data available.

                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>