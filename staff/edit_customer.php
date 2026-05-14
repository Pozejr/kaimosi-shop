<?php
// staff/edit_customer.php
session_start();
include("../config.php");
include("../functions.php");

// ✅ Ensure staff/admin is logged in
if (
    !isset($_SESSION['user_id']) ||
    !in_array($_SESSION['user_type'], ['staff', 'admin'])
) {
    header("Location: login.php");
    exit;
}

$message = "";
$message_type = "success";

// ✅ Validate customer ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid customer ID.";
    header("Location: customers.php");
    exit;
}

$customer_id = intval($_GET['id']);

// ✅ Fetch customer securely
$stmt = $conn->prepare("
    SELECT id, name, email, phone, status
    FROM users
    WHERE id = ? AND user_type = 'customer'
    LIMIT 1
");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    $_SESSION['error'] = "Customer not found.";
    header("Location: customers.php");
    exit;
}

$customer = $result->fetch_assoc();

// ✅ Handle update form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name   = trim($_POST['name']);
    $email  = trim($_POST['email']);
    $phone  = trim($_POST['phone']);
    $status = trim($_POST['status']);

    // ✅ Validation
    if (empty($name) || empty($email) || empty($phone)) {

        $message = "All fields are required.";
        $message_type = "danger";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Invalid email address.";
        $message_type = "danger";

    } elseif (!in_array($status, ['Active', 'Blocked'])) {

        $message = "Invalid customer status.";
        $message_type = "danger";

    } else {

        // ✅ Prevent duplicate email/phone
        $checkStmt = $conn->prepare("
            SELECT id
            FROM users
            WHERE (email = ? OR phone = ?)
            AND id != ?
            LIMIT 1
        ");
        $checkStmt->bind_param("ssi", $email, $phone, $customer_id);
        $checkStmt->execute();
        $exists = $checkStmt->get_result();

        if ($exists->num_rows > 0) {

            $message = "Email or phone number already exists.";
            $message_type = "danger";

        } else {

            // ✅ Update customer securely
            $updateStmt = $conn->prepare("
                UPDATE users
                SET name = ?, email = ?, phone = ?, status = ?
                WHERE id = ? AND user_type = 'customer'
            ");

            $updateStmt->bind_param(
                "ssssi",
                $name,
                $email,
                $phone,
                $status,
                $customer_id
            );

            if ($updateStmt->execute()) {

                $message = "✅ Customer updated successfully!";
                $message_type = "success";

                // Refresh customer data
                $stmt->execute();
                $customer = $stmt->get_result()->fetch_assoc();

            } else {

                $message = "❌ Failed to update customer.";
                $message_type = "danger";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Customer - Staff Panel</title>

    <link rel="stylesheet"
          href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

    <style>

    body {
        background: #f4f6f9;
        font-family: 'Segoe UI', sans-serif;
        color: #111827;
    }

    /* PAGE HEADER */
    .d-flex.justify-content-between {
        background: #ffffff;
        padding: 18px 22px;
        border-radius: 14px;
        box-shadow: 0 6px 18px rgba(0,0,0,0.06);
        margin-bottom: 20px;
        align-items: center;
    }

    h2 {
        font-weight: 700;
        margin: 0;
        color: #111827;
    }

    /* CARD */
    .card {
        border: none;
        border-radius: 16px;
        box-shadow: 0 10px 25px rgba(0,0,0,0.06);
        overflow: hidden;
    }

    .card-header {
        background: linear-gradient(135deg, #111827, #1f2937);
        color: #fff;
        font-weight: 600;
        padding: 16px 20px;
        border: none;
    }

    .card-body {
        padding: 24px;
        background: #ffffff;
    }

    /* FORM INPUTS */
    .form-control {
        border-radius: 12px;
        padding: 12px;
        border: 1px solid #e5e7eb;
        transition: 0.2s ease;
    }

    .form-control:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 4px rgba(37,99,235,0.15);
    }

    /* BUTTONS */
    .btn {
        border-radius: 12px;
        font-weight: 500;
        padding: 10px 16px;
        transition: 0.2s ease;
    }

    .btn-success {
        background: #16a34a;
        border: none;
    }

    .btn-success:hover {
        background: #12833a;
    }

    .btn-secondary {
        background: #111827;
        border: none;
    }

    .btn-secondary:hover {
        opacity: 0.85;
    }

    /* LABELS */
    label {
        font-weight: 600;
        margin-bottom: 6px;
        color: #111827;
    }

    /* ALERTS */
    .alert {
        border-radius: 12px;
        padding: 12px 16px;
        font-weight: 500;
    }

    .alert-success {
        background: rgba(22,163,74,0.12);
        border: 1px solid rgba(22,163,74,0.3);
        color: #16a34a;
    }

    .alert-danger {
        background: rgba(239,68,68,0.10);
        border: 1px solid rgba(239,68,68,0.25);
        color: #dc2626;
    }

    /* FORM SPACING */
    .form-group {
        margin-bottom: 16px;
    }

    /* RESPONSIVE */
    @media(max-width:768px){
        .d-flex.justify-content-between{
            flex-direction:column;
            align-items:flex-start;
            gap:10px;
        }
    }
</style>
</head>
<body>

<div class="container mt-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Edit Customer</h2>

        <a href="customers.php" class="btn btn-secondary">
            ← Back to Customers
        </a>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert alert-<?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header bg-dark text-white">
            Customer Information
        </div>

        <div class="card-body">

            <form action="" method="POST">

                <div class="form-group">
                    <label for="name">
                        Full Name
                    </label>

                    <input type="text"
                           name="name"
                           id="name"
                           class="form-control"
                           required
                           value="<?php echo htmlspecialchars($customer['name']); ?>">
                </div>

                <div class="form-group">
                    <label for="email">
                        Email Address
                    </label>

                    <input type="email"
                           name="email"
                           id="email"
                           class="form-control"
                           required
                           value="<?php echo htmlspecialchars($customer['email']); ?>">
                </div>

                <div class="form-group">
                    <label for="phone">
                        Phone Number
                    </label>

                    <input type="text"
                           name="phone"
                           id="phone"
                           class="form-control"
                           required
                           value="<?php echo htmlspecialchars($customer['phone']); ?>">
                </div>

                <div class="form-group">
                    <label for="status">
                        Account Status
                    </label>

                    <select name="status"
                            id="status"
                            class="form-control">

                        <option value="Active"
                            <?php echo ($customer['status'] === 'Active') ? 'selected' : ''; ?>>
                            Active
                        </option>

                        <option value="Blocked"
                            <?php echo ($customer['status'] === 'Blocked') ? 'selected' : ''; ?>>
                            Blocked
                        </option>

                    </select>
                </div>

                <button type="submit" class="btn btn-success">
                    Update Customer
                </button>

            </form>

        </div>
    </div>

</div>

</body>
</html>