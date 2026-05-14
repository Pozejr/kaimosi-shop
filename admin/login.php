<?php
// admin/login.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ================= SECURITY =================

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// Redirect if already logged in
if (
    isset($_SESSION['user_id']) &&
    $_SESSION['user_type'] === 'admin'
) {
    header("Location: dashboard.php");
    exit();
}

// ================= CSRF TOKEN =================

generateCSRFToken();

$error = "";

// ================= LOGIN PROCESS =================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate CSRF
    if (
        !isset($_POST['csrf_token']) ||
        !verifyCSRFToken($_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    // Sanitize
    $email    = clean($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Validate
    if (empty($email) || empty($password)) {

        $error = "All fields are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Invalid email address.";

    } else {

        // Fetch admin user
        $stmt = $conn->prepare("
            SELECT
                id,
                name,
                email,
                password,
                status,
                user_type
            FROM users
            WHERE email = ?
            AND user_type = 'admin'
            LIMIT 1
        ");

        $stmt->bind_param("s", $email);

        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            // Check account status
            if (
                isset($user['status']) &&
                strtolower($user['status']) !== 'active'
            ) {

                $error = "Your account is inactive.";

            } elseif (
                password_verify(
                    $password,
                    $user['password']
                )
            ) {

                // Regenerate session
                session_regenerate_id(true);

                // Save session
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_type'] = $user['user_type'];

                // ================= TRACK LOGIN =================

                trackLogin(
                    $conn,
                    $user['id'],
                    $user['user_type']
                );

                // Redirect
                header("Location: dashboard.php");
                exit();

            } else {

                $error = "Invalid email or password.";
            }

        } else {

            $error = "Invalid email or password.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Login</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- FontAwesome -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

       body{
    background:#f4f6f9;
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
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

/* CARD */
.login-card{
    width:100%;
    max-width:440px;
    background:var(--card);
    border-radius:18px;
    overflow:hidden;
    box-shadow:0 10px 30px rgba(0,0,0,0.10);
    border:1px solid #eef2f7;
}

/* HEADER */
.login-header{
    background:linear-gradient(135deg,var(--dark),#1f2937);
    color:#fff;
    text-align:center;
    padding:32px 20px;
}

.login-header i{
    font-size:52px;
    color:#fff;
    margin-bottom:10px;
}

.login-header h3{
    margin:0;
    font-weight:700;
}

.login-header p{
    margin:0;
    color:var(--muted);
    font-size:14px;
}

/* BODY */
.login-body{
    padding:30px;
}

/* INPUTS */
.form-control{
    height:50px;
    border-radius:12px;
    border:1px solid #e5e7eb;
}

.form-control:focus{
    border-color:var(--primary);
    box-shadow:0 0 0 0.15rem rgba(37,99,235,0.15);
}

/* BUTTON */
.btn-login{
    height:50px;
    border-radius:12px;
    background:var(--primary);
    border:none;
    font-weight:600;
    transition:0.2s ease;
}

.btn-login:hover{
    background:#1d4ed8;
}

/* ALERT */
.alert-danger{
    background:var(--dark);
    color:#fff;
    border:none;
    border-radius:12px;
}

/* FOOTER */
.footer-text{
    text-align:center;
    margin-top:18px;
    color:var(--muted);
    font-size:13px;
}
    </style>

</head>

<body>

<div class="login-card">

    <!-- HEADER -->

    <div class="login-header">

        <i class="fa-solid fa-user-shield"></i>

        <h3 class="mb-1">
            Admin Panel
        </h3>

        <p class="mb-0">
            Secure Login Access
        </p>

    </div>

    <!-- BODY -->

    <div class="login-body">

        <?php if(!empty($error)) : ?>

            <div class="alert alert-danger">

                <?= htmlspecialchars($error); ?>

            </div>

        <?php endif; ?>

        <form method="POST">

            <!-- CSRF -->

            <input type="hidden"
                   name="csrf_token"
                   value="<?= $_SESSION['csrf_token']; ?>">

            <!-- EMAIL -->

            <div class="mb-3">

                <label class="form-label">
                    Email Address
                </label>

                <input type="email"
                       name="email"
                       class="form-control"
                       placeholder="Enter admin email"
                       required>

            </div>

            <!-- PASSWORD -->

            <div class="mb-4">

                <label class="form-label">
                    Password
                </label>

                <input type="password"
                       name="password"
                       class="form-control"
                       placeholder="Enter password"
                       required>

            </div>

            <!-- BUTTON -->

            <button type="submit"
                    class="btn btn-primary btn-login w-100">

                <i class="fa-solid fa-right-to-bracket"></i>
                Login

            </button>

        </form>

        <div class="footer-text">

            © <?= date("Y"); ?>
            Kaimosi Online Shop

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>