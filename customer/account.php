<?php
// customer/account.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ================= SECURITY =================

// User must be logged in
if (!isset($_SESSION['user_id'])) {

    header("Location: ../login.php");
    exit();
}

// Only customers allowed
if ($_SESSION['user_type'] !== 'customer') {

    header("Location: ../login.php");
    exit();
}

// Prevent browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// CSRF token
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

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

    header("Location: ../login.php");
    exit();
}

$customer = $result->fetch_assoc();

$error   = "";
$success = "";

// ================= UPDATE ACCOUNT =================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token']
        )
    ) {

        die("Invalid CSRF token.");
    }

    // ================= SANITIZE INPUTS =================

    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $phone    = trim($_POST['phone']);
    $password = trim($_POST['password']);

    // ================= VALIDATIONS =================

    if (
        empty($name) ||
        empty($email) ||
        empty($phone)
    ) {

        $error = "All required fields must be filled.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Invalid email address.";

    } elseif (!preg_match('/^[0-9]{10,15}$/', $phone)) {

        $error = "Invalid phone number.";

    } else {

        // ================= CHECK DUPLICATE EMAIL =================

        $checkEmail = $conn->prepare("
            SELECT id
            FROM users
            WHERE email = ?
            AND id != ?
            LIMIT 1
        ");

        $checkEmail->bind_param(
            "si",
            $email,
            $customer_id
        );

        $checkEmail->execute();

        $emailResult = $checkEmail->get_result();

        if ($emailResult->num_rows > 0) {

            $error = "Email already exists.";

        } else {

            // ================= PASSWORD UPDATE =================

            $update = null;

            if (!empty($password)) {

                if (strlen($password) < 6) {

                    $error =
                        "Password must be at least 6 characters.";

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

                // Update without password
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

            // ================= EXECUTE UPDATE =================

            if (empty($error)) {

                if ($update->execute()) {

                    $_SESSION['user_name'] = $name;

                    $success =
                        "Account updated successfully.";

                    // Refresh customer data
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

                    $refresh->close();

                } else {

                    $error =
                        "Failed to update account.";
                }

                if ($update) $update->close();
            }
        }

        $checkEmail->close();
    }
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Account</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

    body{
        background:#f4f6f9;
        font-family: 'Segoe UI', sans-serif;
    }

    .card{
        border:none;
        border-radius:16px;
        box-shadow:0 10px 25px rgba(0,0,0,0.06);
        overflow:hidden;
    }

    .card-header{
        background:#111827;
        color:#ffffff;
        padding:18px 22px;
        border-bottom: 3px solid #2563eb;
    }

    .btn-primary{
        background:#2563eb;
        border:none;
        border-radius:12px;
        padding:10px 16px;
        font-weight:500;
    }

    .btn-primary:hover{
        background:#1d4ed8;
    }

    .btn-secondary{
        border-radius:12px;
    }

    .btn-light{
        border-radius:12px;
    }

    .form-control{
        border-radius:12px;
        padding:10px 12px;
        border:1px solid #e5e7eb;
        transition:0.2s ease;
    }

    .form-control:focus{
        border-color:#2563eb;
        box-shadow:0 0 0 3px rgba(37,99,235,0.15);
    }

    label{
        font-size:13px;
        font-weight:600;
        color:#111827;
        margin-bottom:6px;
    }

    .account-info{
        background:#ffffff;
        border:1px solid #e5e7eb;
        border-left:4px solid #16a34a;
        padding:12px 14px;
        border-radius:12px;
        font-size:14px;
        color:#374151;
    }

    .alert{
        border-radius:12px;
    }

    .btn i{
        margin-right:6px;
    }

    .header-title{
        display:flex;
        align-items:center;
        gap:10px;
        font-weight:600;
    }

    .container{
        max-width: 900px;
    }
</style>
    </style>

</head>

<body>

<div class="container py-5">

    <div class="row justify-content-center">

        <div class="col-lg-8">

            <div class="card">

                <div class="card-header d-flex justify-content-between align-items-center">

                    <h4 class="mb-0">

                        <i class="fa fa-user-circle"></i>
                        My Account

                    </h4>

                    <a href="dashboard.php"
                       class="btn btn-light btn-sm">

                        Back

                    </a>

                </div>

                <div class="card-body p-4">

                    <!-- ALERTS -->

                    <?php if (!empty($error)) : ?>

                        <div class="alert alert-danger">

                            <?= htmlspecialchars($error); ?>

                        </div>

                    <?php endif; ?>

                    <?php if (!empty($success)) : ?>

                        <div class="alert alert-success">

                            <?= htmlspecialchars($success); ?>

                        </div>

                    <?php endif; ?>

                    <!-- ACCOUNT INFO -->

                    <div class="mb-4">

                        <div class="account-info">

                            Member since:
                            <strong>
                                <?= date(
                                    "d M Y",
                                    strtotime($customer['created_at'])
                                ); ?>
                            </strong>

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
                                       value="<?= htmlspecialchars($customer['phone']); ?>"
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

                        <!-- BUTTONS -->

                        <div class="d-flex justify-content-between mt-3">

                            <a href="dashboard.php"
                               class="btn btn-secondary">

                                Cancel

                            </a>

                            <button type="submit"
                                    class="btn btn-primary">

                                <i class="fa fa-save"></i>
                                Update Account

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