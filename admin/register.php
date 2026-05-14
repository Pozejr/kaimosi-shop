<?php
// admin/register.php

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

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = "";
$success = "";

// ================= REGISTER USER =================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    $name       = trim($_POST['name']);
    $email      = trim($_POST['email']);
    $phone      = trim($_POST['phone']);
    $password   = trim($_POST['password']);
    $user_type  = trim($_POST['user_type']);
    $status     = trim($_POST['status']);
    $id_no      = trim($_POST['id_no']);

    if (
        empty($name) ||
        empty($email) ||
        empty($phone) ||
        empty($password) ||
        empty($user_type) ||
        empty($status)
    ) {
        $error = "All required fields are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email address.";

    } elseif (!preg_match('/^[0-9]{10,15}$/', $phone)) {
        $error = "Invalid phone number.";

    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";

    } elseif (!in_array($user_type, ['admin', 'staff'])) {
        $error = "Invalid user role.";

    } elseif (!in_array($status, ['active', 'inactive'])) {
        $error = "Invalid account status.";

    } else {

        $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $error = "Email already exists.";

        } else {

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            $insert = $conn->prepare("
                INSERT INTO users
                (name, email, phone, password, user_type, status, id_no, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");

            $insert->bind_param(
                "sssssss",
                $name,
                $email,
                $phone,
                $hashed_password,
                $user_type,
                $status,
                $id_no
            );

            if ($insert->execute()) {
                $_SESSION['success'] = ucfirst($user_type) . " account created successfully.";
                header("Location: users.php");
                exit();
            } else {
                $error = "Failed to register user.";
            }

            $insert->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register User</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>

body{
    background:#f4f6f9;
}

/* CARD */
.card{
    border:none;
    border-radius:18px;
    box-shadow:0 6px 20px rgba(0,0,0,0.08);
}

/* HEADER */
.card-header{
    background:#111827;
    color:#fff;
    border-radius:18px 18px 0 0 !important;
}

/* INPUTS */
.form-control,
.form-select{
    padding:12px;
    border-radius:10px;
}

/* PRIMARY BUTTON (TEAL BRAND) */
.btn-primary{
    background:#0f766e;
    border:none;
}

.btn-primary:hover{
    background:#0b5f58;
}

/* SECONDARY BUTTON */
.btn-secondary{
    background:#6b7280;
    border:none;
}

.btn-secondary:hover{
    background:#4b5563;
}

/* LIGHT BUTTON (HEADER BACK) */
.btn-light{
    background:#2563eb;
    color:#fff;
    border:none;
}

.btn-light:hover{
    background:#1e4ed8;
    color:#fff;
}

</style>

</head>

<body>

<div class="container py-5">

<div class="row justify-content-center">

<div class="col-lg-8">

<div class="card">

<!-- HEADER -->
<div class="card-header d-flex justify-content-between align-items-center">

<h4 class="mb-0">
<i class="fa fa-user-plus"></i>
Register Admin / Staff
</h4>

<a href="users.php" class="btn btn-light btn-sm">
Back
</a>

</div>

<!-- BODY -->
<div class="card-body p-4">

<?php if (!empty($error)) : ?>
<div class="alert alert-danger">
<?= htmlspecialchars($error); ?>
</div>
<?php endif; ?>

<form method="POST">

<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">

<div class="row">

<div class="col-md-6 mb-3">
<label class="form-label">Full Name</label>
<input type="text" name="name" class="form-control" required>
</div>

<div class="col-md-6 mb-3">
<label class="form-label">Email Address</label>
<input type="email" name="email" class="form-control" required>
</div>

<div class="col-md-6 mb-3">
<label class="form-label">Phone Number</label>
<input type="text" name="phone" class="form-control" required>
</div>

<div class="col-md-6 mb-3">
<label class="form-label">ID Number</label>
<input type="text" name="id_no" class="form-control">
</div>

<div class="col-md-6 mb-3">
<label class="form-label">Password</label>
<input type="password" name="password" class="form-control" required>
</div>

<div class="col-md-6 mb-3">
<label class="form-label">User Role</label>
<select name="user_type" class="form-select" required>
<option value="">Select Role</option>
<option value="admin">Admin</option>
<option value="staff">Staff</option>
</select>
</div>

<div class="col-md-6 mb-4">
<label class="form-label">Status</label>
<select name="status" class="form-select" required>
<option value="active">Active</option>
<option value="inactive">Inactive</option>
</select>
</div>

</div>

<div class="d-flex justify-content-between">

<a href="users.php" class="btn btn-secondary">
Cancel
</a>

<button type="submit" class="btn btn-primary">
<i class="fa fa-user-plus"></i> Register
</button>

</div>

</form>

</div>

</div>

</div>

</div>

</div>

</body>
</html>