<?php
// staff/orders.php

session_start();
include("../config.php");
include("../functions.php");

// ================= SECURITY =================
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'staff') {
    header("Location: login.php");
    exit;
}

$message = "";

// ================= UPDATE ORDER STATUS =================
if (isset($_GET['id']) && isset($_GET['status'])) {

    $order_id = intval($_GET['id']);
    $new_status = trim($_GET['status']);

    $allowed_status = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

    if (in_array($new_status, $allowed_status)) {

        // Check if order exists
        $check = runQuery(
            $conn,
            "SELECT id FROM orders WHERE id=?",
            [$order_id],
            "i"
        );

        if ($check->num_rows > 0) {

            runQuery(
                $conn,
                "UPDATE orders SET status=? WHERE id=?",
                [$new_status, $order_id],
                "si"
            );

            header("Location: orders.php?success=Order+updated+successfully");
            exit;

        } else {
            $message = "❌ Order not found.";
        }

    } else {
        $message = "❌ Invalid order status.";
    }
}

// ================= SEARCH FILTER =================
$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['filter_status'] ?? '');

// ================= FETCH ORDERS =================
$sql = "
    SELECT 
        o.id,
        o.total,
        o.status,
        o.created_at,
        u.name AS customer_name,
        u.email,
        u.phone
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE 1
";

$params = [];
$types = "";

// Search by customer name, email or order ID
if (!empty($search)) {
    $sql .= " AND (
        u.name LIKE ?
        OR u.email LIKE ?
        OR o.id LIKE ?
    )";

    $search_param = "%" . $search . "%";

    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;

    $types .= "sss";
}

