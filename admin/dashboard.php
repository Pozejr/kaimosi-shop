<?php
// admin/dashboard.php

session_start();

require_once "../config.php";
require_once "../functions.php";
require_once "auth.php";

// ================= ADMIN INFO =================

$admin_name = $_SESSION['user_name'] ?? 'Admin';

// ================= TOTAL COUNTS =================

// Total Orders
$total_orders = $conn->query("
    SELECT COUNT(*) AS total
    FROM orders
")->fetch_assoc()['total'] ?? 0;

// Total Customers
$total_customers = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
    WHERE user_type='customer'
")->fetch_assoc()['total'] ?? 0;

// Total Products
$total_products = $conn->query("
    SELECT COUNT(*) AS total
    FROM products
")->fetch_assoc()['total'] ?? 0;

// ================= REVENUE (FIXED) =================
// EXCLUDE ONLY CANCELLED ORDERS

$total_revenue = $conn->query("
    SELECT IFNULL(SUM(total),0) AS revenue
    FROM orders
    WHERE status != 'Cancelled'
")->fetch_assoc()['revenue'] ?? 0;

// ================= PURCHASE COST =================

$total_buying_cost = $conn->query("
    SELECT IFNULL(SUM(total_cost),0) AS total_cost
    FROM purchases
")->fetch_assoc()['total_cost'] ?? 0;

// ================= PROFIT =================

$gross_profit = $total_revenue - $total_buying_cost;

// ================= LOW STOCK (FIXED COLUMN) =================

$low_stock = $conn->query("
    SELECT COUNT(*) AS total
    FROM products
    WHERE quantity <= 5
")->fetch_assoc()['total'] ?? 0;

// ================= SALES CHART (FIXED) =================

$sales_labels = [];
$sales_data   = [];

$sales_query = $conn->query("
    SELECT
        DATE(created_at) AS order_date,
        SUM(total) AS total_sales
    FROM orders
    WHERE status != 'Cancelled'
    GROUP BY DATE(created_at)
    ORDER BY order_date ASC
    LIMIT 10
");

if ($sales_query && $sales_query->num_rows > 0) {
    while ($row = $sales_query->fetch_assoc()) {
        $sales_labels[] = date("d M", strtotime($row['order_date']));
        $sales_data[]   = (float)$row['total_sales'];
    }
}

// ================= MOST SOLD PRODUCTS =================

$product_labels = [];
$product_data   = [];

$product_query = $conn->query("
    SELECT
        p.name,
        SUM(oi.quantity) AS total_sold
    FROM order_items oi
    INNER JOIN products p ON oi.product_id = p.id
    GROUP BY oi.product_id
    ORDER BY total_sold DESC
    LIMIT 5
");

if ($product_query && $product_query->num_rows > 0) {
    while ($row = $product_query->fetch_assoc()) {
        $product_labels[] = $row['name'];
        $product_data[]   = (int)$row['total_sold'];
    }
}

// ================= RECENT ORDERS (FIXED) =================

$recent_orders = $conn->query("
    SELECT
        o.id,
        o.total,
        o.status,
        o.created_at,
        u.name AS customer_name
    FROM orders o
    INNER JOIN users u ON o.user_id = u.id
    WHERE o.status != 'Cancelled'
    ORDER BY o.id DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Admin Dashboard
    </title>

    <!-- Bootstrap -->

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    <!-- Font Awesome -->

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Chart JS -->

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>

       body{
    background:#f4f6f9;
    font-family:Arial,sans-serif;
}

/* SIDEBAR */
.sidebar{
    width:270px;
    height:100vh;
    position:fixed;
    left:0;
    top:0;
    background:#111827;
    overflow-y:auto;
    color:#fff;
    padding-top:20px;
}

.sidebar h3{
    text-align:center;
    margin-bottom:30px;
    font-weight:bold;
    color:#ffffff;
}

.sidebar a{
    display:block;
    color:#d1d5db;
    text-decoration:none;
    padding:14px 22px;
    transition:0.3s;
}

.sidebar a:hover,
.sidebar a.active{
    background:rgba(37,99,235,0.15);
    color:#ffffff;
    border-left:3px solid #2563eb;
}

/* MAIN */
.main-content{
    margin-left:270px;
    padding:25px;
}

/* TOPBAR */
.topbar{
    background:#ffffff;
    padding:18px 25px;
    border-radius:18px;
    margin-bottom:25px;
    box-shadow:0 4px 12px rgba(0,0,0,0.06);
}

/* STAT CARDS */
.stat-card{
    border:none;
    border-radius:18px;
    color:#fff;
    overflow:hidden;
    position:relative;
    box-shadow:0 4px 15px rgba(0,0,0,0.08);
}

.stat-card .card-body{
    padding:25px;
}

.stat-card i{
    position:absolute;
    right:20px;
    top:20px;
    font-size:45px;
    opacity:0.2;
}

.stat-card h2{
    font-size:30px;
    font-weight:bold;
}

/* UPDATED COLOR SYSTEM (ONLY BLUE + GREEN + NEUTRALS) */

.bg-orders{
    background:linear-gradient(135deg,#2563eb,#1d4ed8);
}

.bg-customers{
    background:linear-gradient(135deg,#16a34a,#15803d);
}

.bg-products{
    background:linear-gradient(135deg,#2563eb,#1e40af);
}

.bg-revenue{
    background:linear-gradient(135deg,#111827,#1f2937);
}

.bg-profit{
    background:linear-gradient(135deg,#16a34a,#14532d);
}

.bg-alert{
    background:linear-gradient(135deg,#374151,#111827);
}

/* CARDS */
.chart-card,
.table-card,
.quick-card{
    border:none;
    border-radius:18px;
    box-shadow:0 4px 15px rgba(0,0,0,0.08);
}

.chart-card .card-body,
.quick-card .card-body{
    padding:25px;
}

/* QUICK LINKS */
.quick-link{
    display:flex;
    align-items:center;
    justify-content:space-between;
    background:#f9fafb;
    border-radius:12px;
    padding:15px 18px;
    margin-bottom:12px;
    text-decoration:none;
    color:#111827;
    transition:0.3s;
    font-weight:bold;
    border:1px solid #e5e7eb;
}

.quick-link:hover{
    background:#2563eb;
    color:#fff;
}

/* TABLE HEADER */
.table-card .card-header{
    background:#111827;
    color:#fff;
    padding:16px 20px;
    border-radius:18px 18px 0 0 !important;
    font-weight:bold;
}

/* STATUS BADGES (REMOVED EXTRA COLORS) */
.badge-pending{
    background:#6b7280;
}

.badge-processing{
    background:#2563eb;
}

.badge-shipped{
    background:#1e40af;
}

.badge-delivered{
    background:#16a34a;
}

/* CHART SIZE */
canvas{
    width:100% !important;
    height:320px !important;
}

    </style>

</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <h3>
        Admin Panel
    </h3>

    <a href="dashboard.php" class="active">
        <i class="fa fa-home"></i>
        Dashboard
    </a>

    <a href="products.php">
        <i class="fa fa-box"></i>
        Products
    </a>

    <a href="categories.php">
        <i class="fa fa-list"></i>
        Categories
    </a>

    <a href="orders.php">
        <i class="fa fa-shopping-cart"></i>
        Orders
    </a>

    <a href="users.php">
        <i class="fa fa-users"></i>
        Users
    </a>

    <a href="purchases.php">
        <i class="fa fa-truck-loading"></i>
        Purchases
    </a>

    <a href="profit_loss.php">
        <i class="fa fa-chart-line"></i>
        Profit & Loss
    </a>

    <a href="inventory_analysis.php">
        <i class="fa fa-chart-pie"></i>
        Inventory Analysis
    </a>

    <a href="restock_alerts.php">
        <i class="fa fa-exclamation-triangle"></i>
        Restock Alerts
    </a>

    <a href="login_activity.php">
        <i class="fa fa-user-clock"></i>
        Login Activity
    </a>

    <a href="reports.php">
        <i class="fa fa-file-lines"></i>
        Reports
    </a>

    <a href="../index.php">
        <i class="fa fa-store"></i>
        Shop
    </a>

    <a href="logout.php">
        <i class="fa fa-sign-out-alt"></i>
        Logout
    </a>

</div>

<!-- MAIN -->

<div class="main-content">

    <!-- TOPBAR -->

    <div class="topbar d-flex justify-content-between align-items-center">

        <div>

            <h4 class="mb-1">
                Welcome,
                <?= htmlspecialchars($admin_name); ?>
            </h4>

            <small class="text-muted">
                <?= date("l, d M Y"); ?>
            </small>

        </div>

        <a href="logout.php"
           class="btn btn-danger">

            <i class="fa fa-sign-out-alt"></i>
            Logout

        </a>

    </div>

    <!-- STATS -->

    <div class="row g-4 mb-4">

        <div class="col-md-4 col-lg-2">

            <div class="card stat-card bg-orders">

                <div class="card-body">

                    <i class="fa fa-shopping-cart"></i>

                    <h2>
                        <?= number_format($total_orders); ?>
                    </h2>

                    <p class="mb-0">
                        Orders
                    </p>

                </div>

            </div>

        </div>

        <div class="col-md-4 col-lg-2">

            <div class="card stat-card bg-customers">

                <div class="card-body">

                    <i class="fa fa-users"></i>

                    <h2>
                        <?= number_format($total_customers); ?>
                    </h2>

                    <p class="mb-0">
                        Customers
                    </p>

                </div>

            </div>

        </div>

        <div class="col-md-4 col-lg-2">

            <div class="card stat-card bg-products">

                <div class="card-body">

                    <i class="fa fa-box"></i>

                    <h2>
                        <?= number_format($total_products); ?>
                    </h2>

                    <p class="mb-0">
                        Products
                    </p>

                </div>

            </div>

        </div>

        <div class="col-md-4 col-lg-2">

            <div class="card stat-card bg-revenue">

                <div class="card-body">

                    <i class="fa fa-money-bill-wave"></i>

                    <h2>
                        <?= number_format($total_revenue, 0); ?>
                    </h2>

                    <p class="mb-0">
                        Revenue
                    </p>

                </div>

            </div>

        </div>

        <div class="col-md-4 col-lg-2">

            <div class="card stat-card bg-profit">

                <div class="card-body">

                    <i class="fa fa-chart-line"></i>

                    <h2>
                        <?= number_format($gross_profit, 0); ?>
                    </h2>

                    <p class="mb-0">
                        Gross Profit
                    </p>

                </div>

            </div>

        </div>

        <div class="col-md-4 col-lg-2">

            <div class="card stat-card bg-alert">

                <div class="card-body">

                    <i class="fa fa-exclamation-triangle"></i>

                    <h2>
                        <?= number_format($low_stock); ?>
                    </h2>

                    <p class="mb-0">
                        Low Stock
                    </p>

                </div>

            </div>

        </div>

    </div>

    <!-- QUICK LINKS -->

    <div class="row g-4 mb-4">

        <div class="col-lg-4">

            <div class="card quick-card">

                <div class="card-body">

                    <h5 class="mb-4">
                        Quick Access
                    </h5>

                    <a href="purchases.php" class="quick-link">
                        <span>
                            <i class="fa fa-truck-loading"></i>
                            Purchases
                        </span>
                        <i class="fa fa-arrow-right"></i>
                    </a>

                    <a href="profit_loss.php" class="quick-link">
                        <span>
                            <i class="fa fa-chart-line"></i>
                            Profit & Loss
                        </span>
                        <i class="fa fa-arrow-right"></i>
                    </a>

                    <a href="inventory_analysis.php" class="quick-link">
                        <span>
                            <i class="fa fa-chart-pie"></i>
                            Inventory Analysis
                        </span>
                        <i class="fa fa-arrow-right"></i>
                    </a>

                    <a href="restock_alerts.php" class="quick-link">
                        <span>
                            <i class="fa fa-exclamation-circle"></i>
                            Restock Alerts
                        </span>
                        <i class="fa fa-arrow-right"></i>
                    </a>

                </div>

            </div>

        </div>

        <!-- SALES CHART -->

        <div class="col-lg-8">

            <div class="card chart-card">

                <div class="card-body">

                    <h5 class="mb-4">
                        📈 Sales Overview
                    </h5>

                    <canvas id="salesChart"></canvas>

                </div>

            </div>

        </div>

    </div>

    <!-- CHARTS -->

    <div class="row g-4 mb-4">

        <div class="col-lg-6">

            <div class="card chart-card">

                <div class="card-body">

                    <h5 class="mb-4">
                        🛒 Most Sold Products
                    </h5>

                    <canvas id="productsChart"></canvas>

                </div>

            </div>

        </div>

        <div class="col-lg-6">

            <div class="card chart-card">

                <div class="card-body">

                    <h5 class="mb-4">
                        💰 Revenue vs Buying Cost
                    </h5>

                    <canvas id="profitChart"></canvas>

                </div>

            </div>

        </div>

    </div>

    <!-- RECENT ORDERS -->

    <div class="card table-card">

        <div class="card-header">
            Recent Orders
        </div>

        <div class="table-responsive">

            <table class="table table-hover mb-0">

                <thead>

                    <tr>

                        <th>#</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Date</th>

                    </tr>

                </thead>

                <tbody>

                <?php if ($recent_orders && $recent_orders->num_rows > 0): ?>

                    <?php while($order = $recent_orders->fetch_assoc()): ?>

                        <?php

                        $status = strtolower($order['status']);

                        $badgeClass = "bg-secondary";

                        if ($status == "pending") {
                            $badgeClass = "badge-pending";
                        }

                        elseif ($status == "processing") {
                            $badgeClass = "badge-processing";
                        }

                        elseif ($status == "shipped") {
                            $badgeClass = "badge-shipped";
                        }

                        elseif ($status == "delivered") {
                            $badgeClass = "badge-delivered";
                        }

                        ?>

                        <tr>

                            <td>
                                #<?= $order['id']; ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($order['customer_name']); ?>
                            </td>

                            <td>
                                KES <?= number_format($order['total'], 2); ?>
                            </td>

                            <td>

                                <span class="badge <?= $badgeClass; ?>">

                                    <?= htmlspecialchars($order['status']); ?>

                                </span>

                            </td>

                            <td>
                                <?= date("d M Y", strtotime($order['created_at'])); ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="5"
                            class="text-center py-4 text-muted">

                            No orders found.

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<!-- CHARTS -->
<script>

// SALES CHART
new Chart(document.getElementById('salesChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($sales_labels); ?>,
        datasets: [{
            label: 'Sales',
            data: <?= json_encode($sales_data); ?>,

            borderColor: '#2563eb',
            backgroundColor: 'rgba(37,99,235,0.12)',

            pointBackgroundColor: '#2563eb',
            pointBorderColor: '#ffffff',
            pointRadius: 4,

            fill: true,
            tension: 0.4
        }]
    }
});


// PRODUCTS CHART
new Chart(document.getElementById('productsChart'), {
    type: 'pie',
    data: {
        labels: <?= json_encode($product_labels); ?>,
        datasets: [{
            data: <?= json_encode($product_data); ?>,

            backgroundColor: [
                '#2563eb', // primary blue
                '#16a34a', // green (success)
                '#1d4ed8', // deep blue variant
                '#111827', // dark navy
                '#93c5fd'  // soft blue accent
            ]
        }]
    }
});


// PROFIT CHART
new Chart(document.getElementById('profitChart'), {
    type: 'bar',
    data: {
        labels: ['Revenue', 'Buying Cost', 'Gross Profit'],
        datasets: [{
            data: [
                <?= $total_revenue; ?>,
                <?= $total_buying_cost; ?>,
                <?= $gross_profit; ?>
            ],

            backgroundColor: [
                '#16a34a', // revenue (positive)
                '#111827', // cost (neutral dark)
                '#2563eb'  // profit (primary highlight)
            ]
        }]
    }
});

</script>


</body>
</html>