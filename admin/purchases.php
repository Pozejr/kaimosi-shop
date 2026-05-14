<?php
// admin/purchases.php

session_start();
require_once "../config.php";
require_once "../functions.php";

// =========================================
// SECURITY
// =========================================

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

// =========================================
// CSRF TOKEN
// =========================================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// =========================================
// ADD PURCHASE
// =========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_purchase'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    $product_id      = intval($_POST['product_id']);
    $supplier_name   = trim($_POST['supplier_name']);
    $purchase_source = trim($_POST['purchase_source']);
    $buying_price    = floatval($_POST['buying_price']);
    $quantity        = intval($_POST['quantity']);

    if (
        $product_id <= 0 ||
        empty($supplier_name) ||
        empty($purchase_source) ||
        $buying_price <= 0 ||
        $quantity <= 0
    ) {
        $_SESSION['error'] = "Please fill all fields correctly.";
    } else {

        $total_cost = $buying_price * $quantity;

        // 🔥 USE TRANSACTION (CRITICAL FIX)
        $conn->begin_transaction();

        try {

            // INSERT PURCHASE
            $stmt = $conn->prepare("
                INSERT INTO purchases
                (
                    product_id,
                    supplier_name,
                    purchase_source,
                    buying_price,
                    quantity,
                    total_cost,
                    purchased_by,
                    created_at
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");

            $stmt->bind_param(
                "issdidi",
                $product_id,
                $supplier_name,
                $purchase_source,
                $buying_price,
                $quantity,
                $total_cost,
                $_SESSION['user_id']
            );

            if (!$stmt->execute()) {
                throw new Exception("Insert failed");
            }

            $purchase_id = $stmt->insert_id;

            // UPDATE STOCK
            $update = $conn->prepare("
                UPDATE products
                SET quantity = quantity + ?
                WHERE id = ?
            ");

            $update->bind_param("ii", $quantity, $product_id);

            if (!$update->execute()) {
                throw new Exception("Stock update failed");
            }

            // COMMIT
            $conn->commit();

            $_SESSION['success'] = "Purchase recorded successfully.";

            // 🔥 REDIRECT TO PRINTABLE PO
            header("Location: purchase_order.php?id=" . $purchase_id);
            exit();

        } catch (Exception $e) {

            $conn->rollback();
            $_SESSION['error'] = "Transaction failed. Try again.";
        }
    }

    header("Location: purchases.php");
    exit();
}

// =========================================
// FETCH PRODUCTS
// =========================================

$products = $conn->query("
    SELECT id, name, quantity
    FROM products
    ORDER BY name ASC
");

// =========================================
// FETCH PURCHASE HISTORY
// =========================================

$purchases = $conn->query("
    SELECT
        pu.*,
        p.name AS product_name,
        u.name AS admin_name
    FROM purchases pu
    LEFT JOIN products p ON pu.product_id = p.id
    LEFT JOIN users u ON pu.purchased_by = u.id
    ORDER BY pu.id DESC
");
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Purchases Management
    </title>

    <!-- Bootstrap -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Font Awesome -->

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

body{
    background:#f4f6f9;
    font-family: 'Segoe UI', sans-serif;
}

/* THEME COLORS */
:root{
    --primary:#2563eb;
    --dark:#0f172a;
    --accent:#10b981;
}

/* HEADER */
.page-header{
    background: linear-gradient(135deg, var(--dark), #1e293b);
    color:#fff;
    padding:25px;
    border-radius:18px;
    margin-bottom:25px;
    box-shadow:0 4px 12px rgba(0,0,0,0.15);
}

/* CARDS */
.card{
    border:none;
    border-radius:18px;
    overflow:hidden;
    box-shadow:0 4px 15px rgba(0,0,0,0.08);
}

.card-header{
    background:var(--dark);
    color:#fff;
    padding:18px 20px;
}

/* FORM */
.form-control,
.form-select{
    height:50px;
    border-radius:12px;
}

.form-control:focus,
.form-select:focus{
    border-color:var(--primary);
    box-shadow:0 0 0 0.2rem rgba(37,99,235,0.15);
}

/* BUTTONS */
.btn-primary{
    background:var(--primary);
    border:none;
    height:50px;
    border-radius:12px;
    font-weight:600;
}

.btn-primary:hover{
    background:#1d4ed8;
}

.btn-light{
    border-radius:12px;
}

/* TABLE */
.table thead{
    background:var(--dark);
    color:#fff;
}

.table th,
.table td{
    vertical-align:middle;
}

/* BADGES */
.badge-stock{
    padding:8px 12px;
    border-radius:20px;
    font-size:12px;
}

.low-stock{
    background:#ef4444;
    color:#fff;
}

.medium-stock{
    background:#f59e0b;
    color:#000;
}

.good-stock{
    background:var(--accent);
    color:#fff;
}

/* TOTAL FIELD */
.total-box{
    background:#f1f5f9;
    font-weight:bold;
    color:var(--dark);
}

/* TABLE WRAPPER */
.table-responsive{
    border-radius:12px;
}
    </style>

</head>

<body>

<div class="container-fluid py-4">

    <!-- PAGE HEADER -->

    <div class="page-header d-flex justify-content-between align-items-center">

    <div>
        <h2 class="mb-1">
            <i class="fa fa-truck-loading"></i>
            Purchases Management
        </h2>
        <p class="mb-0 text-light opacity-75">
            Manage supplier purchases and inventory stock
        </p>
    </div>

    <a href="dashboard.php" class="btn btn-light">
        <i class="fa fa-arrow-left"></i>
        Dashboard
    </a>

</div>

    <!-- ALERTS -->

    <?php if(isset($_SESSION['success'])) : ?>

        <div class="alert alert-success alert-dismissible fade show">

            <?= htmlspecialchars($_SESSION['success']); ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>

        </div>

        <?php unset($_SESSION['success']); ?>

    <?php endif; ?>

    <?php if(isset($_SESSION['error'])) : ?>

        <div class="alert alert-danger alert-dismissible fade show">

            <?= htmlspecialchars($_SESSION['error']); ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>

        </div>

        <?php unset($_SESSION['error']); ?>

    <?php endif; ?>

    <div class="row">

        <!-- ADD PURCHASE -->

        <div class="col-lg-4 mb-4">

            <div class="card">

                <div class="card-header">

                    <h5 class="mb-0">

                        <i class="fa fa-cart-plus"></i>
                        Add Purchase

                    </h5>

                </div>

                <div class="card-body p-4">

                    <form method="POST">

                        <!-- CSRF -->

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= $_SESSION['csrf_token']; ?>">

                        <!-- PRODUCT -->

                        <div class="mb-3">

                            <label class="form-label">
                                Product
                            </label>

                            <select name="product_id"
                                    class="form-select"
                                    required>

                                <option value="">
                                    Select Product
                                </option>

                                <?php while($product = $products->fetch_assoc()) : ?>

                                    <?php

                                        $qty =
                                            intval($product['quantity']);

                                        if ($qty <= 5) {

                                            $stockClass =
                                                "low-stock";

                                            $stockText =
                                                "Low Stock";

                                        } elseif ($qty <= 20) {

                                            $stockClass =
                                                "medium-stock";

                                            $stockText =
                                                "Medium";

                                        } else {

                                            $stockClass =
                                                "good-stock";

                                            $stockText =
                                                "In Stock";
                                        }

                                    ?>

                                    <option value="<?= $product['id']; ?>">

                                        <?= htmlspecialchars($product['name']); ?>

                                        -
                                        Stock:
                                        <?= $qty; ?>

                                        (<?= $stockText; ?>)

                                    </option>

                                <?php endwhile; ?>

                            </select>

                        </div>

                        <!-- SUPPLIER -->

                        <div class="mb-3">

                            <label class="form-label">
                                Supplier Name
                            </label>

                            <input type="text"
                                   name="supplier_name"
                                   class="form-control"
                                   placeholder="Enter supplier name"
                                   required>

                        </div>

                        <!-- PURCHASE SOURCE -->

                        <div class="mb-3">

                            <label class="form-label">
                                Purchased From
                            </label>

                            <input type="text"
                                   name="purchase_source"
                                   class="form-control"
                                   placeholder="Shop / Company / Market"
                                   required>

                        </div>

                        <!-- BUYING PRICE -->

                        <div class="mb-3">

                            <label class="form-label">
                                Buying Price
                            </label>

                            <input type="number"
                                   step="0.01"
                                   min="1"
                                   name="buying_price"
                                   id="buying_price"
                                   class="form-control"
                                   placeholder="0.00"
                                   required>

                        </div>

                        <!-- QUANTITY -->

                        <div class="mb-3">

                            <label class="form-label">
                                Quantity Bought
                            </label>

                            <input type="number"
                                   min="1"
                                   name="quantity"
                                   id="quantity"
                                   class="form-control"
                                   placeholder="0"
                                   required>

                        </div>

                        <!-- TOTAL COST -->

                        <div class="mb-4">

                            <label class="form-label">
                                Total Cost
                            </label>

                            <input type="text"
                                   id="total_cost"
                                   class="form-control total-box"
                                   readonly>

                        </div>

                        <!-- BUTTON -->

                        <button type="submit"
                                name="add_purchase"
                                class="btn btn-primary w-100">

                            <i class="fa fa-save"></i>
                            Save Purchase

                        </button>

                    </form>

                </div>

            </div>

        </div>

        <!-- PURCHASE HISTORY -->

        <div class="col-lg-8 mb-4">

            <div class="card">

                <div class="card-header">

                    <h5 class="mb-0">

                        <i class="fa fa-clock-rotate-left"></i>
                        Purchase History

                    </h5>

                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead>

                                <tr>

                                    <th>ID</th>
                                    <th>Product</th>
                                    <th>Supplier</th>
                                    <th>Purchased From</th>
                                    <th>Buying Price</th>
                                    <th>Qty</th>
                                    <th>Total Cost</th>
                                    <th>Admin</th>
                                    <th>Date</th>

                                </tr>

                            </thead>

                            <tbody>

                            <?php if($purchases && $purchases->num_rows > 0) : ?>

                                <?php while($row = $purchases->fetch_assoc()) : ?>

                                    <tr>

                                        <td>
                                            #<?= $row['id']; ?>
                                        </td>

                                        <td>

                                            <strong>
                                                <?= htmlspecialchars($row['product_name']); ?>
                                            </strong>

                                        </td>

                                        <td>
                                            <?= htmlspecialchars($row['supplier_name']); ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($row['purchase_source']); ?>
                                        </td>

                                        <td>

                                            KES
                                            <?= number_format($row['buying_price'], 2); ?>

                                        </td>

                                        <td>

                                            <span class="badge good-stock badge-stock">

                                                <?= $row['quantity']; ?>

                                            </span>

                                        </td>

                                        <td>

                                            <strong>

                                                KES
                                                <?= number_format($row['total_cost'], 2); ?>

                                            </strong>

                                        </td>

                                        <td>

                                            <?= htmlspecialchars($row['admin_name']); ?>

                                        </td>

                                        <td>

                                            <?= date(
                                                "d M Y H:i",
                                                strtotime($row['created_at'])
                                            ); ?>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else : ?>

                                <tr>

                                    <td colspan="9"
                                        class="text-center text-muted py-5">

                                        No purchase records found.

                                    </td>

                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<!-- TOTAL COST CALCULATOR -->

<script>

const buyingPrice =
    document.getElementById("buying_price");

const quantity =
    document.getElementById("quantity");

const totalCost =
    document.getElementById("total_cost");

function calculateTotal(){

    let price =
        parseFloat(buyingPrice.value) || 0;

    let qty =
        parseInt(quantity.value) || 0;

    let total =
        price * qty;

    totalCost.value =
        "KES " + total.toLocaleString(
            undefined,
            {
                minimumFractionDigits:2,
                maximumFractionDigits:2
            }
        );
}

buyingPrice.addEventListener(
    "input",
    calculateTotal
);

quantity.addEventListener(
    "input",
    calculateTotal
);

</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>