// Filter by status
if (!empty($status_filter)) {
    $sql .= " AND o.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

$sql .= " ORDER BY o.created_at DESC";

if (!empty($params)) {
    $orders = runQuery($conn, $sql, $params, $types);
} else {
    $orders = $conn->query($sql);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Staff Panel</title>

    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

    <style>

    :root{
        --primary:#2563eb;
        --bg:#f4f6f9;
        --card:#ffffff;
        --text:#111827;
        --muted:#6b7280;
        --border:#e5e7eb;
    }

    body{
        background:var(--bg);
        font-family: 'Segoe UI', sans-serif;
    }

    h2{
        color:var(--text);
        font-weight:700;
    }

    .small-text{
        font-size:13px;
        color:var(--muted);
    }

    .top-actions{
        display:flex;
        justify-content:space-between;
        align-items:center;
        flex-wrap:wrap;
        gap:10px;
        margin-bottom:10px;
    }

    .card-box{
        border:none;
        border-radius:16px;
        background:var(--card);
        box-shadow:0 8px 25px rgba(0,0,0,0.06);
        overflow:hidden;
    }

    .card-body{
        padding:20px;
    }

    /* FORM */
    .form-control{
        border-radius:12px;
        border:1px solid var(--border);
        height:45px;
    }

    .form-control:focus{
        border-color:var(--primary);
        box-shadow:0 0 0 3px rgba(37,99,235,0.15);
    }

    .btn{
        border-radius:12px;
        font-weight:500;
    }

    .btn-primary{
        background:var(--primary);
        border:none;
    }

    .btn-primary:hover{
        background:#1d4ed8;
    }

    /* TABLE */
    .table{
        margin:0;
        background:#fff;
    }

    .table th{
        background:#111827;
        color:#fff;
        border:none !important;
        font-weight:500;
        font-size:14px;
    }

    .table td{
        vertical-align:middle !important;
        border-color:#f1f1f1;
        font-size:14px;
    }

    /* STATUS BADGES (modern soft style) */
    .badge{
        padding:8px 12px;
        border-radius:999px;
        font-size:12px;
        font-weight:600;
    }

    .badge-warning{
        background:rgba(245,158,11,0.15);
        color:#b45309;
    }

    .badge-info{
        background:rgba(37,99,235,0.12);
        color:var(--primary);
    }

    .badge-primary{
        background:rgba(37,99,235,0.18);
        color:var(--primary);
    }

    .badge-success{
        background:rgba(22,163,74,0.15);
        color:#16a34a;
    }

    .badge-danger{
        background:rgba(220,38,38,0.12);
        color:#dc2626;
    }

    .badge-secondary{
        background:#e5e7eb;
        color:#374151;
    }

    /* ACTION BUTTONS */
    .btn-sm{
        border-radius:10px;
        padding:5px 10px;
        font-size:12px;
    }

    .btn-dark{
        background:#111827;
        border:none;
    }

    .btn-dark:hover{
        background:#1f2937;
    }

    .btn-info{
        background:#2563eb;
        border:none;
    }

    .btn-info:hover{
        background:#1d4ed8;
    }

    .btn-success{
        background:#16a34a;
        border:none;
    }

    .btn-success:hover{
        background:#15803d;
    }

    .btn-danger{
        background:#dc2626;
        border:none;
    }

    .btn-danger:hover{
        background:#b91c1c;
    }

    /* CARD SHADOW HOVER */
    .card-box{
        transition:0.25s ease;
    }

    .card-box:hover{
        transform:translateY(-2px);
        box-shadow:0 12px 30px rgba(0,0,0,0.08);
    }
    .table-scroll{
    max-height: 500px;
    overflow-y: auto;
    border-radius: 12px;
}

/* sticky header for better UX */
.table thead th{
    position: sticky;
    top: 0;
    z-index: 2;
}

</style>
    </style>
</head>
<body>

<div class="container mt-4">

    <div class="top-actions mb-3">
        <div>
            <h2>📦 Manage Orders</h2>
            <p class="small-text mb-0">
                Staff Order Management Panel
            </p>
        </div>

        <div>
            <a href="dashboard.php" class="btn btn-secondary">
                ← Dashboard
            </a>
        </div>
    </div>

    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($_GET['success']); ?>
        </div>
    <?php endif; ?>

    <?php if(!empty($message)): ?>
        <div class="alert alert-danger">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <!-- SEARCH + FILTER -->
    <div class="card card-box mb-4">
        <div class="card-body">

            <form method="GET">

                <div class="row">

                    <div class="col-md-5 mb-2">
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            placeholder="Search by customer name, email or order ID"
                            value="<?php echo htmlspecialchars($search); ?>"
                        >
                    </div>

                    <div class="col-md-3 mb-2">
                        <select name="filter_status" class="form-control">
                            <option value="">All Status</option>

                            <option value="Pending"
                                <?php if($status_filter=="Pending") echo "selected"; ?>>
                                Pending
                            </option>

                            <option value="Processing"
                                <?php if($status_filter=="Processing") echo "selected"; ?>>
                                Processing
                            </option>

                            <option value="Shipped"
                                <?php if($status_filter=="Shipped") echo "selected"; ?>>
                                Shipped
                            </option>

                            <option value="Delivered"
                                <?php if($status_filter=="Delivered") echo "selected"; ?>>
                                Delivered
                            </option>

                            <option value="Cancelled"
                                <?php if($status_filter=="Cancelled") echo "selected"; ?>>
                                Cancelled
                            </option>
                        </select>
                    </div>

                    <div class="col-md-4 mb-2">
                        <button type="submit" class="btn btn-primary">
                            🔍 Search
                        </button>

                        <a href="orders.php" class="btn btn-outline-secondary">
                            Reset
                        </a>
                    </div>

                </div>

            </form>

        </div>
    </div>

    <!-- ORDERS TABLE -->
    <div class="card card-box">
        <div class="card-body">
            <div class="table-scroll">

                <table class="table table-bordered table-hover">

                    <thead class="thead-dark">
                        <tr>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Contact</th>
                            <th>Total (<?php echo $currency; ?>)</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th width="260">Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($orders && $orders->num_rows > 0): ?>

                        <?php while($row = $orders->fetch_assoc()): ?>

                            <?php
                                $badgeClass = "secondary";

                                switch ($row['status']) {
                                    case "Pending":
                                        $badgeClass = "warning";
                                        break;

                                    case "Processing":
                                        $badgeClass = "info";
                                        break;

                                    case "Shipped":
                                        $badgeClass = "primary";
                                        break;

                                    case "Delivered":
                                        $badgeClass = "success";
                                        break;

                                    case "Cancelled":
                                        $badgeClass = "danger";
                                        break;
                                }
                            ?>

                            <tr>

                                <td>
                                    <strong>#<?php echo $row['id']; ?></strong>
                                </td>

                                <td>
                                    <strong>
                                        <?php echo htmlspecialchars($row['customer_name']); ?>
                                    </strong>
                                </td>

                                <td>
                                    <div>
                                        <?php echo htmlspecialchars($row['email']); ?>
                                    </div>

                                    <small class="text-muted">
                                        <?php echo htmlspecialchars($row['phone']); ?>
                                    </small>
                                </td>

                                <td>
                                    <strong>
                                        <?php echo number_format($row['total'], 2); ?>
                                    </strong>
                                </td>

                                <td>
                                    <span class="badge badge-<?php echo $badgeClass; ?>">
                                        <?php echo htmlspecialchars($row['status']); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php
                                        echo date(
                                            "d M Y h:i A",
                                            strtotime($row['created_at'])
                                        );
                                    ?>
                                </td>

                                <td>

                                    <a href="view_order.php?id=<?php echo $row['id']; ?>"
                                    class="btn btn-sm btn-dark mb-1">
                                    👁 View
                                    </a>

                                    <?php if($row['status'] == 'Pending'): ?>

                                        <a href="orders.php?id=<?php echo $row['id']; ?>&status=Processing"
                                        class="btn btn-sm btn-info mb-1"
                                        onclick="return confirm('Mark order as Processing?')">
                                        Processing
                                        </a>

                                    <?php elseif($row['status'] == 'Processing'): ?>

                                        <a href="orders.php?id=<?php echo $row['id']; ?>&status=Shipped"
                                        class="btn btn-sm btn-primary mb-1"
                                        onclick="return confirm('Mark order as Shipped?')">
                                        Shipped
                                        </a>

                                    <?php elseif($row['status'] == 'Shipped'): ?>

                                        <a href="orders.php?id=<?php echo $row['id']; ?>&status=Delivered"
                                        class="btn btn-sm btn-success mb-1"
                                        onclick="return confirm('Mark order as Delivered?')">
                                        Delivered
                                        </a>

                                    <?php elseif($row['status'] == 'Delivered'): ?>

                                        <span class="text-success font-weight-bold">
                                            ✔ Completed
                                        </span>

                                    <?php endif; ?>

                                    <?php if($row['status'] != 'Cancelled' && $row['status'] != 'Delivered'): ?>

                                        <a href="orders.php?id=<?php echo $row['id']; ?>&status=Cancelled"
                                        class="btn btn-sm btn-danger mb-1"
                                        onclick="return confirm('Cancel this order?')">
                                        Cancel
                                        </a>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="text-center">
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

</body>
</html>