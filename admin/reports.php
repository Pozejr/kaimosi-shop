<?php
// admin/reports.php

session_start();

require_once "../config.php";
require_once "../functions.php";
require_once "../tcpdf/tcpdf.php";

// =====================================================
// SECURITY
// =====================================================

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['user_type'] !== 'admin'
) {

    header("Location: login.php");
    exit();
}

// =====================================================
// PREVENT CACHE
// =====================================================

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// =====================================================
// CSRF TOKEN
// =====================================================

if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));
}

// =====================================================
// FILTERS
// =====================================================

$from_date =
    $_GET['from_date'] ?? '';

$to_date =
    $_GET['to_date'] ?? '';

$report_type =
    $_GET['report_type'] ?? 'sales';

// =====================================================
// DATE FILTERS
// =====================================================

$dateFilterOrders = "";
$dateFilterPurchases = "";
$dateFilterLogs = "";

$params = [];
$types = "";

if (
    !empty($from_date) &&
    !empty($to_date)
) {

    $dateFilterOrders =
        " WHERE DATE(o.created_at) BETWEEN ? AND ? ";

    $dateFilterPurchases =
        " WHERE DATE(pu.created_at) BETWEEN ? AND ? ";

    $dateFilterLogs =
        " WHERE DATE(l.login_time) BETWEEN ? AND ? ";

    $params[] = $from_date;
    $params[] = $to_date;

    $types = "ss";
}

// =====================================================
// DASHBOARD STATS
// =====================================================

$total_sales = 0;

$salesStatQuery = "
    SELECT
        IFNULL(SUM(total),0) AS total
    FROM orders
";

if (
    !empty($from_date) &&
    !empty($to_date)
) {

    $salesStatQuery .= "
        WHERE DATE(created_at)
        BETWEEN ? AND ?
    ";
}

$stmt = $conn->prepare($salesStatQuery);

if (!empty($params)) {

    $stmt->bind_param(
        $types,
        ...$params
    );
}

$stmt->execute();

$total_sales =
    $stmt
    ->get_result()
    ->fetch_assoc()['total'];

// =====================================================

$total_orders = 0;

$orderQuery = "
    SELECT
        COUNT(*) AS total
    FROM orders
";

if (
    !empty($from_date) &&
    !empty($to_date)
) {

    $orderQuery .= "
        WHERE DATE(created_at)
        BETWEEN ? AND ?
    ";
}

$stmt = $conn->prepare($orderQuery);

if (!empty($params)) {

    $stmt->bind_param(
        $types,
        ...$params
    );
}

$stmt->execute();

$total_orders =
    $stmt
    ->get_result()
    ->fetch_assoc()['total'];

// =====================================================

