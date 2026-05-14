<?php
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

// ================= SEARCH =================

$search = trim($_GET['search'] ?? "");

// ================= FETCH CUSTOMERS =================

$query = "
    SELECT 
        u.id,
        u.name,
        u.email,
        u.phone,
        u.created_at,
        COUNT(o.id) AS total_orders,
        COALESCE(SUM(o.total), 0) AS total_spent
    FROM users u
    LEFT JOIN orders o 
        ON u.id = o.user_id
    WHERE u.user_type = 'customer'
";

if (!empty($search)) {
    $query .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
}

$query .= " GROUP BY u.id ORDER BY u.id DESC";

$stmt = $conn->prepare($query);

if (!empty($search)) {
    $like = "%$search%";
    $stmt->bind_param("sss", $like, $like, $like);
}

$stmt->execute();
$customers = $stmt->get_result();

// ================= TOTAL CUSTOMERS =================

$totalCustomers = $conn->query("
    SELECT COUNT(*) AS total FROM users WHERE user_type = 'customer'
")->fetch_assoc()['total'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>View Customers</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<style>

body{
    background:#f4f6f9;
    font-family:Arial;
}

.page-header{
    background:#111827;
    color:#fff;
    padding:20px;
    border-radius:15px;
    margin-bottom:20px;
}

.card{
    border:none;
    border-radius:15px;
    box-shadow:0 5px 15px rgba(0,0,0,0.08);
}

.table thead{
    background:#111827;
    color:#fff;
}

.badge-orders{
    background:#2563eb;
}

.badge-spent{
    background:#16a34a;
}

</style>

</head>

<body>

<div class="container-fluid py-4">

<!-- HEADER -->

<div class="page-header d-flex justify-content-between align-items-center">

    <div>
        <h2>👥 Customers</h2>
        <p class="mb-0">Manage and view customer activity</p>
    </div>

    <a href="dashboard.php" class="btn btn-light">
        ← Dashboard
    </a>

</div>

<!-- STATS -->

<div class="row mb-3">

    <div class="col-md-4">
        <div class="card p-3 text-center">
            <h6>Total Customers</h6>
            <h3><?= number_format($totalCustomers); ?></h3>
        </div>
    </div>

</div>

<!-- SEARCH -->

<div class="card mb-3 p-3">

    <form method="GET" class="row g-2">

        <div class="col-md-10">
            <input type="text"
                   name="search"
                   class="form-control"
                   placeholder="Search name, email, phone..."
                   value="<?= htmlspecialchars($search); ?>">
        </div>

        <div class="col-md-2">
            <button class="btn btn-dark w-100">Search</button>
        </div>

    </form>

</div>

<!-- TABLE -->

<div class="card">

<div class="card-body">

<div class="table-responsive">

<table class="table table-hover align-middle">

<thead>
<tr>
    <th>ID</th>
    <th>Name</th>
    <th>Contact</th>
    <th>Orders</th>
    <th>Total Spent</th>
    <th>Joined</th>
</tr>
</thead>

<tbody>

<?php if($customers->num_rows > 0): ?>

<?php while($row = $customers->fetch_assoc()): ?>

<tr>

    <td>#<?= $row['id']; ?></td>

    <td>
        <strong><?= htmlspecialchars($row['name']); ?></strong><br>
        <small><?= htmlspecialchars($row['email']); ?></small>
    </td>

    <td>
        <?= htmlspecialchars($row['phone'] ?? 'N/A'); ?>
    </td>

    <td>
        <span class="badge badge-orders text-white">
            <?= number_format($row['total_orders']); ?>
        </span>
    </td>

    <td>
        <span class="badge badge-spent text-white">
            KES <?= number_format($row['total_spent'],2); ?>
        </span>
    </td>

    <td>
        <?= date("d M Y", strtotime($row['created_at'])); ?>
    </td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>
<td colspan="6" class="text-center text-muted py-4">
    No customers found.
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