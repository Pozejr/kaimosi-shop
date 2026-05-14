<?php
// staff/sales_analysis.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ================= SECURITY =================

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['user_type'] !== 'staff'
) {
    header("Location: login.php");
    exit();
}

// ================= DAILY SALES =================

$dailySalesQuery = $conn->query("
    SELECT
        DATE(created_at) AS sale_date,
        COUNT(id) AS total_orders,
        SUM(total) AS total_sales
    FROM orders
    WHERE DATE(created_at) = CURDATE()
    GROUP BY DATE(created_at)
");

$dailySales = $dailySalesQuery->fetch_assoc();

// ================= WEEKLY SALES =================

$weeklySalesQuery = $conn->query("
    SELECT
        DATE(created_at) AS sale_date,
        SUM(total) AS total_sales
    FROM orders
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY sale_date ASC
");

// ================= MOST SOLD PRODUCTS =================

$mostSoldProducts = $conn->query("
    SELECT
        p.name,
        p.image,
        SUM(oi.quantity) AS total_sold,
        SUM(oi.quantity * oi.price) AS revenue
    FROM order_items oi
    LEFT JOIN products p
        ON oi.product_id = p.id
    GROUP BY oi.product_id
    ORDER BY total_sold DESC
    LIMIT 10
");

// ================= DEMAND TRENDS =================

// ================= DEMAND TRENDS =================

$demandTrends = $conn->query("
    SELECT
        p.name,
        p.quantity,
        COALESCE(SUM(oi.quantity), 0) AS sold_qty
    FROM products p
    LEFT JOIN order_items oi
        ON p.id = oi.product_id
    GROUP BY p.id
    ORDER BY sold_qty DESC
");

// ================= TOTALS =================

$totalTodaySales =
    $dailySales['total_sales'] ?? 0;

$totalTodayOrders =
    $dailySales['total_orders'] ?? 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Sales Analysis
    </title>

    <!-- Bootstrap -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Font Awesome -->

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

:root{
    --primary:#2563eb;
    --secondary:#16a34a;
    --dark:#111827;
    --bg:#f4f6f9;
    --card:#ffffff;
    --text:#111827;
    --muted:#d1d5db;
    --border:#e5e7eb;
}

body{
    background:var(--bg);
    font-family:Segoe UI, sans-serif;
    color:var(--text);
}

/* HEADER */
.page-header{
    background:var(--dark);
    color:#fff;
    padding:22px;
    border-radius:18px;
    margin-bottom:25px;
}

/* CARDS */
.card{
    border:none;
    border-radius:16px;
    background:var(--card);
    box-shadow:0 10px 25px rgba(0,0,0,0.06);
}

/* STATS */
.stats-card{
    color:#fff;
    border-radius:16px;
    padding:22px;
    position:relative;
    overflow:hidden;
}

.stats-card i{
    position:absolute;
    right:18px;
    top:18px;
    font-size:48px;
    opacity:0.15;
}

.bg-sales{
    background:linear-gradient(135deg,var(--primary),#1d4ed8);
}

.bg-orders{
    background:linear-gradient(135deg,var(--secondary),#059669);
}

/* TABLE */
.table{
    margin:0;
}

.table thead{
    background:var(--dark);
    color:#fff;
}

.table thead th{
    font-size:13px;
    position:sticky;
    top:0;
    z-index:2;
}

.table-responsive{
    max-height:420px;
    overflow-y:auto;
    border-radius:12px;
}

/* ROW HOVER */
.table tbody tr:hover{
    background:rgba(37,99,235,0.05);
}

/* IMAGE */
.product-image{
    width:52px;
    height:52px;
    object-fit:cover;
    border-radius:12px;
    border:1px solid var(--border);
}

/* BADGES */
.badge{
    padding:6px 10px;
    border-radius:999px;
    font-size:12px;
}

.trend-high{
    background:rgba(22,163,74,0.15);
    color:var(--secondary);
}

.trend-medium{
    background:rgba(37,99,235,0.15);
    color:var(--primary);
}

.trend-low{
    background:rgba(107,114,128,0.15);
    color:#6b7280;
}

/* BUTTONS */
.btn-light{
    border-radius:12px;
    font-weight:500;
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
                Sales Analysis

            </h2>

            <p class="mb-0">

                Daily sales, weekly sales and demand tracking

            </p>

        </div>

        <a href="dashboard.php"
           class="btn btn-light">

            <i class="fa fa-arrow-left"></i>
            Dashboard

        </a>

    </div>

    <!-- STATS -->

    <div class="row mb-4">

        <div class="col-md-6 mb-3">

            <div class="stats-card bg-sales">

                <i class="fa fa-money-bill-wave"></i>

                <h6>
                    Today's Sales
                </h6>

                <h2>

                    KES <?= number_format($totalTodaySales, 2); ?>

                </h2>

            </div>

        </div>

        <div class="col-md-6 mb-3">

            <div class="stats-card bg-orders">

                <i class="fa fa-shopping-cart"></i>

                <h6>
                    Today's Orders
                </h6>

                <h2>

                    <?= number_format($totalTodayOrders); ?>

                </h2>

            </div>

        </div>

    </div>

    <div class="row">

        <!-- WEEKLY SALES -->

        <div class="col-lg-6 mb-4">

            <div class="card h-100">

                <div class="card-header">

                    <h5 class="mb-0">

                        Weekly Sales

                    </h5>

                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead>

                                <tr>

                                    <th>Date</th>
                                    <th>Sales</th>

                                </tr>

                            </thead>

                            <tbody>

                            <?php if($weeklySalesQuery->num_rows > 0) : ?>

                                <?php while($week = $weeklySalesQuery->fetch_assoc()) : ?>

                                    <tr>

                                        <td>

                                            <?= date(
                                                "d M Y",
                                                strtotime($week['sale_date'])
                                            ); ?>

                                        </td>

                                        <td>

                                            <strong>

                                                KES <?= number_format($week['total_sales'], 2); ?>

                                            </strong>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else : ?>

                                <tr>

                                    <td colspan="2"
                                        class="text-center text-muted py-4">

                                        No sales data available.

                                    </td>

                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

        <!-- MOST SOLD PRODUCTS -->

        <div class="col-lg-6 mb-4">

            <div class="card h-100">

                <div class="card-header">

                    <h5 class="mb-0">

                        Most Sold Products

                    </h5>

                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead>

                                <tr>

                                    <th>Image</th>
                                    <th>Product</th>
                                    <th>Sold</th>
                                    <th>Revenue</th>

                                </tr>

                            </thead>

                            <tbody>

                            <?php if($mostSoldProducts->num_rows > 0) : ?>

                                <?php while($product = $mostSoldProducts->fetch_assoc()) : ?>

                                    <tr>

                                        <td>

                                            <img src="../assets/images/<?= htmlspecialchars($product['image']); ?>"
                                                 class="product-image">

                                        </td>

                                        <td>

                                            <strong>

                                                <?= htmlspecialchars($product['name']); ?>

                                            </strong>

                                        </td>

                                        <td>

                                            <?= number_format($product['total_sold']); ?>

                                        </td>

                                        <td>

                                            KES <?= number_format($product['revenue'], 2); ?>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else : ?>

                                <tr>

                                    <td colspan="4"
                                        class="text-center text-muted py-4">

                                        No product sales found.

                                    </td>

                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

        <!-- DEMAND TRENDS -->

        <div class="col-12">

            <div class="card">

                <div class="card-header">

                    <h5 class="mb-0">

                        Demand Trends

                    </h5>

                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead>

                                <tr>

                                    <th>Product</th>
                                    <th>Current Stock</th>
                                    <th>Sold Qty</th>
                                    <th>Demand Level</th>

                                </tr>

                            </thead>

                            <tbody>

                            <?php if($demandTrends->num_rows > 0) : ?>

                                <?php while($trend = $demandTrends->fetch_assoc()) : ?>

                                    <?php

                                    $soldQty =
                                        intval($trend['sold_qty']);

                                    if($soldQty >= 50){

                                        $demand =
                                            "High";

                                        $badge =
                                            "trend-high";

                                    } elseif($soldQty >= 20){

                                        $demand =
                                            "Medium";

                                        $badge =
                                            "trend-medium";

                                    } else {

                                        $demand =
                                            "Low";

                                        $badge =
                                            "trend-low";
                                    }

                                    ?>

                                    <tr>

                                        <td>

                                            <strong>

                                                <?= htmlspecialchars($trend['name']); ?>

                                            </strong>

                                        </td>

                                        <td>

                                            <?= intval($trend['quantity']); ?>

                                        </td>

                                        <td>

                                            <?= $soldQty; ?>

                                        </td>

                                        <td>

                                            <span class="badge <?= $badge; ?> text-white">

                                                <?= $demand; ?>

                                            </span>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else : ?>

                                <tr>

                                    <td colspan="4"
                                        class="text-center text-muted py-4">

                                        No demand analysis available.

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

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>