$total_customers =
    $conn->query("
        SELECT COUNT(*) AS total
        FROM users
        WHERE user_type='customer'
    ")
    ->fetch_assoc()['total'];

// =====================================================

$total_products =
    $conn->query("
        SELECT COUNT(*) AS total
        FROM products
    ")
    ->fetch_assoc()['total'];

// =====================================================

$total_purchases =
    $conn->query("
        SELECT
            IFNULL(SUM(total_cost),0) AS total
        FROM purchases
    ")
    ->fetch_assoc()['total'];

// =====================================================

$low_stock =
    $conn->query("
        SELECT COUNT(*) AS total
        FROM products
        WHERE quantity <= 5
    ")
    ->fetch_assoc()['total'];

// =====================================================

$total_logins =
    $conn->query("
        SELECT COUNT(*) AS total
        FROM login_logs
    ")
    ->fetch_assoc()['total'];

// =====================================================
// SALES REPORT
// =====================================================

$salesQuery = "
    SELECT
        o.id,
        o.total,
        o.status,
        o.created_at,
        u.name AS customer_name
    FROM orders o
    LEFT JOIN users u
        ON o.user_id = u.id
    $dateFilterOrders
    ORDER BY o.id DESC
";

$salesStmt =
    $conn->prepare($salesQuery);

if (!empty($params)) {

    $salesStmt->bind_param(
        $types,
        ...$params
    );
}

$salesStmt->execute();

$sales =
    $salesStmt->get_result();

// =====================================================
// PURCHASES REPORT
// =====================================================

$purchaseQuery = "
    SELECT
        pu.*,
        p.name AS product_name,
        u.name AS admin_name
    FROM purchases pu
    LEFT JOIN products p
        ON pu.product_id = p.id
    LEFT JOIN users u
        ON pu.purchased_by = u.id
    $dateFilterPurchases
    ORDER BY pu.id DESC
";

$purchaseStmt =
    $conn->prepare($purchaseQuery);

if (!empty($params)) {

    $purchaseStmt->bind_param(
        $types,
        ...$params
    );
}

$purchaseStmt->execute();

$purchases =
    $purchaseStmt->get_result();

// =====================================================
// PRODUCTS REPORT
// =====================================================

$products =
    $conn->query("
        SELECT
            id,
            name,
            price,
            quantity,
            created_at
        FROM products
        ORDER BY id DESC
    ");

// =====================================================
// CUSTOMERS REPORT
// =====================================================

$customers =
    $conn->query("
        SELECT
            id,
            name,
            email,
            created_at
        FROM users
        WHERE user_type='customer'
        ORDER BY id DESC
    ");

// =====================================================
// LOGIN ACTIVITY REPORT
// =====================================================

$logsQuery = "
    SELECT
        l.*,
        u.name,
        u.email
    FROM login_logs l
    LEFT JOIN users u
        ON l.user_id = u.id
    $dateFilterLogs
    ORDER BY l.id DESC
";

$logsStmt =
    $conn->prepare($logsQuery);

if (!empty($params)) {

    $logsStmt->bind_param(
        $types,
        ...$params
    );
}

$logsStmt->execute();

$logs =
    $logsStmt->get_result();

// =====================================================
// PDF DOWNLOAD
// =====================================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['download_pdf'])
) {

    // =================================================
    // CSRF VALIDATION
    // =================================================

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token']
        )
    ) {

        die("Invalid CSRF token.");
    }

    $selected_report =
        $_POST['selected_report'];

    // =================================================
    // CREATE PDF
    // =================================================

    $pdf = new TCPDF();

    $pdf->SetCreator("Inventory System");
    $pdf->SetAuthor("Admin");
    $pdf->SetTitle("System Report");

    $pdf->AddPage();

    $pdf->SetFont(
        'helvetica',
        'B',
        18
    );

    $pdf->Cell(
        0,
        10,
        strtoupper($selected_report) . " REPORT",
        0,
        1,
        'C'
    );

    $pdf->Ln(5);

    $pdf->SetFont(
        'helvetica',
        '',
        11
    );

    $pdf->Cell(
        0,
        10,
        "Generated: " .
        date("d M Y H:i:s"),
        0,
        1
    );

    $pdf->Ln(5);

    $html = "";

    // =================================================
    // SALES PDF
    // =================================================

    if ($selected_report === "sales") {

        $pdfSalesStmt =
            $conn->prepare($salesQuery);

        if (!empty($params)) {

            $pdfSalesStmt->bind_param(
                $types,
                ...$params
            );
        }

        $pdfSalesStmt->execute();

        $pdfSales =
            $pdfSalesStmt->get_result();

        $html .= "
        <table border='1' cellpadding='5'>

            <thead>

                <tr style='background-color:#111827;color:#ffffff;'>

                    <th>ID</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Date</th>

                </tr>

            </thead>

            <tbody>
        ";

        while ($row = $pdfSales->fetch_assoc()) {

            $html .= "
            <tr>

                <td>#{$row['id']}</td>

                <td>
                    " .
                    htmlspecialchars($row['customer_name']) .
                "
                </td>

                <td>
                    KES " .
                    number_format($row['total'],2) .
                "
                </td>

                <td>
                    " .
                    htmlspecialchars($row['status']) .
                "
                </td>

                <td>
                    {$row['created_at']}
                </td>

            </tr>
            ";
        }

        $html .= "</tbody></table>";
    }

    // =================================================
    // PURCHASES PDF
    // =================================================

    elseif ($selected_report === "purchases") {

        $pdfPurchaseStmt =
            $conn->prepare($purchaseQuery);

        if (!empty($params)) {

            $pdfPurchaseStmt->bind_param(
                $types,
                ...$params
            );
        }

        $pdfPurchaseStmt->execute();

        $pdfPurchases =
            $pdfPurchaseStmt->get_result();

        $html .= "
        <table border='1' cellpadding='5'>

            <thead>

                <tr style='background-color:#111827;color:#ffffff;'>

                    <th>ID</th>
                    <th>Product</th>
                    <th>Qty</th>
                    <th>Total Cost</th>
                    <th>Admin</th>
                    <th>Date</th>

                </tr>

            </thead>

            <tbody>
        ";

        while ($row = $pdfPurchases->fetch_assoc()) {

            $html .= "
            <tr>

                <td>#{$row['id']}</td>

                <td>
                    " .
                    htmlspecialchars($row['product_name']) .
                "
                </td>

                <td>
                    {$row['quantity']}
                </td>

                <td>
                    KES " .
                    number_format($row['total_cost'],2) .
                "
                </td>

                <td>
                    " .
                    htmlspecialchars($row['admin_name']) .
                "
                </td>

                <td>
                    {$row['created_at']}
                </td>

            </tr>
            ";
        }

        $html .= "</tbody></table>";
    }

    // =================================================
    // PRODUCTS PDF
    // =================================================

    elseif ($selected_report === "products") {

        $pdfProducts =
            $conn->query("
                SELECT
                    id,
                    name,
                    price,
                    quantity
                FROM products
                ORDER BY id DESC
            ");

        $html .= "
        <table border='1' cellpadding='5'>

            <thead>

                <tr style='background-color:#111827;color:#ffffff;'>

                    <th>ID</th>
                    <th>Name</th>
                    <th>Price</th>
                    <th>Quantity</th>

                </tr>

            </thead>

            <tbody>
        ";

        while ($row = $pdfProducts->fetch_assoc()) {

            $html .= "
            <tr>

                <td>#{$row['id']}</td>

                <td>
                    " .
                    htmlspecialchars($row['name']) .
                "
                </td>

                <td>
                    KES " .
                    number_format($row['price'],2) .
                "
                </td>

                <td>
                    {$row['quantity']}
                </td>

            </tr>
            ";
        }

        $html .= "</tbody></table>";
    }

    // =================================================
    // CUSTOMERS PDF
    // =================================================

    elseif ($selected_report === "customers") {

        $pdfCustomers =
            $conn->query("
                SELECT
                    id,
                    name,
                    email,
                    created_at
                FROM users
                WHERE user_type='customer'
                ORDER BY id DESC
            ");

        $html .= "
        <table border='1' cellpadding='5'>

            <thead>

                <tr style='background-color:#111827;color:#ffffff;'>

                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Joined</th>

                </tr>

            </thead>

            <tbody>
        ";

        while ($row = $pdfCustomers->fetch_assoc()) {

            $html .= "
            <tr>

                <td>#{$row['id']}</td>

                <td>
                    " .
                    htmlspecialchars($row['name']) .
                "
                </td>

                <td>
                    " .
                    htmlspecialchars($row['email']) .
                "
                </td>

                <td>
                    {$row['created_at']}
                </td>

            </tr>
            ";
        }

        $html .= "</tbody></table>";
    }

    // =================================================
    // LOGIN ACTIVITY PDF
    // =================================================

    elseif ($selected_report === "login_logs") {

        $pdfLogsStmt =
            $conn->prepare($logsQuery);

        if (!empty($params)) {

            $pdfLogsStmt->bind_param(
                $types,
                ...$params
            );
        }

        $pdfLogsStmt->execute();

        $pdfLogs =
            $pdfLogsStmt->get_result();

        $html .= "
        <table border='1' cellpadding='4'>

            <thead>

                <tr style='background-color:#111827;color:#ffffff;'>

                    <th>ID</th>
                    <th>User</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>IP Address</th>
                    <th>Login Time</th>
                    <th>Logout Time</th>
                    <th>Status</th>

                </tr>

            </thead>

            <tbody>
        ";

        while ($row = $pdfLogs->fetch_assoc()) {

            $logout =
                $row['logout_time'] ??
                'Still Online';

            $html .= "
            <tr>

                <td>#{$row['id']}</td>

                <td>
                    " .
                    htmlspecialchars($row['name']) .
                "
                </td>

                <td>
                    " .
                    htmlspecialchars($row['email']) .
                "
                </td>

                <td>
                    {$row['user_type']}
                </td>

                <td>
                    {$row['ip_address']}
                </td>

                <td>
                    {$row['login_time']}
                </td>

                <td>
                    {$logout}
                </td>

                <td>
                    {$row['status']}
                </td>

            </tr>
            ";
        }

        $html .= "</tbody></table>";
    }

    // =================================================
    // OUTPUT PDF
    // =================================================

    $pdf->writeHTML(
        $html,
        true,
        false,
        true,
        false,
        ''
    );

    $pdf->Output(
        $selected_report . "_report.pdf",
        "D"
    );

    exit();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Reports & Analytics
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <style>

        body{
    background:#f4f6f9;
}

/* PRIMARY NAVBAR */
.navbar,
.page-header,
.card-header{
    background:#111827 !important;
    color:#fff !important;
}

/* PRIMARY BUTTON */
.btn-primary,
.btn-success{
    background:#0f766e !important;
    border:none !important;
}

.btn-primary:hover,
.btn-success:hover{
    background:#0b5f58 !important;
}

/* SECONDARY BUTTON */
.btn-dark{
    background:#2563eb !important;
    border:none !important;
}

.btn-dark:hover{
    background:#1e4ed8 !important;
}

/* WARNING / ACCENTS */
.btn-warning{
    background:#ea580c !important;
    border:none !important;
    color:#fff !important;
}

/* TABLE HEADER */
.table thead{
    background:#111827 !important;
    color:#fff !important;
}

/* CARDS */
.card{
    border:none;
    border-radius:15px;
    box-shadow:0 4px 15px rgba(0,0,0,0.08);
}

    </style>

</head>

<body>

<div class="container-fluid py-4">

    <!-- HEADER -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="fw-bold">

                <i class="fa fa-chart-line"></i>
                Reports & Analytics

            </h2>

            <p class="text-muted mb-0">

                Download and manage all business reports

            </p>

        </div>

        <a href="dashboard.php"
           class="btn btn-dark">

            <i class="fa fa-arrow-left"></i>
            Dashboard

        </a>

    </div>

    <!-- STATS -->

    <div class="row g-4 mb-4">

        <div class="col-lg-2">

            <div class="stats-card bg-sales">

                <h6>Total Sales</h6>

                <h3>
                    KES <?= number_format($total_sales, 2); ?>
                </h3>

            </div>

        </div>

        <div class="col-lg-2">

            <div class="stats-card bg-orders">

                <h6>Orders</h6>

                <h3>
                    <?= $total_orders; ?>
                </h3>

            </div>

        </div>

        <div class="col-lg-2">

            <div class="stats-card bg-customers">

                <h6>Customers</h6>

                <h3>
                    <?= $total_customers; ?>
                </h3>

            </div>

        </div>

        <div class="col-lg-2">

            <div class="stats-card bg-products">

                <h6>Products</h6>

                <h3>
                    <?= $total_products; ?>
                </h3>

            </div>

        </div>

        <div class="col-lg-2">

            <div class="stats-card bg-purchases">

                <h6>Purchases</h6>

                <h3>
                    KES <?= number_format($total_purchases, 0); ?>
                </h3>

            </div>

        </div>

        <div class="col-lg-2">

            <div class="stats-card bg-stock">

                <h6>Low Stock</h6>

                <h3>
                    <?= $low_stock; ?>
                </h3>

            </div>

        </div>

    </div>

    <!-- FILTER -->

    <div class="card mb-4">

        <div class="card-body">

            <form method="GET">

                <div class="row">

                    <div class="col-md-3 mb-3">

                        <label class="form-label">
                            Report Type
                        </label>

                        <select
                            name="report_type"
                            class="form-select"
                        >

                            <option value="sales"
                                <?= $report_type === 'sales' ? 'selected' : ''; ?>>
                                Sales Report
                            </option>

                            <option value="purchases"
                                <?= $report_type === 'purchases' ? 'selected' : ''; ?>>
                                Purchases Report
                            </option>

                            <option value="products"
                                <?= $report_type === 'products' ? 'selected' : ''; ?>>
                                Products Report
                            </option>

                            <option value="customers"
                                <?= $report_type === 'customers' ? 'selected' : ''; ?>>
                                Customers Report
                            </option>

                            <option value="login_logs"
                                <?= $report_type === 'login_logs' ? 'selected' : ''; ?>>
                                Login Activity Report
                            </option>

                        </select>

                    </div>

                    <div class="col-md-3 mb-3">

                        <label class="form-label">
                            From Date
                        </label>

                        <input type="date"
                               name="from_date"
                               value="<?= htmlspecialchars($from_date); ?>"
                               class="form-control">

                    </div>

                    <div class="col-md-3 mb-3">

                        <label class="form-label">
                            To Date
                        </label>

                        <input type="date"
                               name="to_date"
                               value="<?= htmlspecialchars($to_date); ?>"
                               class="form-control">

                    </div>

                    <div class="col-md-3 mb-3 d-flex align-items-end gap-2">

                        <button type="submit"
                                class="btn btn-primary">

                            <i class="fa fa-filter"></i>
                            Filter

                        </button>

                        <a href="reports.php"
                           class="btn btn-secondary">

                            Reset

                        </a>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <!-- REPORT TABLE -->

    <div class="card">

        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">

            <h5 class="mb-0">

                <i class="fa fa-table"></i>

                <?= ucfirst(str_replace('_', ' ', $report_type)); ?> Report

            </h5>

            <form method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= $_SESSION['csrf_token']; ?>">

                <input type="hidden"
                       name="selected_report"
                       value="<?= $report_type; ?>">

                <button type="submit"
                        name="download_pdf"
                        class="btn btn-success btn-sm">

                    <i class="fa fa-download"></i>
                    Download PDF

                </button>

            </form>

        </div>

        <div class="card-body table-responsive">

            <!-- LOGIN LOGS -->

            <?php if ($report_type === "login_logs") : ?>

                <table class="table table-hover align-middle">

                    <thead>

                        <tr>

                            <th>ID</th>
                            <th>User</th>
                            <th>Role</th>
                            <th>IP Address</th>
                            <th>Login Time</th>
                            <th>Logout Time</th>
                            <th>Status</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php while($row = $logs->fetch_assoc()) : ?>

                        <tr>

                            <td>
                                #<?= $row['id']; ?>
                            </td>

                            <td>

                                <strong>
                                    <?= htmlspecialchars($row['name']); ?>
                                </strong>

                                <br>

                                <small>
                                    <?= htmlspecialchars($row['email']); ?>
                                </small>

                            </td>

                            <td>
                                <?= htmlspecialchars($row['user_type']); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['ip_address']); ?>
                            </td>

                            <td>
                                <?= $row['login_time']; ?>
                            </td>

                            <td>
                                <?= $row['logout_time'] ?? 'Still Online'; ?>
                            </td>

                            <td>

                                <?php if($row['status'] === 'online') : ?>

                                    <span class="badge bg-success">
                                        Online
                                    </span>

                                <?php else : ?>

                                    <span class="badge bg-secondary">
                                        Offline
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                    </tbody>

                </table>

            <?php endif; ?>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>