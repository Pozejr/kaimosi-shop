<?php
// admin/users.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ================= SECURITY =================

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['user_type'] !== 'admin'
) {
    header("Location: login.php");
    exit();
}

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// ================= FETCH USERS =================

$search = trim($_GET['search'] ?? '');
$role   = trim($_GET['role'] ?? '');

$query = "
    SELECT
        id,
        name,
        email,
        phone,
        user_type,
        status,
        created_at
    FROM users
    WHERE 1
";

$params = [];
$types  = "";

if (!empty($search)) {

    $query .= "
        AND (
            name LIKE ?
            OR email LIKE ?
            OR phone LIKE ?
        )
    ";

    $searchTerm = "%{$search}%";

    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;

    $types .= "sss";
}

if (!empty($role)) {

    $query .= "
        AND user_type = ?
    ";

    $params[] = $role;
    $types .= "s";
}

$query .= "
    ORDER BY id DESC
";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();

$users = $stmt->get_result();

// ================= STATS =================

$total_users = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
")->fetch_assoc()['total'];

$total_admins = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
    WHERE user_type='admin'
")->fetch_assoc()['total'];

$total_staff = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
    WHERE user_type='staff'
")->fetch_assoc()['total'];

$total_customers = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
    WHERE user_type='customer'
")->fetch_assoc()['total'];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Manage Users
    </title>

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

/* PAGE CARDS */
.card{
    border:none;
    border-radius:16px;
    box-shadow:0 6px 18px rgba(0,0,0,0.08);
    overflow:hidden;
}

/* HEADINGS */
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

/* STATS CARDS (MODERNIZED) */
.stat-card{
    border-radius:16px;
    color:#fff;
    padding:25px;
    box-shadow:0 6px 18px rgba(0,0,0,0.08);
    transition:0.3s ease;
}

.stat-card:hover{
    transform:translateY(-3px);
}

