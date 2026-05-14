<?php
// customer/register.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ================= PREVENT LOGGED IN USERS =================

if (
    isset($_SESSION['user_id']) &&
    $_SESSION['user_type'] === 'customer'
) {
    header("Location: dashboard.php");
    exit();
}

// ================= CSRF TOKEN =================

if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ================= VARIABLES =================

$error   = "";
$success = "";

$name   = "";
$email  = "";
$phone  = "";
$id_no  = "";

// ================= HANDLE REGISTRATION =================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF VALIDATION

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    // SANITIZE INPUTS

    $name             = trim($_POST['name']);
    $email            = trim($_POST['email']);
    $phone            = trim($_POST['phone']);
    $id_no            = trim($_POST['id_no']);
    $password         = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    // ================= VALIDATION =================

    if (
        empty($name) ||
        empty($email) ||
        empty($phone) ||
        empty($id_no) ||
        empty($password) ||
        empty($confirm_password)
    ) {

        $error = "All fields are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Invalid email address.";

    } elseif (!preg_match('/^[0-9]{10,15}$/', $phone)) {

        $error = "Invalid phone number.";

    } elseif (!preg_match('/^[0-9]{5,20}$/', $id_no)) {

        $error = "Invalid ID number.";

    } elseif (strlen($password) < 6) {

        $error = "Password must be at least 6 characters.";

    } elseif ($password !== $confirm_password) {

        $error = "Passwords do not match.";

    } else {

        // ================= CHECK DUPLICATES =================

        $check = $conn->prepare("
            SELECT id
            FROM users
            WHERE
                email = ?
                OR phone = ?
                OR id_no = ?
            LIMIT 1
        ");

        $check->bind_param(
            "sss",
            $email,
            $phone,
            $id_no
        );

        $check->execute();

        $exists = $check->get_result();

        if ($exists->num_rows > 0) {

            $error = "
                Email, phone number,
                or ID number already exists.
            ";

        } else {

            // ================= CREATE ACCOUNT =================

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $status = "active";
            $user_type = "customer";

            $insert = $conn->prepare("
                INSERT INTO users (
                    name,
                    email,
                    phone,
                    id_no,
                    password,
                    user_type,
                    status,
                    created_at
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");

            $insert->bind_param(
                "sssssss",
                $name,
                $email,
                $phone,
                $id_no,
                $hashed_password,
                $user_type,
                $status
            );

            if ($insert->execute()) {

                $success = "
                    Registration successful.
                    You can now log in.
                ";

                // CLEAR INPUTS

                $name  = "";
                $email = "";
                $phone = "";
                $id_no = "";

            } else {

                $error = "Registration failed.";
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

    <title>Customer Registration - Kaimosi Shop</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

    body{
        background:#f4f6f9;
        min-height:100vh;
        display:flex;
        align-items:center;
        justify-content:center;
        padding:20px;
        font-family:Segoe UI, sans-serif;
        color:#111827;
    }

    .register-card{
        width:100%;
        max-width:950px;
        border:none;
        border-radius:18px;
        overflow:hidden;
        box-shadow:0 10px 30px rgba(0,0,0,0.08);
        background:#fff;
    }

    /* LEFT PANEL */
    .left-panel{
        background:linear-gradient(135deg,#111827,#1f2937);
        color:white;
        padding:60px 40px;
        height:100%;
    }

    .left-panel h1{
        font-weight:700;
        color:#ffffff;
    }

    .left-panel p{
        color:#d1d5db;
    }

    .feature-box i{
        font-size:18px;
        margin-right:10px;
        color:#2563eb;
    }

    /* RIGHT PANEL */
    .form-section{
        padding:45px;
        background:#ffffff;
    }

    h2{
        color:#111827;
        font-weight:700;
    }

    /* INPUTS */
    .form-control{
        border-radius:12px;
        min-height:48px;
        border:1px solid #e5e7eb;
        transition:0.2s;
    }

    .form-control:focus{
        border-color:#2563eb;
        box-shadow:0 0 0 3px rgba(37,99,235,0.15);
    }

    .form-label{
        font-weight:600;
        color:#111827;
    }

    /* PRIMARY BUTTON */
    .btn-register{
        background:#2563eb;
        border:none;
        border-radius:12px;
        min-height:48px;
        font-weight:600;
        transition:0.2s;
    }

    .btn-register:hover{
        background:#1d4ed8;
    }

    /* ALERTS */
    .alert{
        border-radius:12px;
        border:none;
    }

    .alert-danger{
        background:#fee2e2;
        color:#991b1b;
    }

    .alert-success{
        background:#dcfce7;
        color:#166534;
    }

    /* LINKS */
    a{
        color:#2563eb;
    }

    a:hover{
        color:#1d4ed8;
    }

    /* HOME BUTTON */
    .btn-outline-secondary{
        border-radius:12px;
        border:1px solid #d1d5db;
        color:#111827;
    }

    .btn-outline-secondary:hover{
        background:#f3f4f6;
        color:#111827;
    }

    /* RESPONSIVE */
    @media(max-width:768px){
        .left-panel{
            padding:40px 25px;
        }

        .form-section{
            padding:30px 20px;
        }
    }

</style>

    </style>

</head>

<body>

<div class="register-card">

    <div class="row g-0">

        <!-- LEFT SIDE -->

        <div class="col-lg-5">

            <div class="left-panel d-flex flex-column justify-content-center">

                <h1 class="mb-3">
                    Welcome to Kaimosi Shop
                </h1>

                <p class="mb-4">

                    Create your customer account
                    to shop products, track orders,
                    and manage your purchases easily.

                </p>

                <div class="feature-box">

                    <p>
                        <i class="fa fa-check-circle"></i>
                        Secure customer accounts
                    </p>

                    <p>
                        <i class="fa fa-shopping-cart"></i>
                        Easy shopping experience
                    </p>

                    <p>
                        <i class="fa fa-truck"></i>
                        Order tracking system
                    </p>

                    <p>
                        <i class="fa fa-mobile-screen"></i>
                        M-Pesa payment integration
                    </p>

                </div>

            </div>

        </div>

        <!-- RIGHT SIDE -->

        <div class="col-lg-7">

            <div class="form-section">

                <div class="d-flex justify-content-between align-items-center mb-4">

                    <h2 class="mb-0">

                        <i class="fa fa-user-plus"></i>
                        Create Account

                    </h2>

                    <a href="../index.php"
                       class="btn btn-outline-secondary">

                        Home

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

                <!-- FORM -->

                <form method="POST">

                    <!-- CSRF -->

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= $_SESSION['csrf_token']; ?>">

                    <div class="row">

                        <!-- FULL NAME -->

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Full Name
                            </label>

                            <input type="text"
                                   name="name"
                                   class="form-control"
                                   value="<?= htmlspecialchars($name); ?>"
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
                                   value="<?= htmlspecialchars($email); ?>"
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
                                   value="<?= htmlspecialchars($phone); ?>"
                                   placeholder="07XXXXXXXX"
                                   required>

                        </div>

                        <!-- ID NUMBER -->

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                ID Number
                            </label>

                            <input type="text"
                                   name="id_no"
                                   class="form-control"
                                   value="<?= htmlspecialchars($id_no); ?>"
                                   required>

                        </div>

                        <!-- PASSWORD -->

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Password
                            </label>

                            <input type="password"
                                   name="password"
                                   class="form-control"
                                   required>

                            <small class="text-muted">
                                Minimum 6 characters
                            </small>

                        </div>

                        <!-- CONFIRM PASSWORD -->

                        <div class="col-md-6 mb-3">

                            <label class="form-label">
                                Confirm Password
                            </label>

                            <input type="password"
                                   name="confirm_password"
                                   class="form-control"
                                   required>

                        </div>

                    </div>

                    <!-- BUTTON -->

                    <div class="d-grid mt-3">

                        <button type="submit"
                                class="btn btn-register text-white">

                            <i class="fa fa-user-check"></i>
                            Register Account

                        </button>

                    </div>

                </form>

                <!-- LOGIN -->

                <div class="text-center mt-4">

                    Already have an account?

                    <a href="login.php"
                       class="fw-bold text-decoration-none">

                        Login Here

                    </a>

                </div>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>