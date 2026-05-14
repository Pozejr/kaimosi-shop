<?php
session_start();
include("../config.php");
include("../functions.php");

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'staff') {
    header("Location: login.php");
    exit;
}

// STATS
$order_count = $conn->query("SELECT COUNT(*) AS total FROM orders")->fetch_assoc()['total'];
$product_count = $conn->query("SELECT COUNT(*) AS total FROM products")->fetch_assoc()['total'];
$customer_count = $conn->query("SELECT COUNT(*) AS total FROM users WHERE user_type='customer'")->fetch_assoc()['total'];
$pending_orders = $conn->query("SELECT COUNT(*) AS total FROM orders WHERE status='Pending'")->fetch_assoc()['total'];
$completed_orders = $conn->query("SELECT COUNT(*) AS total FROM orders WHERE status='Delivered'")->fetch_assoc()['total'];
$low_stock = $conn->query("SELECT COUNT(*) AS total FROM products WHERE quantity <= 5")->fetch_assoc()['total'];

$sales = $conn->query("SELECT SUM(total) AS total_sales FROM orders WHERE status='Delivered'")
        ->fetch_assoc()['total_sales'];

$total_sales = $sales ?? 0;

// RECENT ORDERS
$recent_orders = $conn->query("
    SELECT orders.id, orders.total, orders.status, orders.created_at,
           users.name AS customer_name
    FROM orders
    LEFT JOIN users ON orders.user_id = users.id
    ORDER BY orders.created_at DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Dashboard</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

/* ================= THEME ================= */
:root{
    --primary:#2563eb;
    --success:#16a34a;
    --dark:#111827;
    --bg:#f4f6f9;
    --card:#ffffff;
}

/* ================= LAYOUT ================= */
body{
    background:var(--bg);
    font-family:'Segoe UI', sans-serif;
}

/* SIDEBAR */
.sidebar{
    width:260px;
    height:100vh;
    position:fixed;
    left:0;
    top:0;
    background:var(--dark);
    color:#fff;
    padding:20px;
}

.sidebar h3{
    font-weight:700;
    margin-bottom:30px;
}

.sidebar a{
    display:block;
    padding:12px 14px;
    margin-bottom:8px;
    color:#cbd5e1;
    text-decoration:none;
    border-radius:10px;
    transition:0.2s;
}

.sidebar a:hover{
    background:rgba(255,255,255,0.08);
    color:#fff;
}

.sidebar a.active{
    background:var(--primary);
    color:#fff;
}

/* MAIN */
.main{
    margin-left:260px;
    padding:25px;
}

/* TOPBAR */
.topbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px;
}

.topbar h2{
    font-weight:700;
    color:var(--dark);
}

/* CARDS */
.card-box{
    background:var(--card);
    border-radius:16px;
    padding:20px;
    box-shadow:0 6px 18px rgba(0,0,0,0.06);
    transition:0.2s;
}

.card-box:hover{
    transform:translateY(-3px);
}

.stat-number{
    font-size:28px;
    font-weight:700;
}

/* COLORS */
.blue{color:var(--primary);}
.green{color:var(--success);}
.dark{color:var(--dark);}

/* TABLE */
.table-box{
    background:#fff;
    border-radius:16px;
    padding:20px;
    box-shadow:0 6px 18px rgba(0,0,0,0.06);
}

.badge-status{
    padding:6px 10px;
    border-radius:20px;
    font-size:12px;
}

.pending{background:#facc15;color:#000;}
.delivered{background:var(--success);color:#fff;}
.processing{background:var(--primary);color:#fff;}
.cancelled{background:#ef4444;color:#fff;}

@media(max-width:768px){
    .sidebar{display:none;}
    .main{margin-left:0;}
}

</style>
</head>

<body>

<!-- ================= SIDEBAR ================= -->
<div class="sidebar">

    <h3> Staff Panel</h3>



<a href="products.php"><i class="fa fa-box"></i> Products</a>

<a href="orders.php"><i class="fa fa-shopping-cart"></i> Orders</a>

<a href="customers.php"><i class="fa fa-users"></i> Customers</a>

<a href="add_product.php"><i class="fa fa-plus"></i> Add Product</a>

<!-- NEW LINKS -->
<a href="sales_analysis.php"><i class="fa fa-chart-line"></i> Sales Analysis</a>

<a href="stock.php"><i class="fa fa-warehouse"></i> Stock</a>

<a href="chat.php"><i class="fa fa-comments"></i> Chat</a>

<a href="logout.php"><i class="fa fa-sign-out"></i> Logout</a>

</div>

<!-- ================= MAIN ================= -->
<div class="main">

    <!-- TOPBAR -->
    <div class="topbar">
        <div>
            <h2>Staff Dashboard</h2>
            <p class="text-muted">
                Welcome <?= htmlspecialchars($_SESSION['user_name']); ?>
            </p>
        </div>

        <a href="../index.php" class="btn btn-outline-dark">
            Back to Shop
        </a>
    </div>

    <!-- STATS -->
    <div class="row g-3">

        <div class="col-md-3">
            <div class="card-box">
                <div class="text-muted">Orders</div>
                <div class="stat-number blue"><?= $order_count ?></div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card-box">
                <div class="text-muted">Products</div>
                <div class="stat-number green"><?= $product_count ?></div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card-box">
                <div class="text-muted">Customers</div>
                <div class="stat-number dark"><?= $customer_count ?></div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card-box">
                <div class="text-muted">Pending Orders</div>
                <div class="stat-number"><?= $pending_orders ?></div>
            </div>
        </div>

    </div>

    <!-- SALES -->
    <div class="row g-3 mt-1">

        <div class="col-md-4">
            <div class="card-box">
                <div class="text-muted">Completed Orders</div>
                <div class="stat-number green"><?= $completed_orders ?></div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card-box">
                <div class="text-muted">Low Stock</div>
                <div class="stat-number"><?= $low_stock ?></div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card-box">
                <div class="text-muted">Total Sales</div>
                <div class="stat-number blue">KES <?= number_format($total_sales,2) ?></div>
            </div>
        </div>

    </div>

    <!-- RECENT ORDERS -->
    <div class="table-box mt-4">

        <h5 class="mb-3">Recent Orders</h5>

        <div class="table-responsive">
            <table class="table table-hover">

                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>

                <tbody>

                <?php while($o = $recent_orders->fetch_assoc()): ?>

                    <tr>
                        <td>#<?= $o['id'] ?></td>
                        <td><?= htmlspecialchars($o['customer_name']) ?></td>
                        <td>KES <?= number_format($o['total'],2) ?></td>
                        <td>
                            <span class="badge-status <?= strtolower($o['status']) ?>">
                                <?= $o['status'] ?>
                            </span>
                        </td>
                        <td><?= date("d M Y", strtotime($o['created_at'])) ?></td>
                    </tr>

                <?php endwhile; ?>

                </tbody>

            </table>
        </div>

    </div>

</div>

</body>
</html>