/* CLEAN BLUE/GREEN SYSTEM */
.bg-users{
    background:linear-gradient(135deg,#2563eb,#1d4ed8);
}

.bg-admins{
    background:linear-gradient(135deg,#111827,#374151);
}

.bg-staff{
    background:linear-gradient(135deg,#16a34a,#14532d);
}

.bg-customers{
    background:linear-gradient(135deg,#1e40af,#2563eb);
}

/* BADGES */
.badge{
    font-size:13px;
    padding:8px 12px;
    border-radius:999px;
}

/* ROLE COLORS (UNIFIED SYSTEM) */
.bg-danger{
    background:#111827 !important;
}

.bg-success{
    background:#16a34a !important;
}

.bg-primary{
    background:#2563eb !important;
}

.bg-secondary{
    background:#374151 !important;
}

/* BUTTONS */
.btn-primary{
    background:#2563eb;
    border:none;
    border-radius:10px;
}

.btn-primary:hover{
    background:#1d4ed8;
}

.btn-dark{
    background:#111827;
    border:none;
    border-radius:10px;
}

.btn-warning{
    background:#2563eb;
    border:none;
    color:#fff;
    border-radius:8px;
}

.btn-warning:hover{
    background:#1d4ed8;
}

.btn-danger{
    background:#111827;
    border:none;
    border-radius:8px;
}

.btn-danger:hover{
    opacity:0.85;
}

/* FILTER FORM */
.form-control,
.form-select{
    border-radius:10px;
    border:1px solid #e5e7eb;
}

.form-control:focus,
.form-select:focus{
    border-color:#2563eb;
    box-shadow:0 0 0 0.2rem rgba(37,99,235,0.15);
}

/* CARD HEADER */
.card-header{
    background:#111827 !important;
    color:#ffffff !important;
    border-bottom:none;
}

/* TABLE */
.table td{
    vertical-align:middle;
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

<div class="container py-5">

    <!-- HEADER -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="fw-bold">
                <i class="fa fa-users"></i>
                Manage Users
            </h2>

            <p class="text-muted mb-0">
                Admins, staff and customers management
            </p>

        </div>

        <div>

            <a href="dashboard.php"
               class="btn btn-dark">

                <i class="fa fa-arrow-left"></i>
                Dashboard

            </a>

            <a href="register.php"
               class="btn btn-primary">

                <i class="fa fa-user-plus"></i>
                Add User

            </a>

        </div>

    </div>

    <!-- ALERTS -->

    <?php if (isset($_SESSION['success'])) : ?>

        <div class="alert alert-success alert-dismissible fade show">

            <?= htmlspecialchars($_SESSION['success']); ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>

        </div>

        <?php unset($_SESSION['success']); ?>

    <?php endif; ?>

    <?php if (isset($_SESSION['error'])) : ?>

        <div class="alert alert-danger alert-dismissible fade show">

            <?= htmlspecialchars($_SESSION['error']); ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>

        </div>

        <?php unset($_SESSION['error']); ?>

    <?php endif; ?>

    <!-- STATS -->

    <div class="row g-4 mb-4">

        <div class="col-md-3">

            <div class="stat-card bg-users">

                <h6>Total Users</h6>

                <h3>
                    <?= $total_users; ?>
                </h3>

            </div>

        </div>

        <div class="col-md-3">

            <div class="stat-card bg-admins">

                <h6>Admins</h6>

                <h3>
                    <?= $total_admins; ?>
                </h3>

            </div>

        </div>

        <div class="col-md-3">

            <div class="stat-card bg-staff">

                <h6>Staff</h6>

                <h3>
                    <?= $total_staff; ?>
                </h3>

            </div>

        </div>

        <div class="col-md-3">

            <div class="stat-card bg-customers">

                <h6>Customers</h6>

                <h3>
                    <?= $total_customers; ?>
                </h3>

            </div>

        </div>

    </div>

    <!-- FILTERS -->

    <div class="card mb-4">

        <div class="card-body">

            <form method="GET">

                <div class="row align-items-end">

                    <div class="col-md-5 mb-3">

                        <label class="form-label">
                            Search User
                        </label>

                        <input type="text"
                               name="search"
                               value="<?= htmlspecialchars($search); ?>"
                               class="form-control"
                               placeholder="Search name, email or phone">

                    </div>

                    <div class="col-md-4 mb-3">

                        <label class="form-label">
                            Filter Role
                        </label>

                        <select name="role"
                                class="form-select">

                            <option value="">
                                All Roles
                            </option>

                            <option value="admin"
                                <?= ($role === 'admin') ? 'selected' : ''; ?>>

                                Admin

                            </option>

                            <option value="staff"
                                <?= ($role === 'staff') ? 'selected' : ''; ?>>

                                Staff

                            </option>

                            <option value="customer"
                                <?= ($role === 'customer') ? 'selected' : ''; ?>>

                                Customer

                            </option>

                        </select>

                    </div>

                    <div class="col-md-3 mb-3">

                        <button type="submit"
                                class="btn btn-primary">

                            <i class="fa fa-search"></i>
                            Search

                        </button>

                        <a href="users.php"
                           class="btn btn-secondary">

                            Reset

                        </a>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <!-- USERS TABLE -->

    <div class="card">

        <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">

            <h5 class="mb-0">

                <i class="fa fa-table"></i>
                Users List

            </h5>

            <span class="badge bg-primary">

                <?= $users->num_rows; ?> Users

            </span>

        </div>

        <div class="card-body table-responsive">

            <table class="table table-hover align-middle">

                <thead>

                    <tr>

                        <th>#</th>
                        <th>User</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Registered</th>
                        <th>Actions</th>

                    </tr>

                </thead>

                <tbody>

                <?php if ($users->num_rows > 0): ?>

                    <?php while ($user = $users->fetch_assoc()): ?>

                        <tr>

                            <td>
                                #<?= $user['id']; ?>
                            </td>

                            <td>

                                <div>

                                    <strong>
                                        <?= htmlspecialchars($user['name']); ?>
                                    </strong>

                                    <br>

                                    <small class="text-muted">
                                        <?= htmlspecialchars($user['email']); ?>
                                    </small>

                                </div>

                            </td>

                            <td>
                                <?= htmlspecialchars($user['phone']); ?>
                            </td>

                            <td>

                                <?php
                                $roleBadge = match($user['user_type']) {
                                    'admin' => 'danger',
                                    'staff' => 'success',
                                    'customer' => 'primary',
                                    default => 'secondary'
                                };
                                ?>

                                <span class="badge bg-<?= $roleBadge; ?>">

                                    <?= ucfirst($user['user_type']); ?>

                                </span>

                            </td>

                            <td>

                                <?php if ($user['status'] === 'active'): ?>

                                    <span class="badge bg-success">
                                        Active
                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-secondary">
                                        Inactive
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <?= date(
                                    "d M Y",
                                    strtotime($user['created_at'])
                                ); ?>

                            </td>

                            <td class="action-btns">

                                <a href="edit_user.php?id=<?= $user['id']; ?>"
                                   class="btn btn-warning btn-sm">

                                    <i class="fa fa-edit"></i>

                                </a>

                                <?php if ($user['id'] != $_SESSION['user_id']): ?>

                                    <a href="delete_user.php?id=<?= $user['id']; ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Delete this user permanently?')">

                                        <i class="fa fa-trash"></i>

                                    </a>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="7"
                            class="text-center py-5 text-muted">

                            <i class="fa fa-users fa-2x mb-3"></i>

                            <br>

                            No users found.

                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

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