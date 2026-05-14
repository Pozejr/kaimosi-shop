<?php
// staff/login.php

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
    isset($_SESSION['user_type']) &&
    $_SESSION['user_type'] === 'staff'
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

    // Sanitize input
    $email    = clean($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    // Validation
    if (empty($email) || empty($password)) {

        $error = "Please enter email and password.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Invalid email address.";

    } else {

        // Fetch staff user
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
            AND user_type = 'staff'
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
                strtolower($user['status']) === 'blocked'
            ) {

                $error = "Your staff account has been blocked.";

            }
            // Verify password
            elseif (
                password_verify(
                    $password,
                    $user['password']
                )
            ) {

                // Secure session
                session_regenerate_id(true);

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Staff Login - Kaimosi Shop</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

        :root{
            --primary:#2563eb;
            --dark:#111827;
            --bg:#f4f6f9;
            --card:#ffffff;
            --muted:#d1d5db;
        }

        body{
            margin:0;
            font-family: 'Segoe UI', sans-serif;
            background: var(--bg);
            height:100vh;
            display:flex;
            justify-content:center;
            align-items:center;
            overflow:hidden;
        }

        /* Soft animated background */
        body::before,
        body::after{
            content:"";
            position:absolute;
            width:400px;
            height:400px;
            background:rgba(37,99,235,0.08);
            border-radius:50%;
            animation: float 8s ease-in-out infinite;
            z-index:0;
        }

        body::before{
            top:-100px;
            left:-100px;
        }

        body::after{
            bottom:-120px;
            right:-120px;
            animation-delay:2s;
        }

        @keyframes float{
            0%,100%{ transform:translateY(0px); }
            50%{ transform:translateY(-25px); }
        }

        .login-card{
            width:100%;
            max-width:420px;
            background:var(--card);
            border-radius:18px;
            box-shadow:0 20px 50px rgba(0,0,0,0.12);
            overflow:hidden;
            z-index:10;
            animation: fadeIn 0.6s ease;
        }

        @keyframes fadeIn{
            from{ opacity:0; transform:translateY(20px); }
            to{ opacity:1; transform:translateY(0); }
        }

        .login-header{
            background:linear-gradient(135deg, var(--dark), #1f2937);
            color:#fff;
            text-align:center;
            padding:35px 20px;
        }

        .login-header i{
            font-size:50px;
            color:var(--primary);
            margin-bottom:10px;
        }

        .login-header h3{
            font-weight:700;
        }

        .login-body{
            padding:30px;
        }

        .form-label{
            font-weight:500;
            color:#374151;
        }

        .form-control{
            height:48px;
            border-radius:12px;
            border:1px solid #e5e7eb;
            transition:0.2s;
        }

        .form-control:focus{
            border-color:var(--primary);
            box-shadow:0 0 0 3px rgba(37,99,235,0.15);
        }

        .btn-login{
            height:48px;
            border-radius:12px;
            background:var(--primary);
            border:none;
            font-weight:600;
            transition:0.3s;
        }

        .btn-login:hover{
            background:#1d4ed8;
            transform:translateY(-2px);
        }

        .alert{
            border-radius:12px;
        }

        .footer-text{
            text-align:center;
            margin-top:20px;
            color:#9ca3af;
            font-size:13px;
        }

        .back-btn{
            border-radius:12px;
            border:1px solid #e5e7eb;
            color:#374151;
            transition:0.2s;
        }

        .back-btn:hover{
            background:#f3f4f6;
        }

    </style>

</head>

<body>

<div class="login-card">

    <!-- HEADER -->
    <div class="login-header">

        <i class="fa-solid fa-user-tie"></i>

        <h3>Staff Panel</h3>
        <p class="mb-0" style="color:#d1d5db;">
            Secure Staff Login Access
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

            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token']; ?>">

            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="Enter staff email" required>
            </div>

            <div class="mb-4">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="Enter password" required>
            </div>

            <button type="submit" class="btn btn-login w-100 text-white">
                <i class="fa-solid fa-right-to-bracket me-2"></i>
                Login
            </button>

        </form>

        <div class="text-center mt-4">
            <a href="../index.php" class="btn back-btn btn-sm">
                <i class="fa fa-arrow-left me-1"></i>
                Back to Shop
            </a>
        </div>

        <div class="footer-text">
            © <?= date("Y"); ?> Kaimosi Online Shop
        </div>

    </div>

</div>

</body>
</html>