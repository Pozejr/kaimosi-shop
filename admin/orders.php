<?php
// admin/orders.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ================= SECURITY =================

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {

    header("Location: login.php");
    exit();
}

// Prevent browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// CSRF Token
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ================= HANDLE ORDER STATUS UPDATE =================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order'])) {

    // Validate CSRF
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    $order_id = intval($_POST['order_id']);
    $status   = trim($_POST['status']);

    $allowed_status = [
        'Pending',
        'Processing',
        'Shipped',
        'Delivered',
        'Cancelled'
    ];

    if (!in_array($status, $allowed_status)) {

        $_SESSION['error'] = "Invalid order status.";

    } else {

        // Check if order exists
        $check = $conn->prepare("
            SELECT id
            FROM orders
            WHERE id = ?
            LIMIT 1
        ");

        $check->bind_param("i", $order_id);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows === 0) {

            $_SESSION['error'] = "Order not found.";

        } else {

            $update = $conn->prepare("
                UPDATE orders
                SET status = ?
                WHERE id = ?
            ");

            $update->bind_param("si", $status, $order_id);

            if ($update->execute()) {

                $_SESSION['success'] =
                    "Order #{$order_id} updated successfully.";

            } else {

                $_SESSION['error'] =
                    "Failed to update order.";
            }

            $update->close();
        }

        $check->close();
    }

    header("Location: orders.php");
    exit();
}

// ================= FETCH ORDERS =================

$sql = "
    SELECT
        o.id,
        o.total,
        o.status,
        o.created_at,
        u.name AS customer_name,
        u.email AS customer_email
    FROM orders o
    INNER JOIN users u
        ON o.user_id = u.id
    ORDER BY o.id DESC
";

$orders = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Orders</title>

    <!-- Bootstrap -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- FontAwesome -->

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

        body{
    background:#f4f6f9;
    font-family:Arial, sans-serif;
}

/* CARD */
.card{
    border:none;
    border-radius:16px;
    box-shadow:0 6px 18px rgba(0,0,0,0.08);
    overflow:hidden;
}

/* HEADER */
h2{
    color:#111827;
}

/* TABLE HEADER */
.table thead{
    background:#111827;
    color:#ffffff;
}

.table tbody tr:hover{
    background:#f1f5f9;
}

/* STATUS BADGES (CLEAN BLUE/GREEN SYSTEM) */
.status-badge{
    padding:6px 12px;
    border-radius:999px;
    font-size:13px;
    font-weight:600;
}

/* STATUS COLORS */
.Pending{
    background:#111827;
    color:#ffffff;
}

.Processing{
    background:#2563eb;
    color:#ffffff;
}

.Shipped{
    background:#1d4ed8;
    color:#ffffff;
}

.Delivered{
    background:#16a34a;
    color:#ffffff;
}

.Cancelled{
    background:#374151;
    color:#ffffff;
}

/* FORM */
.form-select{
    border-radius:10px;
    border:1px solid #e5e7eb;
}

.form-select:focus{
    border-color:#2563eb;
    box-shadow:0 0 0 0.2rem rgba(37,99,235,0.15);
}

/* PRIMARY BUTTON */
.btn-primary{
    background:#2563eb;
    border:none;
    border-radius:8px;
}

.btn-primary:hover{
    background:#1d4ed8;
}

/* BACK BUTTON */
.btn-dark{
    background:#111827;
    border:none;
    border-radius:10px;
}

/* ALERTS */
.alert-success{
    background:#16a34a;
    color:#ffffff;
    border:none;
}

.alert-danger{
    background:#111827;
    color:#ffffff;
    border:none;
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

<div class="container py-4">

    <!-- HEADER -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <h2 class="fw-bold">
                <i class="fa-solid fa-box"></i>
                Manage Orders
            </h2>

            <p class="text-muted mb-0">
                View and manage customer orders
            </p>
        </div>

        <a href="dashboard.php"
           class="btn btn-dark">

            <i class="fa fa-arrow-left"></i>
            Dashboard

        </a>

    </div>

    <!-- ALERTS -->

    <?php if(isset($_SESSION['success'])) : ?>

        <div class="alert alert-success alert-dismissible fade show">

            <?= htmlspecialchars($_SESSION['success']); ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>

        </div>

        <?php unset($_SESSION['success']); ?>

    <?php endif; ?>

    <?php if(isset($_SESSION['error'])) : ?>

        <div class="alert alert-danger alert-dismissible fade show">

            <?= htmlspecialchars($_SESSION['error']); ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>

        </div>

        <?php unset($_SESSION['error']); ?>

    <?php endif; ?>

    <!-- ORDERS TABLE -->

    <div class="card">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>

                        <tr>

                            <th>#ID</th>
                            <th>Customer</th>
                            <th>Email</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th width="220">Action</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($orders && $orders->num_rows > 0) : ?>

                        <?php while($order = $orders->fetch_assoc()) : ?>

                            <tr>

                                <td>
                                    #<?= $order['id']; ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($order['customer_name']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($order['customer_email']); ?>
                                </td>

                                <td>
                                    KES <?= number_format($order['total'], 2); ?>
                                </td>

                                <td>

                                    <span class="status-badge <?= $order['status']; ?>">

                                        <?= htmlspecialchars($order['status']); ?>

                                    </span>

                                </td>

                                <td>

                                    <?= date(
                                        "d M Y H:i",
                                        strtotime($order['created_at'])
                                    ); ?>

                                </td>

                                <td>

                                    <form method="POST"
                                          class="d-flex gap-2">

                                        <!-- CSRF -->

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= $_SESSION['csrf_token']; ?>">

                                        <!-- ORDER ID -->

                                        <input type="hidden"
                                               name="order_id"
                                               value="<?= $order['id']; ?>">

                                        <!-- STATUS -->

                                        <select name="status"
                                                class="form-select form-select-sm"
                                                required>

                                            <?php

                                            $statuses = [
                                                'Pending',
                                                'Processing',
                                                'Shipped',
                                                'Delivered',
                                                'Cancelled'
                                            ];

                                            foreach ($statuses as $status):

                                            ?>

                                                <option value="<?= $status; ?>"
                                                    <?= ($order['status'] === $status)
                                                        ? 'selected'
                                                        : ''; ?>>

                                                    <?= $status; ?>

                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <!-- BUTTON -->

                                        <button type="submit"
                                                name="update_order"
                                                class="btn btn-primary btn-sm">

                                            <i class="fa fa-save"></i>

                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else : ?>

                        <tr>

                            <td colspan="7"
                                class="text-center text-muted py-4">

                                No orders found.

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