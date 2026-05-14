<?php

require_once "../config.php";

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['user_type'] !== 'admin'
) {
    header("Location: login.php");
    exit();
}

$logs = $conn->query("
    SELECT
        l.*,
        u.name,
        u.email
    FROM login_logs l
    JOIN users u
        ON l.user_id = u.id
    ORDER BY l.id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">
    <title>Login Activity</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <style>
        body{
    background:#f4f6f9;
    font-family:'Segoe UI', sans-serif;
    color:#111827;
}

/* THEME */
:root{
    --primary:#2563eb;
    --dark:#111827;
    --success:#16a34a;
    --bg:#f4f6f9;
    --card:#ffffff;
    --muted:#d1d5db;
}

/* HEADER */
.page-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px;
}

h2{
    font-weight:700;
    color:var(--dark);
}

/* CARD */
.card{
    border:none;
    border-radius:16px;
    background:var(--card);
    box-shadow:0 6px 18px rgba(0,0,0,0.08);
    overflow:hidden;
}

/* TABLE */
.table thead{
    background:var(--dark);
    color:#fff;
}

.table th,
.table td{
    vertical-align:middle;
    padding:14px;
}

.table tbody tr:hover{
    background:#f1f5f9;
}

/* BUTTON */
.btn-dark{
    background:var(--dark);
    border:none;
    border-radius:12px;
    padding:10px 16px;
}

.btn-dark:hover{
    opacity:0.85;
}

/* USER CELL */
.user-box strong{
    color:var(--dark);
}

.user-box small{
    color:#6b7280;
}

/* BADGES */
.badge{
    padding:7px 12px;
    border-radius:999px;
    font-weight:600;
    font-size:12px;
}

/* ROLE COLORS (STRICT SYSTEM) */
.badge-admin{
    background:var(--dark);
    color:#fff;
}

.badge-staff{
    background:var(--primary);
    color:#fff;
}

.badge-customer{
    background:var(--success);
    color:#fff;
}

.badge-online{
    background:var(--success);
    color:#fff;
}

.badge-offline{
    background:var(--dark);
    color:#fff;
}
/* SCROLLABLE TABLE CONTAINER */
.table-scroll{
    max-height:500px;
    overflow-y:auto;
    border-radius:12px;
}

/* Sticky header for better UX */
.table-scroll thead th{
    position:sticky;
    top:0;
    background:var(--dark);
    z-index:2;
}
</style>

</head>
<body>

<div class="container py-4">

    <div class="d-flex justify-content-between mb-4">

        <h2>
            System Login Activity
        </h2>

        <a href="dashboard.php"
           class="btn btn-dark">
            Dashboard
        </a>

    </div>

    <div class="card shadow-sm">

        <div class="card-body">

            <div class="table-responsive table-scroll">

                <table class="table table-bordered table-hover">

                    <thead class="table-dark">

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

                    <?php while($row = $logs->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= $row['id']; ?>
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

                                <?php if($row['user_type'] == 'admin'): ?>

                                    <span class="badge bg-danger">
                                        Admin
                                    </span>

                                <?php elseif($row['user_type'] == 'staff'): ?>

                                    <span class="badge bg-primary">
                                        Staff
                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-success">
                                        Customer
                                    </span>

                                <?php endif; ?>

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

                                <?php if($row['status'] == 'online'): ?>

                                    <span class="badge bg-success">
                                        Online
                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-secondary">
                                        Offline
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

</body>
</html>