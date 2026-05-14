<?php
// customer/orders.php

session_start();

require_once "../config.php";
require_once "../functions.php";

if (empty($currency)) {
    $currency = "Ksh";
}

// ================= SECURITY =================

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['user_type'] !== 'customer'
) {
    header("Location: login.php");
    exit();
}

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// ================= CUSTOMER =================

$customer_id = intval($_SESSION['user_id']);

// ================= FETCH ORDERS =================

$stmt = $conn->prepare("
    SELECT
        id,
        total,
        status,
        created_at,
        mpesa_receipt
    FROM orders
    WHERE user_id = ?
    ORDER BY created_at DESC
");

if (!$stmt) {
    die("Database error: " . $conn->error);
}

$stmt->bind_param("i", $customer_id);
if (!$stmt->execute()) {
    die("Database error: " . $stmt->error);
}

$orders = $stmt->get_result();
if ($orders === false) {
    die("Database error: " . $stmt->error);
}

// ================= STATUS COLORS =================

function getStatusBadge($status)
{
    $status = strtolower($status);

    switch ($status) {

        case 'pending':
            return 'warning';

        case 'processing':
            return 'info';

        case 'paid':
            return 'primary';

        case 'shipped':
            return 'dark';

        case 'delivered':
            return 'success';

        case 'cancelled':
            return 'danger';

        default:
            return 'secondary';
    }
}

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        My Orders - Kaimosi Shop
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
    --muted:#d1d5db;
}

body{
    background:var(--bg);
    font-family:Segoe UI, sans-serif;
    color:var(--dark);
}

/* FORCE BOOTSTRAP OVERRIDES */
.bg-primary{background:var(--primary)!important;}
.bg-success{background:var(--secondary)!important;}
.bg-dark{background:var(--dark)!important;}
.text-primary{color:var(--primary)!important;}
.text-success{color:var(--secondary)!important;}

/* CARDS */
.card{
    border:none;
    border-radius:16px;
    box-shadow:0 6px 18px rgba(0,0,0,0.06);
    background:var(--card);
}

