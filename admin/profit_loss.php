<?php
// admin/profit_loss.php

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
// PREVENT CACHING
// =========================================

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// =========================================
// DATE FILTER
// =========================================

$start_date = $_GET['start_date'] ?? date("Y-m-01");
$end_date   = $_GET['end_date'] ?? date("Y-m-d");

// =========================================
// TOTAL REVENUE (FIXED)
// =========================================

$revenue = 0;

$revenueQuery = $conn->prepare("
    SELECT IFNULL(SUM(total), 0) AS revenue
    FROM orders
    WHERE status != 'Cancelled'
    AND DATE(created_at) BETWEEN ? AND ?
");

$revenueQuery->bind_param("ss", $start_date, $end_date);
$revenueQuery->execute();

$result = $revenueQuery->get_result();

if ($result && $row = $result->fetch_assoc()) {
    $revenue = (float)$row['revenue'];
}

$revenueQuery->close();

// =========================================
// TOTAL BUYING COST
// =========================================

$total_cost = 0;

$costQuery = $conn->prepare("
    SELECT IFNULL(SUM(total_cost), 0) AS total_cost
    FROM purchases
    WHERE DATE(created_at) BETWEEN ? AND ?
");

$costQuery->bind_param("ss", $start_date, $end_date);
$costQuery->execute();

$result = $costQuery->get_result();

if ($result && $row = $result->fetch_assoc()) {
    $total_cost = (float)$row['total_cost'];
}

$costQuery->close();

// =========================================
// GROSS PROFIT
// =========================================

$gross_profit = $revenue - $total_cost;

// =========================================
// OTHER EXPENSES (FUTURE USE)
// =========================================

$expenses = 0;

// =========================================
// NET PROFIT
// =========================================

$net_profit = $gross_profit - $expenses;

// =========================================
// LOSSES
// =========================================

$losses = ($net_profit < 0) ? abs($net_profit) : 0;

// =========================================
// RECENT SALES (FIXED)
// =========================================

$sales = $conn->prepare("
    SELECT id, total, status, created_at
    FROM orders
    WHERE status != 'Cancelled'
    AND DATE(created_at) BETWEEN ? AND ?
    ORDER BY id DESC
    LIMIT 10
");

$sales->bind_param("ss", $start_date, $end_date);
$sales->execute();

$salesResult = $sales->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Profit & Loss Report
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
}

/* =========================
   THEME (FIXED SYSTEM)
========================= */
:root{
    --primary:#2563eb;   /* blue */
    --success:#16a34a;   /* green */
    --dark:#111827;      /* navy */
    --bg:#f4f6f9;
    --card:#ffffff;
    --muted:#d1d5db;
}

/* =========================
   PAGE BACKGROUND
========================= */
body{
    background:var(--bg);
}

/* =========================
   HEADER
========================= */
.page-header{
    background:linear-gradient(135deg, var(--dark), #1f2937);
    color:#fff;
    padding:28px;
    border-radius:18px;
    margin-bottom:25px;
    box-shadow:0 6px 18px rgba(0,0,0,0.12);
}

/* =========================
   CARDS
========================= */
.card{
    border:none;
    border-radius:18px;
    background:var(--card);
    box-shadow:0 6px 18px rgba(0,0,0,0.08);
    overflow:hidden;
}

/* =========================
   KPI CARDS
========================= */
.summary-card{
    color:#fff;
    padding:25px;
    border-radius:18px;
    min-height:170px;
    box-shadow:0 6px 18px rgba(0,0,0,0.10);
    transition:0.25s ease;
}

.summary-card:hover{
    transform:translateY(-5px);
}

.summary-card h3{
    font-size:28px;
    font-weight:700;
    margin-top:10px;
}

.summary-card h5{
    font-size:14px;
    opacity:0.9;
}

/* =========================
   KPI COLORS (STRICT)
========================= */
.bg-revenue{
    background:linear-gradient(135deg,var(--primary),#1d4ed8);
}

.bg-cost{
    background:linear-gradient(135deg,#374151,#111827);
}

.bg-profit{
    background:linear-gradient(135deg,var(--success),#15803d);
}

.bg-loss{
    background:linear-gradient(135deg,#374151,#111827);
}

/* =========================
   TABLE
========================= */
.table thead{
    background:var(--dark);
    color:#fff;
}

.table th,
.table td{
    vertical-align:middle;
    padding:14px;
}

.table-hover tbody tr:hover{
    background:#f9fafb;
}

/* =========================
   FILTER
========================= */
.form-control{
    height:50px;
    border-radius:12px;
    border:1px solid var(--muted);
}

.form-control:focus{
    border-color:var(--primary);
    box-shadow:0 0 0 0.15rem rgba(37,99,235,0.15);
}

.btn-filter{
    height:50px;
    border-radius:12px;
    background:var(--primary);
    border:none;
    color:#fff;
    font-weight:600;
}

.btn-filter:hover{
    background:#1d4ed8;
}

/* =========================
   BADGES
========================= */
.badge{
    padding:7px 12px;
    border-radius:20px;
}

/* =========================
   MOBILE
========================= */
@media (max-width:768px){
    .summary-card{
        text-align:center;
    }
}
</style>

</head>

<body>

<div class="container-fluid py-4">

    <!-- PAGE HEADER -->

    <div class="page-header d-flex justify-content-between align-items-center">

        <div>

            <h2 class="mb-1">

                <i class="fa fa-chart-line"></i>
                Profit & Loss Report

            </h2>

            <p class="mb-0">

                Monitor business revenue, profits and losses

            </p>

        </div>

        <a href="dashboard.php"
           class="btn btn-light">

            <i class="fa fa-arrow-left"></i>
            Dashboard

        </a>

    </div>

    <!-- FILTER -->

    <div class="card mb-4">

        <div class="card-body">

            <form method="GET">

                <div class="row">

                    <div class="col-md-4 mb-3">

                        <label class="form-label">
                            Start Date
                        </label>

                        <input type="date"
                               name="start_date"
                               class="form-control"
                               value="<?= $start_date; ?>">

                    </div>

                    <div class="col-md-4 mb-3">

                        <label class="form-label">
                            End Date
                        </label>

                        <input type="date"
                               name="end_date"
                               class="form-control"
                               value="<?= $end_date; ?>">

                    </div>

                    <div class="col-md-4 mb-3 d-flex align-items-end">

                        <button type="submit"
                                class="btn btn-filter w-100">

                            <i class="fa fa-filter"></i>
                            Filter Report

                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <!-- SUMMARY -->

    <div class="row mb-4">

        <!-- REVENUE -->

        <div class="col-lg-3 col-md-6 mb-4">

            <div class="summary-card bg-revenue">

                <i class="fa fa-money-bill-wave fa-2x"></i>

                <h5 class="mt-3">
                    Revenue
                </h5>

                <h3>
                    KES <?= number_format($revenue, 2); ?>
                </h3>

            </div>

        </div>

        <!-- COST -->

        <div class="col-lg-3 col-md-6 mb-4">

            <div class="summary-card bg-cost">

                <i class="fa fa-cart-shopping fa-2x"></i>

                <h5 class="mt-3">
                    Buying Cost
                </h5>

                <h3>
                    KES <?= number_format($total_cost, 2); ?>
                </h3>

            </div>

        </div>

        <!-- NET PROFIT -->

        <div class="col-lg-3 col-md-6 mb-4">

            <div class="summary-card bg-profit">

                <i class="fa fa-chart-column fa-2x"></i>

                <h5 class="mt-3">
                    Net Profit
                </h5>

                <h3>
                    KES <?= number_format($net_profit, 2); ?>
                </h3>

            </div>

        </div>

        <!-- LOSSES -->

        <div class="col-lg-3 col-md-6 mb-4">

            <div class="summary-card bg-loss">

                <i class="fa fa-triangle-exclamation fa-2x"></i>

                <h5 class="mt-3">
                    Losses
                </h5>

                <h3>
                    KES <?= number_format($losses, 2); ?>
                </h3>

            </div>

        </div>

    </div>

    <!-- SALES TABLE -->

    <div class="card">

        <div class="card-header bg-dark text-white p-3">

            <h5 class="mb-0">

                <i class="fa fa-clock-rotate-left"></i>
                Recent Revenue Records

            </h5>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>

                        <tr>

                            <th>Order ID</th>
                            <th>Total Amount</th>
                            <th>Status</th>
                            <th>Date</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if($salesResult && $salesResult->num_rows > 0): ?>

                        <?php while($row = $salesResult->fetch_assoc()): ?>

                            <tr>

                                <td>

                                    #<?= $row['id']; ?>

                                </td>

                                <td>

                                    <strong>

                                        KES
                                        <?= number_format($row['total'], 2); ?>

                                    </strong>

                                </td>

                                <td>

                                    <span class="badge bg-success">

                                        <?= htmlspecialchars($row['status']); ?>

                                    </span>

                                </td>

                                <td>

                                    <?= date(
                                        "d M Y H:i",
                                        strtotime($row['created_at'])
                                    ); ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="4"
                                class="text-center text-muted py-5">

                                No revenue records found.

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