<?php
// customer/profile.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ================= SECURITY =================

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['user_type'] !== 'customer'
) {
    header("Location: login.php");
    exit();
}

// Prevent browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// ================= CSRF TOKEN =================

if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ================= CUSTOMER =================

$customer_id = intval($_SESSION['user_id']);

// ================= FETCH CUSTOMER =================

$stmt = $conn->prepare("
    SELECT
        id,
        name,
        email,
        phone,
        created_at
    FROM users
    WHERE id = ?
    AND user_type = 'customer'
    LIMIT 1
");

$stmt->bind_param("i", $customer_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {

    session_destroy();

    header("Location: login.php");
    exit();
}

$customer = $result->fetch_assoc();

$error   = "";
$success = "";

// ================= UPDATE PROFILE =================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF CHECK
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    // SANITIZE INPUTS
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $password = trim($_POST['password']);

    // VALIDATION

    if (
        empty($name) ||
        empty($email) ||
        empty($phone)
    ) {

        $error = "All required fields are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Invalid email address.";

    } elseif (!preg_match('/^[0-9]{10,15}$/', $phone)) {

        $error = "Invalid phone number.";

    } else {

        // CHECK EMAIL DUPLICATE

        $check = $conn->prepare("
            SELECT id
            FROM users
            WHERE email = ?
            AND id != ?
            LIMIT 1
        ");

        $check->bind_param(
            "si",
            $email,
            $customer_id
        );

        $check->execute();

        $exists = $check->get_result();

        if ($exists->num_rows > 0) {

            $error = "Email address already exists.";

        } else {

            // PASSWORD UPDATE
            $update = null;

            if (!empty($password)) {

                if (strlen($password) < 6) {

                    $error = "Password must be at least 6 characters.";

                } else {

                    $hashed_password = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $update = $conn->prepare("
                        UPDATE users
                        SET
                            name = ?,
                            email = ?,
                            phone = ?,
                            password = ?
                        WHERE id = ?
                    ");

                    $update->bind_param(
                        "ssssi",
                        $name,
                        $email,
                        $phone,
                        $hashed_password,
                        $customer_id
                    );
                }

            } else {

                // UPDATE WITHOUT PASSWORD

                $update = $conn->prepare("
                    UPDATE users
                    SET
                        name = ?,
                        email = ?,
                        phone = ?
                    WHERE id = ?
                ");

                $update->bind_param(
                    "sssi",
                    $name,
                    $email,
                    $phone,
                    $customer_id
                );
            }

            // EXECUTE UPDATE

            if (empty($error) && $update) {

                if ($update->execute()) {

                    $_SESSION['user_name'] = $name;

                    $success = "Profile updated successfully.";

                    // REFRESH CUSTOMER DATA

                    $refresh = $conn->prepare("
                        SELECT
                            id,
                            name,
                            email,
                            phone,
                            created_at
                        FROM users
                        WHERE id = ?
                        LIMIT 1
                    ");

                    $refresh->bind_param(
                        "i",
                        $customer_id
                    );

                    $refresh->execute();

                    $customer = $refresh
                        ->get_result()
                        ->fetch_assoc();

                } else {

                    $error = "Failed to update profile.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Profile - Kaimosi Shop</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
body{
    background:#f4f6f9;
    font-family:Segoe UI, sans-serif;
    color:#111827;
}

/* CARD */
.profile-card{
    border:none;
    border-radius:18px;
    overflow:hidden;
    box-shadow:0 6px 18px rgba(0,0,0,0.06);
    background:#fff;
}

/* HEADER */
.profile-header{
    background:linear-gradient(135deg,#2563eb,#1d4ed8);
    color:#fff;
    padding:40px 20px;
    text-align:center;
}

/* AVATAR */
.profile-avatar{
    width:95px;
    height:95px;
    border-radius:50%;
    background:rgba(255,255,255,0.15);
    border:2px solid rgba(255,255,255,0.3);
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:38px;
    font-weight:700;
    margin:0 auto 12px auto;
    color:#fff;
}

/* BUTTONS */
.btn-primary{
    background:#2563eb;
    border:none;
    border-radius:12px;
    padding:12px;
    font-weight:600;
    transition:0.2s ease;
}

.btn-primary:hover{
    background:#1d4ed8;
}

/* OUTLINE BUTTONS */
.btn-outline-secondary,
.btn-outline-dark{
    border-radius:12px;
}

/* FORM */
.form-control{
    border-radius:12px;
    min-height:45px;
    border:1px solid #e5e7eb;
}

.form-control:focus{
    border-color:#2563eb;
    box-shadow:0 0 0 3px rgba(37,99,235,0.15);
}

/* INFO BOX */
.info-box{
    background:#ffffff;
    border:1px solid #e5e7eb;
    border-radius:14px;
    padding:14px;
    box-shadow:0 2px 10px rgba(0,0,0,0.04);
}

.info-box small{
    color:#d1d5db;
}

.info-box h6{
    margin:0;
    font-weight:600;
}

/* ALERTS */
.alert{
    border-radius:12px;
}

/* LABELS */
.form-label{
    font-weight:600;
    color:#111827;
    margin-bottom:6px;
}

/* MUTED TEXT */
.text-muted{
    color:#d1d5db !important;
}

/* SPACING IMPROVEMENTS */
.card-body{
    padding:26px;
}
</style>

</head>

<body>

<div class="container py-5">

    <div class="row justify-content-center">

        <div class="col-lg-8">

            <div class="card profile-card">

                <!-- HEADER -->

                <div class="profile-header">

                    <div class="profile-avatar">

                        <?= strtoupper(substr($customer['name'], 0, 1)); ?>

                    </div>

                    <h3 class="mb-1">

                        <?= htmlspecialchars($customer['name']); ?>

                    </h3>

                    <p class="mb-0 text-light">

                        <?= htmlspecialchars($customer['email']); ?>

                    </p>

                </div>

                <!-- BODY -->

                <div class="card-body p-4">

                    <div class="d-flex justify-content-between mb-4">

                        <a href="dashboard.php"
                           class="btn btn-outline-secondary">

                            <i class="fa fa-arrow-left"></i>
                            Dashboard

                        </a>

                        <a href="orders.php"
                           class="btn btn-outline-dark">

                            <i class="fa fa-box"></i>
                            My Orders

                        </a>

                    </div>

                    <!-- ALERTS -->

                    <?php if (!empty($error)): ?>

                        <div class="alert alert-danger">

                            <?= htmlspecialchars($error); ?>

                        </div>

                    <?php endif; ?>

                    <?php if (!empty($success)): ?>

                        <div class="alert alert-success">

                            <?= htmlspecialchars($success); ?>

                        </div>

                    <?php endif; ?>

                    <!-- ACCOUNT INFO -->

                    <div class="row mb-4">

                        <div class="col-md-6 mb-3">

                            <div class="info-box">

                                <small class="text-muted">
                                    Customer ID
                                </small>

                                <h6 class="mb-0">
                                    #<?= $customer['id']; ?>
                                </h6>

                            </div>

                        </div>

                        <div class="col-md-6 mb-3">

                            <div class="info-box">

                                <small class="text-muted">
                                    Joined
                                </small>

                                <h6 class="mb-0">

                                    <?= !empty($customer['created_at'])
                                        ? date(
                                            "d M Y",
                                            strtotime($customer['created_at'])
                                        )
                                        : "N/A"; ?>

                                </h6>

                            </div>

                        </div>

                    </div>

                    <!-- FORM -->

                    <form method="POST">

                        <!-- CSRF -->

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= $_SESSION['csrf_token']; ?>">

                        <div class="row">

                            <!-- NAME -->

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Full Name
                                </label>

                                <input type="text"
                                       name="name"
                                       class="form-control"
                                       value="<?= htmlspecialchars($customer['name']); ?>"
                                       required>

                            </div>

                            <!-- EMAIL -->

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Email Address
                                </label>

                                <input type="email"
                                       name="email"
                                       class="form-control"
                                       value="<?= htmlspecialchars($customer['email']); ?>"
                                       required>

                            </div>

                            <!-- PHONE -->

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Phone Number
                                </label>

                                <input type="text"
                                       name="phone"
                                       class="form-control"
                                       value="<?= htmlspecialchars($customer['phone'] ?? ''); ?>"
                                       placeholder="07XXXXXXXX"
                                       required>

                            </div>

                            <!-- PASSWORD -->

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    New Password
                                </label>

                                <input type="password"
                                       name="password"
                                       class="form-control"
                                       placeholder="Leave blank to keep current password">

                                <small class="text-muted">
                                    Minimum 6 characters
                                </small>

                            </div>

                        </div>

                        <!-- BUTTON -->

                        <div class="d-grid mt-3">

                            <button type="submit"
                                    class="btn btn-primary">

                                <i class="fa fa-save"></i>
                                Update Profile

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>