/* BUTTONS */
.btn-primary{
    background:var(--primary);
    border:none;
}
.btn-primary:hover{background:#1d4ed8;}

.btn-success{
    background:var(--secondary);
    border:none;
}
.btn-success:hover{background:#15803d;}

.btn-dark{
    background:var(--dark);
    border:none;
}

/* TABLE HEADER */
.table thead{
    background:var(--dark);
    color:#fff;
}

/* BADGES */
.badge{
    border-radius:20px;
    padding:6px 12px;
}

/* SUMMARY CARDS */
.summary-card{
    border-radius:16px;
    padding:18px;
    color:#fff;
    box-shadow:0 6px 18px rgba(0,0,0,0.08);
}
.summary-card h2{font-weight:700;}

/* TRACKING */
.track-step.active span{
    background:var(--primary);
    color:#fff;
}


    </style>

</head>

<body>

<div class="container py-4">

    <!-- HEADER -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="page-title">
                <i class="fa-solid fa-box-open text-primary"></i>
                My Orders
            </h2>

            <p class="text-muted mb-0">
                Track and manage all your orders
            </p>

        </div>

        <a href="dashboard.php"
           class="btn btn-dark">

            <i class="fa fa-arrow-left"></i>
            Dashboard

        </a>

    </div>

    <!-- SUMMARY -->

    <div class="row mb-4">

        <div class="col-md-4 mb-3">

            <div class="summary-card" style="background:linear-gradient(135deg,#16a34a,#15803d);">
                <h6>Total Orders</h6>

                <h2>
                    <?= $orders->num_rows; ?>
                </h2>

            </div>

        </div>

        <div class="col-md-4 mb-3">

            <div class="summary-card" style="background:linear-gradient(135deg,#2563eb,#1d4ed8);">

                <h6>Completed Orders</h6>

                <h2>

                    <?php

                    $completedStmt = $conn->prepare("
                        SELECT COUNT(*) AS total
                        FROM orders
                        WHERE user_id = ?
                        AND status = 'Delivered'
                    ");
                    $completedStmt->bind_param("i", $customer_id);
                    $completedStmt->execute();
                    $completed = $completedStmt->get_result()->fetch_assoc();
                    $completedStmt->close();

                    echo $completed['total'] ?? 0;

                    ?>

                </h2>

            </div>

        </div>

        <div class="col-md-4 mb-3">

            <div class="summary-card" style="background:linear-gradient(135deg,#f59e0b,#d97706);">

                <h6>Pending Orders</h6>

                <h2>

                    <?php

                    $pendingStmt = $conn->prepare("
                        SELECT COUNT(*) AS total
                        FROM orders
                        WHERE user_id = ?
                        AND status IN ('Pending','Processing')
                    ");
                    $pendingStmt->bind_param("i", $customer_id);
                    $pendingStmt->execute();
                    $pending = $pendingStmt->get_result()->fetch_assoc();
                    $pendingStmt->close();

                    echo $pending['total'] ?? 0;

                    ?>

                </h2>

            </div>

        </div>

    </div>

    <!-- ORDERS TABLE -->

    <div class="card">

        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">

            <h5 class="mb-0">
                <i class="fa fa-shopping-bag"></i>
                Order History
            </h5>

            <a href="product_view.php"
               class="btn btn-success btn-sm">

                <i class="fa fa-store"></i>
                Shop More

            </a>

        </div>

        <div class="card-body table-responsive">

            <table class="table table-hover align-middle">

                <thead>

                    <tr>

                        <th>Order ID</th>

                        <th>Total</th>

                        <th>Status</th>

                        <th>M-Pesa</th>

                        <th>Order Date</th>

                        <th>Actions</th>

                    </tr>

                </thead>

                <tbody>

                <?php if ($orders->num_rows > 0): ?>

                    <?php while ($row = $orders->fetch_assoc()): ?>

                        <tr>

                            <td>

                                <strong>
                                    #<?= $row['id']; ?>
                                </strong>

                            </td>

                            <td class="fw-bold text-success">

                                <?= $currency . " " . number_format($row['total'], 2); ?>

                            </td>

                            <td>

                                <span class="badge bg-<?= getStatusBadge($row['status']); ?>">

                                    <?= htmlspecialchars($row['status']); ?>

                                </span>

                            </td>

                            <td>

                                <?php if (!empty($row['mpesa_receipt'])): ?>

                                    <span class="badge bg-success">

                                        <i class="fa fa-check-circle"></i>
                                        Paid

                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-danger">

                                        Unpaid

                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <?= date("d M Y h:i A", strtotime($row['created_at'])); ?>

                            </td>

                            <td class="d-flex flex-wrap gap-2">

                                <a href="order_details.php?id=<?= $row['id']; ?>"
                                   class="btn btn-info btn-sm text-white">

                                    <i class="fa fa-eye"></i>
                                    Details

                                </a>

                                <button class="btn btn-success btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#trackModal"
                                        data-id="<?= $row['id']; ?>"
                                        data-status="<?= $row['status']; ?>">

                                    <i class="fa fa-truck"></i>
                                    Track

                                </button>

                                <?php if (empty($row['mpesa_receipt'])): ?>

                                    <a href="order_confirmation.php?id=<?= $row['id']; ?>"
                                       class="btn btn-primary btn-sm">

                                        <i class="fa fa-credit-card"></i>
                                        Pay

                                    </a>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="6"
                            class="text-center py-5">

                            <img src="../assets/images/no-orders.png"
                                 width="120"
                                 class="mb-3"
                                 alt="No Orders">

                            <h5>
                                No orders found
                            </h5>

                            <p class="text-muted">
                                Start shopping to place your first order.
                            </p>

                            <a href="product_view.php"
                               class="btn btn-primary">

                                <i class="fa fa-store"></i>
                                Shop Now

                            </a>

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

<!-- TRACKING MODAL -->

<div class="modal fade"
     id="trackModal"
     tabindex="-1">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 rounded-4">

            <div class="modal-header bg-dark text-white">

                <h5 class="modal-title">

                    <i class="fa fa-truck"></i>
                    Order Tracking

                </h5>

                <button type="button"
                        class="btn-close btn-close-white"
                        data-bs-dismiss="modal"></button>

            </div>

            <div class="modal-body p-4">

                <h6 class="mb-3">

                    Order ID:
                    <strong id="trackOrderId"></strong>

                </h6>

                <div class="track">

                    <div class="track-step"
                         id="step-pending">

                        <span>1</span>

                        <div class="track-label">
                            Pending
                        </div>

                    </div>

                    <div class="track-step"
                         id="step-processing">

                        <span>2</span>

                        <div class="track-label">
                            Processing
                        </div>

                    </div>

                    <div class="track-step"
                         id="step-shipped">

                        <span>3</span>

                        <div class="track-label">
                            Shipped
                        </div>

                    </div>

                    <div class="track-step"
                         id="step-delivered">

                        <span>4</span>

                        <div class="track-label">
                            Delivered
                        </div>

                    </div>

                </div>

                <div class="mt-4 text-center">

                    <h5>

                        Current Status:

                        <span id="trackStatus"
                              class="badge bg-primary">

                        </span>

                    </h5>

                </div>

            </div>

        </div>

    </div>

</div>

<!-- Bootstrap JS -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

const trackModal = document.getElementById('trackModal');

trackModal.addEventListener('show.bs.modal', function (event) {

    const button = event.relatedTarget;

    const orderId = button.getAttribute('data-id');

    const status = button.getAttribute('data-status');

    document.getElementById('trackOrderId').textContent = "#" + orderId;

    document.getElementById('trackStatus').textContent = status;

    // Reset
    document.querySelectorAll('.track-step')
        .forEach(step => step.classList.remove('active'));

    // Activate tracking steps
    if (status === "Pending") {

        document.getElementById('step-pending')
            .classList.add('active');

    }
    else if (status === "Processing") {

        document.getElementById('step-pending')
            .classList.add('active');

        document.getElementById('step-processing')
            .classList.add('active');

    }
    else if (status === "Shipped") {

        document.getElementById('step-pending')
            .classList.add('active');

        document.getElementById('step-processing')
            .classList.add('active');

        document.getElementById('step-shipped')
            .classList.add('active');

    }
    else if (
        status === "Delivered" ||
        status === "Paid"
    ) {

        document.getElementById('step-pending')
            .classList.add('active');

        document.getElementById('step-processing')
            .classList.add('active');

        document.getElementById('step-shipped')
            .classList.add('active');

        document.getElementById('step-delivered')
            .classList.add('active');

    }

});

</script>

</body>
</html>