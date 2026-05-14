<?php
// admin/edit_user.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ===========================
// AUTHENTICATION & SECURITY
// ===========================

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {

    header("Location: login.php");
    exit();
}

// Prevent browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// ===========================
// VALIDATE USER ID
// ===========================

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {

    $_SESSION['error'] = "Invalid user ID.";

    header("Location: users.php");
    exit();
}

$user_id = intval($_GET['id']);

// ===========================
// FETCH USER
// ===========================

$stmt = $conn->prepare("
    SELECT *
    FROM users
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {

    $_SESSION['error'] = "User not found.";

    header("Location: users.php");
    exit();
}

$user = $result->fetch_assoc();

$error = "";

// ===========================
// UPDATE USER
// ===========================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // =======================
    // CSRF VALIDATION
    // =======================

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        die("Invalid CSRF token.");
    }

    // =======================
    // SANITIZE INPUTS
    // =======================

    $name      = trim($_POST['name']);
    $email     = trim($_POST['email']);
    $phone     = trim($_POST['phone']);
    $id_no     = trim($_POST['id_no']);
    $user_type = trim($_POST['user_type']);
    $status    = trim($_POST['status']);
    $password  = trim($_POST['password']);

    // =======================
    // VALIDATION
    // =======================

    if (
        empty($name) ||
        empty($email) ||
        empty($phone) ||
        empty($user_type) ||
        empty($status)
    ) {

        $error = "All required fields are required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Invalid email address.";

    } elseif (!preg_match('/^(07|01|\+254)[0-9]{8}$/', $phone)) {

        $error = "Invalid Kenyan phone number.";

    } elseif (!in_array($user_type, ['admin', 'staff', 'customer'])) {

        $error = "Invalid user role.";

    } elseif (!in_array($status, ['active', 'inactive'])) {

        $error = "Invalid account status.";

    }

    // =======================
    // PREVENT SELF DEMOTION
    // =======================

    if (
        $user_id == $_SESSION['user_id'] &&
        $user_type !== 'admin'
    ) {

        $error = "You cannot remove your own admin privileges.";
    }

    // =======================
    // PREVENT SELF DISABLE
    // =======================

    if (
        $user_id == $_SESSION['user_id'] &&
        $status !== 'active'
    ) {

        $error = "You cannot deactivate your own account.";
    }

    // =======================
    // CHECK DUPLICATE EMAIL
    // =======================

    if (empty($error)) {

        $checkEmail = $conn->prepare("
            SELECT id
            FROM users
            WHERE email = ?
            AND id != ?
            LIMIT 1
        ");

        $checkEmail->bind_param("si", $email, $user_id);
        $checkEmail->execute();

        $emailResult = $checkEmail->get_result();

        if ($emailResult->num_rows > 0) {

            $error = "Email already exists.";
        }

        $checkEmail->close();
    }

    // =======================
    // UPDATE USER
    // =======================

    if (empty($error)) {

        $update = null;

        // WITH PASSWORD UPDATE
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
                        password = ?,
                        user_type = ?,
                        status = ?,
                        id_no = ?
                    WHERE id = ?
                ");

                if ($update) {
                    $update->bind_param(
                        "sssssssi",
                        $name,
                        $email,
                        $phone,
                        $hashed_password,
                        $user_type,
                        $status,
                        $id_no,
                        $user_id
                    );
                } else {
                    $error = "Database error: " . $conn->error;
                }
            }

        } else {

            // WITHOUT PASSWORD UPDATE

            $update = $conn->prepare("
                UPDATE users
                SET
                    name = ?,
                    email = ?,
                    phone = ?,
                    user_type = ?,
                    status = ?,
                    id_no = ?
                WHERE id = ?
            ");

            if ($update) {
                $update->bind_param(
                    "ssssssi",
                    $name,
                    $email,
                    $phone,
                    $user_type,
                    $status,
                    $id_no,
                    $user_id
                );
            } else {
                $error = "Database error: " . $conn->error;
            }
        }

        // EXECUTE UPDATE

        if (empty($error) && $update instanceof mysqli_stmt) {

            if ($update->execute()) {

                $_SESSION['success'] =
                    "User updated successfully.";

                $update->close();

                header("Location: users.php");
                exit();

            } else {

                $error = "Failed to update user.";
                $update->close();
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

    <title>Edit User</title>

    <!-- Bootstrap -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Font Awesome -->

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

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

/* CARD */
.card{
    border:none;
    border-radius:16px;
    background:var(--card);
    box-shadow:0 6px 18px rgba(0,0,0,0.06);
    overflow:hidden;
}

/* HEADER */
.card-header{
    background:var(--dark);
    color:#fff;
    border:none;
    padding:18px 20px;
}

/* AVATAR */
.avatar{
    width:48px;
    height:48px;
    border-radius:50%;
    background:var(--primary);
    display:flex;
    align-items:center;
    justify-content:center;
    color:#fff;
    font-weight:700;
    font-size:18px;
}

/* FORM ELEMENTS */
.form-control,
.form-select{
    border-radius:12px;
    padding:12px;
    border:1px solid #e5e7eb;
}

.form-control:focus,
.form-select:focus{
    border-color:var(--primary);
    box-shadow:0 0 0 0.15rem rgba(37,99,235,0.15);
}

/* LABELS */
.form-label{
    font-weight:600;
    color:#374151;
}

/* PRIMARY BUTTON */
.btn-primary{
    background:var(--primary);
    border:none;
    border-radius:12px;
    font-weight:600;
}

.btn-primary:hover{
    background:#1d4ed8;
}

/* SECONDARY BUTTON */
.btn-secondary{
    border-radius:12px;
}

/* BACK BUTTON */
.btn-light{
    border-radius:12px;
    font-weight:600;
}

/* INPUT GROUP BUTTON */
.btn-outline-secondary{
    border-radius:0 12px 12px 0;
}

/* PAGE WRAPPER */
.container{
    max-width:950px;
}

/* SECTION SPACING */
.mb-3, .mb-4{
    margin-bottom:16px !important;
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

                    <div class="d-flex align-items-center gap-3">

                        <div class="avatar">
                            <?= strtoupper(substr($user['name'],0,1)); ?>
                        </div>

                        <div>

                            <h4 class="mb-0">
                                Edit User
                            </h4>

                            <small>
                                <?= htmlspecialchars($user['email']); ?>
                            </small>

                        </div>

                    </div>

                    <a href="users.php"
                       class="btn btn-light btn-sm">

                        <i class="fa fa-arrow-left"></i>
                        Back

                    </a>

                </div>

                <!-- BODY -->

                <div class="card-body p-4">

                    <!-- ALERT -->

                    <?php if (!empty($error)) : ?>

                        <div class="alert alert-danger">

                            <?= htmlspecialchars($error); ?>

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
                                       value="<?= htmlspecialchars($user['name']); ?>"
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
                                       value="<?= htmlspecialchars($user['email']); ?>"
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
                                       value="<?= htmlspecialchars($user['phone']); ?>"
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
                                       value="<?= htmlspecialchars($user['id_no']); ?>">

                            </div>

                            <!-- USER ROLE -->

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    User Role
                                </label>

                                <select name="user_type"
                                        class="form-select"
                                        required>

                                    <option value="admin"
                                        <?= ($user['user_type'] === 'admin') ? 'selected' : ''; ?>>
                                        Admin
                                    </option>

                                    <option value="staff"
                                        <?= ($user['user_type'] === 'staff') ? 'selected' : ''; ?>>
                                        Staff
                                    </option>

                                    <option value="customer"
                                        <?= ($user['user_type'] === 'customer') ? 'selected' : ''; ?>>
                                        Customer
                                    </option>

                                </select>

                            </div>

                            <!-- STATUS -->

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Account Status
                                </label>

                                <select name="status"
                                        class="form-select"
                                        required>

                                    <option value="active"
                                        <?= ($user['status'] === 'active') ? 'selected' : ''; ?>>
                                        Active
                                    </option>

                                    <option value="inactive"
                                        <?= ($user['status'] === 'inactive') ? 'selected' : ''; ?>>
                                        Inactive
                                    </option>

                                </select>

                            </div>

                            <!-- CREATED -->

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Account Created
                                </label>

                                <input type="text"
                                       class="form-control"
                                       value="<?= !empty($user['created_at']) ? date('d M Y H:i', strtotime($user['created_at'])) : 'N/A'; ?>"
                                       readonly>

                            </div>

                            <!-- UPDATED -->

                            <div class="col-md-6 mb-3">

                                <label class="form-label">
                                    Last Updated
                                </label>

                                <input type="text"
                                       class="form-control"
                                       value="<?= !empty($user['updated_at']) ? date('d M Y H:i', strtotime($user['updated_at'])) : 'Never'; ?>"
                                       readonly>

                            </div>

                            <!-- PASSWORD -->

                            <div class="col-12 mb-4">

                                <label class="form-label">
                                    New Password
                                </label>

                                <div class="input-group">

                                    <input type="password"
                                           name="password"
                                           id="password"
                                           class="form-control"
                                           placeholder="Leave blank to keep current password">

                                    <button type="button"
                                            class="btn btn-outline-secondary"
                                            onclick="togglePassword()">

                                        <i class="fa fa-eye"></i>

                                    </button>

                                </div>

                                <small class="text-muted">
                                    Password must be at least 6 characters.
                                </small>

                            </div>

                        </div>

                        <!-- BUTTONS -->

                        <div class="d-flex justify-content-between">

                            <a href="users.php"
                               class="btn btn-secondary">

                                Cancel

                            </a>

                            <button type="submit"
                                    class="btn btn-primary">

                                <i class="fa fa-save"></i>
                                Update User

                            </button>

                        </div>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

<!-- Bootstrap JS -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- PASSWORD TOGGLE -->

<script>

function togglePassword() {

    const password =
        document.getElementById('password');

    if (password.type === 'password') {

        password.type = 'text';

    } else {

        password.type = 'password';
    }
}

// ===========================
// UNSAVED CHANGES WARNING
// ===========================

let formChanged = false;

document.querySelectorAll(
    "input, select"
).forEach(el => {

    el.addEventListener(
        "change",
        () => {

            formChanged = true;
        }
    );

});

window.addEventListener(
    "beforeunload",
    function (e) {

        if (formChanged) {

            e.preventDefault();
            e.returnValue = '';
        }
    }
);

document.querySelector(
    "form"
).addEventListener(
    "submit",
    () => {

        formChanged = false;
    }
);

</script>

</body>
</html>