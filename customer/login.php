<?php
// customer/login.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ================= SECURITY =================

// Prevent browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// Redirect if already logged in
if (
    isset($_SESSION['user_id']) &&
    isset($_SESSION['user_type']) &&
    $_SESSION['user_type'] === 'customer'
) {
    header("Location: dashboard.php");
    exit;
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));
}

$error = "";

// ================= LOGIN PROCESS =================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate CSRF
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['csrf_token'],
            $_POST['csrf_token']
        )
    ) {

        die("Invalid CSRF token.");
    }

    // Sanitize inputs
    $email =
        trim($_POST['email'] ?? '');

    $password =
        trim($_POST['password'] ?? '');

    // Validate
    if (
        empty($email) ||
        empty($password)
    ) {

        $error =
            "All fields are required.";

    } elseif (
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $error =
            "Invalid email address.";

    } else {

        // Fetch customer
        $stmt = $conn->prepare("
            SELECT
                id,
                name,
                email,
                password,
                user_type,
                status
            FROM users
            WHERE email = ?
            AND user_type = 'customer'
            LIMIT 1
        ");

        $stmt->bind_param("s", $email);

        $stmt->execute();

        $result =
            $stmt->get_result();

        if ($result->num_rows === 1) {

            $user =
                $result->fetch_assoc();

            // Check account status
            if (
                isset($user['status']) &&
                strtolower($user['status']) !== 'active'
            ) {

                $error =
                    "Your account is inactive.";

            }
            // Verify password
            elseif (
                password_verify(
                    $password,
                    $user['password']
                )
            ) {

                // Regenerate session
                session_regenerate_id(true);

                // Save session data
                $_SESSION['user_id'] =
                    $user['id'];

                $_SESSION['user_name'] =
                    $user['name'];

                $_SESSION['user_email'] =
                    $user['email'];

                $_SESSION['user_type'] =
                    $user['user_type'];

                $_SESSION['last_login'] =
                    time();

                // Initialize cart
                if (!isset($_SESSION['cart'])) {

                    $_SESSION['cart'] = [];
                }

                // Track login
                trackLogin(
                    $conn,
                    $user['id'],
                    $user['user_type']
                );

                // Remember me
                if (isset($_POST['remember'])) {

                    setcookie(
                        "customer_email",
                        $email,
                        time() + (86400 * 30),
                        "/",
                        "",
                        false,
                        true
                    );

                } else {

                    setcookie(
                        "customer_email",
                        "",
                        time() - 3600,
                        "/"
                    );
                }

                header("Location: dashboard.php");
                exit;

            } else {

                $error =
                    "Invalid email or password.";
            }

        } else {

            $error =
                "Invalid email or password.";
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

    <title>
        Customer Login
    </title>

    <!-- Bootstrap -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- FontAwesome -->

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

        body{
    background: linear-gradient(135deg,#111827,#2563eb);
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    font-family:'Segoe UI', sans-serif;
}

/* ================= LOGIN CARD ================= */
.login-card{
    width:100%;
    max-width:460px;
    border:none;
    border-radius:18px;
    overflow:hidden;
    box-shadow:0 20px 50px rgba(0,0,0,0.25);
    background:#fff;
}

/* ================= HEADER ================= */
.login-header{
    background: linear-gradient(135deg,#111827,#1f2937);
    color:#fff;
    text-align:center;
    padding:40px 25px;
}

.login-header i{
    font-size:55px;
    margin-bottom:10px;
    color:#2563eb;
}

.login-header h3{
    margin:0;
    font-weight:700;
}

.login-header p{
    margin-top:6px;
    color:#d1d5db;
    font-size:14px;
}

/* ================= BODY ================= */
.login-body{
    padding:35px;
}

/* ================= INPUTS ================= */
.form-control{
    height:48px;
    border-radius:12px;
    border:1px solid #e5e7eb;
    transition:0.2s;
}

.form-control:focus{
    border-color:#2563eb;
    box-shadow:0 0 0 3px rgba(37,99,235,0.15);
}

.input-group-text{
    background:#f3f4f6;
    border-radius:12px 0 0 12px;
    border:1px solid #e5e7eb;
}

/* ================= BUTTON ================= */
.btn-login{
    height:48px;
    border:none;
    border-radius:12px;
    background:#2563eb;
    font-weight:600;
    letter-spacing:0.3px;
    transition:0.3s ease;
}

.btn-login:hover{
    background:#1d4ed8;
    transform:translateY(-1px);
}

/* ================= LINKS ================= */
.footer-links a{
    color:#2563eb;
    text-decoration:none;
    font-weight:500;
}

.footer-links a:hover{
    text-decoration:underline;
}

/* ================= ALERT ================= */
.alert{
    border-radius:12px;
}
    </style>

</head>

<body>

<div class="login-card">

    <!-- HEADER -->

    <div class="login-header">

        <i class="fa fa-user-circle"></i>

        <h3>
            Customer Login
        </h3>

        <p class="mb-0">
            Welcome back to Kaimosi Shop
        </p>

    </div>

    <!-- BODY -->

    <div class="login-body">

        <!-- ALERT -->

        <?php if(!empty($error)) : ?>

            <div class="alert alert-danger">

                <?= htmlspecialchars($error); ?>

            </div>

        <?php endif; ?>

        <!-- LOGIN FORM -->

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

                <div class="input-group">

                    <span class="input-group-text">

                        <i class="fa fa-envelope"></i>

                    </span>

                    <input type="email"
                           name="email"
                           class="form-control"
                           placeholder="Enter your email"
                           value="<?= htmlspecialchars($_COOKIE['customer_email'] ?? ''); ?>"
                           required>

                </div>

            </div>

            <!-- PASSWORD -->

            <div class="mb-3">

                <label class="form-label">
                    Password
                </label>

                <div class="input-group">

                    <span class="input-group-text">

                        <i class="fa fa-lock"></i>

                    </span>

                    <input type="password"
                           name="password"
                           id="password"
                           class="form-control"
                           placeholder="Enter your password"
                           required>

                    <button type="button"
                            class="btn btn-outline-secondary"
                            onclick="togglePassword()">

                        <i class="fa fa-eye"
                           id="eyeIcon"></i>

                    </button>

                </div>

            </div>

            <!-- OPTIONS -->

            <div class="d-flex justify-content-between align-items-center mb-4">

                <div class="form-check">

                    <input type="checkbox"
                           class="form-check-input"
                           id="remember"
                           name="remember">

                    <label class="form-check-label"
                           for="remember">

                        Remember me

                    </label>

                </div>

                <a href="forgot_password.php">

                    Forgot Password?

                </a>

            </div>

            <!-- LOGIN BUTTON -->

            <button type="submit"
                    class="btn btn-primary btn-login w-100">

                <i class="fa fa-sign-in-alt"></i>

                Login

            </button>

        </form>

        <!-- FOOTER -->

        <div class="text-center mt-4 footer-links">

            <p class="mb-2">

                Don't have an account?

                <a href="register.php">

                    Register Here

                </a>

            </p>

            <a href="../index.php">

                ← Back to Shop

            </a>

        </div>

    </div>

</div>

<!-- JS -->

<script>

function togglePassword(){

    const password =
        document.getElementById("password");

    const eyeIcon =
        document.getElementById("eyeIcon");

    if(password.type === "password"){

        password.type = "text";

        eyeIcon.classList.remove("fa-eye");

        eyeIcon.classList.add("fa-eye-slash");

    } else {

        password.type = "password";

        eyeIcon.classList.remove("fa-eye-slash");

        eyeIcon.classList.add("fa-eye");
    }
}

</script>

</body>
</html>