<?php
// staff/customers.php
session_start();
include("../config.php");
include("../functions.php");

// ✅ Ensure staff is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'staff') {
    header("Location: login.php");
    exit;
}

// Handle search
$search = trim($_GET['search'] ?? '');

// Fetch customers
if (!empty($search)) {
    $search_param = "%" . $search . "%";

    $stmt = $conn->prepare("
        SELECT id, name, email, phone, status, created_at
        FROM users
        WHERE user_type='customer'
        AND (name LIKE ? OR email LIKE ? OR phone LIKE ?)
        ORDER BY id DESC
    ");
    $stmt->bind_param("sss", $search_param, $search_param, $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $stmt = $conn->prepare("
        SELECT id, name, email, phone, status, created_at
        FROM users
        WHERE user_type='customer'
        ORDER BY id DESC
    ");
    $stmt->execute();
    $result = $stmt->get_result();
}

// Count customers
$count_result = $conn->query("SELECT COUNT(*) AS total FROM users WHERE user_type='customer'");
$total_customers = $count_result->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers - Staff Panel</title>

    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

    <style>
    body{
        background:#f4f6f9;
        font-family:'Segoe UI', sans-serif;
        color:#111827;
    }

    /* PAGE HEADER */
    .page-header{
        display:flex;
        justify-content:space-between;
        align-items:center;
        margin-bottom:25px;
        padding:18px 22px;
        background:#ffffff;
        border-radius:14px;
        box-shadow:0 6px 18px rgba(0,0,0,0.06);
    }

    .page-header h2{
        font-weight:700;
        margin:0;
        color:#111827;
    }

    .page-header p{
        margin:0;
        color:#6b7280;
    }

    /* STATS CARD */
    .stats-card{
        background:linear-gradient(135deg,#2563eb,#1d4ed8);
        color:#fff;
        border-radius:16px;
        padding:22px;
        margin-bottom:20px;
        box-shadow:0 10px 25px rgba(37,99,235,0.25);
        transition:0.3s ease;
    }

    .stats-card:hover{
        transform:translateY(-3px);
    }

    .stats-card h2{
        font-size:34px;
        font-weight:800;
        margin:0;
    }

    .stats-card h4{
        margin-bottom:6px;
        font-weight:600;
        opacity:0.95;
    }

    /* TABLE CONTAINER */
    .table-container{
        background:#ffffff;
        border-radius:16px;
        padding:20px;
        box-shadow:0 8px 20px rgba(0,0,0,0.06);
    }

    /* TABLE */
    .table{
        margin-bottom:0;
    }

    .table thead{
        background:#111827;
        color:#fff;
    }

    .table thead th{
        border:none !important;
        font-weight:600;
        padding:14px;
    }

    .table td{
        vertical-align:middle;
        padding:14px;
        border-color:#eef2f7;
    }

    .table-hover tbody tr:hover{
        background:#f1f5f9;
        transition:0.2s;
    }

    /* SEARCH */
    .search-box{
        max-width:380px;
    }

    .input-group .form-control{
        border-radius:12px 0 0 12px;
        padding:12px;
    }

    .input-group .btn{
        border-radius:0 12px 12px 0;
        background:#2563eb;
        border:none;
    }

    .input-group .btn:hover{
        background:#1d4ed8;
    }

    /* BADGES */
    .badge-active{
        background:#16a34a;
        color:#fff;
        padding:6px 12px;
        border-radius:999px;
        font-size:12px;
        font-weight:600;
    }

    .badge-inactive{
        background:#111827;
        color:#fff;
        padding:6px 12px;
        border-radius:999px;
        font-size:12px;
        font-weight:600;
    }

    /* CUSTOMER CELL */
    .customer-info{
        display:flex;
        align-items:center;
        gap:10px;
    }

    .customer-avatar{
        width:42px;
        height:42px;
        border-radius:12px;
        background:#2563eb;
        color:#fff;
        display:flex;
        align-items:center;
        justify-content:center;
        font-weight:700;
        box-shadow:0 6px 14px rgba(37,99,235,0.25);
    }

    /* BUTTONS */
    .btn{
        border-radius:10px;
        font-weight:500;
    }

    .btn-info{
        background:#2563eb;
        border:none;
    }

    .btn-info:hover{
        background:#1d4ed8;
    }

    .btn-warning{
        background:#16a34a;
        border:none;
        color:#fff;
    }

    .btn-warning:hover{
        background:#12833a;
        color:#fff;
    }

    .btn-danger{
        border-radius:10px;
    }

    /* RESPONSIVE FEEL */
    @media(max-width:768px){
        .page-header{
            flex-direction:column;
            align-items:flex-start;
            gap:10px;
        }
    }
</style>
    </style>
</head>
<body>

<div class="container-fluid mt-4">

    <!-- Header -->
    <div class="page-header">
        <div>
            <h2 class="mb-1">👥 Registered Customers</h2>
            <p class="text-muted">Manage all customer accounts</p>
        </div>

        <div>
            <a href="dashboard.php" class="btn btn-secondary">
                ← Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-card">
        <h4>Total Customers</h4>
        <h2><?php echo number_format($total_customers); ?></h2>
    </div>

    <!-- Search -->
    <div class="table-container mb-4">
        <form method="GET">
            <div class="input-group search-box">
                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Search customer..."
                    value="<?php echo htmlspecialchars($search); ?>"
                >

                <div class="input-group-append">
                    <button class="btn btn-primary">
                        🔍 Search
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Customers Table -->
    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-hover table-bordered">

                <thead class="thead-dark">
                    <tr>
                        <th>#ID</th>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th width="180">Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($result->num_rows > 0): ?>

                    <?php while ($customer = $result->fetch_assoc()): ?>

                        <?php
                            $status = strtolower($customer['status'] ?? 'active');

                            $initial = strtoupper(substr($customer['name'], 0, 1));
                        ?>

                        <tr>

                            <td>
                                <strong>#<?php echo $customer['id']; ?></strong>
                            </td>

                            <td>
                                <div class="customer-info">
                                    <div class="customer-avatar">
                                        <?php echo $initial; ?>
                                    </div>

                                    <div>
                                        <strong>
                                            <?php echo htmlspecialchars($customer['name']); ?>
                                        </strong>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($customer['email']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($customer['phone']); ?>
                            </td>

                            <td>
                                <?php if ($status === 'active'): ?>
                                    <span class="badge-active">Active</span>
                                <?php else: ?>
                                    <span class="badge-inactive">
                                        <?php echo ucfirst($status); ?>
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?php
                                    echo !empty($customer['created_at'])
                                        ? date("d M Y", strtotime($customer['created_at']))
                                        : "N/A";
                                ?>
                            </td>

                            <td>

                                <a href="view_customer.php?id=<?php echo $customer['id']; ?>"
                                   class="btn btn-sm btn-info">
                                    View
                                </a>

                                <a href="edit_customer.php?id=<?php echo $customer['id']; ?>"
                                   class="btn btn-sm btn-warning">
                                    Edit
                                </a>

                                <a href="delete_customer.php?id=<?php echo $customer['id']; ?>"
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Are you sure you want to delete this customer?');">
                                    Delete
                                </a>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <div class="alert alert-warning mb-0">
                                ⚠️ No customers found.
                            </div>
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>
        </div>
    </div>

</div>

</body>
</html>