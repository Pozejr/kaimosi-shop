<?php
// staff/stock.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ================= SECURITY =================

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['user_type'] !== 'staff'
) {
    header("Location: login.php");
    exit();
}

// ================= CSRF TOKEN =================

if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] =
        bin2hex(random_bytes(32));
}

// ================= ALERTS =================

$success = "";
$error   = "";

// ================= ADD NEW STOCK =================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['add_stock'])
) {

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

    $product_id = intval($_POST['product_id']);
    $quantity   = intval($_POST['quantity']);
    $note       = trim($_POST['note']);

    if ($product_id <= 0 || $quantity <= 0) {

        $error =
            "Please enter valid stock details.";

    } else {

        // Check product
        $check = $conn->prepare("
            SELECT id, stock
            FROM products
            WHERE id = ?
            LIMIT 1
        ");

        $check->bind_param("i", $product_id);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows === 0) {

            $error = "Product not found.";

        } else {

            $product = $result->fetch_assoc();

            // Update stock
            $update = $conn->prepare("
                UPDATE products
                SET stock = stock + ?
                WHERE id = ?
            ");

            $update->bind_param(
                "ii",
                $quantity,
                $product_id
            );

            if ($update->execute()) {

                // Record stock movement
                $movement = $conn->prepare("
                    INSERT INTO stock_movements
                    (
                        product_id,
                        staff_id,
                        movement_type,
                        quantity,
                        note,
                        created_at
                    )
                    VALUES
                    (
                        ?, ?, 'added', ?, ?, NOW()
                    )
                ");

                $movement->bind_param(
                    "iiis",
                    $product_id,
                    $_SESSION['user_id'],
                    $quantity,
                    $note
                );

                $movement->execute();

                $success =
                    "Stock added successfully.";

            } else {

                $error =
                    "Failed to add stock.";
            }
        }
    }
}

// ================= UPDATE STOCK =================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['update_stock'])
) {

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

    $product_id = intval($_POST['product_id']);
    $new_stock  = intval($_POST['new_stock']);
    $note       = trim($_POST['update_note']);

    if ($product_id <= 0 || $new_stock < 0) {

        $error =
            "Invalid stock quantity.";

    } else {

        // Get current stock
        $check = $conn->prepare("
            SELECT stock
            FROM products
            WHERE id = ?
            LIMIT 1
        ");

        $check->bind_param("i", $product_id);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows === 0) {

            $error =
                "Product not found.";

        } else {

            $product =
                $result->fetch_assoc();

            $old_stock =
                intval($product['stock']);

            // Calculate movement
            $difference =
                $new_stock - $old_stock;

            // Update stock
            $update = $conn->prepare("
                UPDATE products
                SET stock = ?
                WHERE id = ?
            ");

            $update->bind_param(
                "ii",
                $new_stock,
                $product_id
            );

            if ($update->execute()) {

                // Determine movement type
                $movement_type =
                    $difference >= 0
                    ? 'increase'
                    : 'decrease';

                // Save movement
                $movement = $conn->prepare("
                    INSERT INTO stock_movements
                    (
                        product_id,
                        staff_id,
                        movement_type,
                        quantity,
                        note,
                        created_at
                    )
                    VALUES
                    (
                        ?, ?, ?, ?, ?, NOW()
                    )
                ");

                $qty_moved =
                    abs($difference);

                $movement->bind_param(
                    "iisis",
                    $product_id,
                    $_SESSION['user_id'],
                    $movement_type,
                    $qty_moved,
                    $note
                );

                $movement->execute();

                $success =
                    "Stock updated successfully.";

            } else {

                $error =
                    "Failed to update stock.";
            }
        }
    }
}

// ================= FETCH PRODUCTS =================

$products = $conn->query("
    SELECT
        p.*,
        c.name AS category_name
    FROM products p
    LEFT JOIN categories c
        ON p.category_id = c.id
    ORDER BY p.id DESC
");

// ================= FETCH STOCK MOVEMENTS =================

$movements = $conn->query("
SELECT
    sm.*,
    p.name AS product_name,
    u.name AS staff_name
FROM stock_movements sm
LEFT JOIN products p
    ON sm.product_id = p.id
LEFT JOIN users u
    ON sm.created_by = u.id
ORDER BY sm.id DESC
LIMIT 50
");

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>
        Staff Stock Management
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
            font-family:Arial,sans-serif;
        }

        .page-header{
            background:#111827;
            color:#fff;
            padding:20px;
            border-radius:15px;
            margin-bottom:25px;
        }

        .card{
            border:none;
            border-radius:15px;
            box-shadow:0 4px 15px rgba(0,0,0,0.08);
        }

        .card-header{
            background:#111827;
            color:#fff;
            border-radius:15px 15px 0 0 !important;
        }

        .form-control,
        .form-select{
            height:48px;
            border-radius:10px;
        }

        textarea.form-control{
            height:auto;
        }

        .btn-primary{
            background:#2563eb;
            border:none;
            border-radius:10px;
            font-weight:bold;
            height:48px;
        }

        .btn-primary:hover{
            background:#1d4ed8;
        }

        .table thead{
            background:#111827;
            color:#fff;
        }

        .product-image{
            width:60px;
            height:60px;
            object-fit:cover;
            border-radius:10px;
            border:1px solid #ddd;
        }

        .badge-low{
            background:#dc3545;
        }

        .badge-medium{
            background:#f59e0b;
        }

        .badge-good{
            background:#10b981;
        }

        .movement-added{
            background:#10b981;
        }

        .movement-decrease{
            background:#dc3545;
        }

        .movement-increase{
            background:#2563eb;
        }

    </style>

</head>

<body>

<div class="container-fluid py-4">

    <!-- HEADER -->

    <div class="page-header d-flex justify-content-between align-items-center">

        <div>

            <h2 class="mb-1">

                <i class="fa fa-boxes-stacked"></i>
                Stock Management

            </h2>

            <p class="mb-0">

                Add stock, update stock and track stock movements

            </p>

        </div>

        <a href="dashboard.php"
           class="btn btn-light">

            <i class="fa fa-arrow-left"></i>
            Dashboard

        </a>

    </div>

    <!-- ALERTS -->

    <?php if(!empty($success)) : ?>

        <div class="alert alert-success alert-dismissible fade show">

            <?= htmlspecialchars($success); ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>

    <?php if(!empty($error)) : ?>

        <div class="alert alert-danger alert-dismissible fade show">

            <?= htmlspecialchars($error); ?>

            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"></button>

        </div>

    <?php endif; ?>

    <div class="row">

        <!-- STOCK TABLE -->

        <div class="col-lg-8 mb-4">

            <div class="card">

                <div class="card-header">

                    <h5 class="mb-0">

                        Current Product Stock

                    </h5>

                </div>

                <div class="card-body">

                    <div class="table-responsive">

                        <table class="table table-hover align-middle">

                            <thead>

                                <tr>

                                    <th>ID</th>
                                    <th>Image</th>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Price</th>
                                    <th>Stock</th>
                                    <th width="220">
                                        Update Stock
                                    </th>

                                </tr>

                            </thead>

                            <tbody>

                            <?php if($products && $products->num_rows > 0) : ?>

                                <?php while($row = $products->fetch_assoc()) : ?>

                                    <?php

                                    $stock =
                                        intval($row['stock']);

                                    if($stock <= 5){

                                        $badge =
                                            "badge-low";

                                        $text =
                                            "Low";

                                    } elseif($stock <= 20){

                                        $badge =
                                            "badge-medium";

                                        $text =
                                            "Medium";

                                    } else {

                                        $badge =
                                            "badge-good";

                                        $text =
                                            "Good";
                                    }

                                    ?>

                                    <tr>

                                        <td>
                                            #<?= $row['id']; ?>
                                        </td>

                                        <td>

                                            <img src="../assets/images/<?= htmlspecialchars($row['image']); ?>"
                                                 class="product-image">

                                        </td>

                                        <td>

                                            <strong>

                                                <?= htmlspecialchars($row['name']); ?>

                                            </strong>

                                        </td>

                                        <td>

                                            <?= htmlspecialchars($row['category_name'] ?? 'N/A'); ?>

                                        </td>

                                        <td>

                                            KES <?= number_format($row['price'], 2); ?>

                                        </td>

                                        <td>

                                            <span class="badge <?= $badge; ?> text-white">

                                                <?= $stock; ?>
                                                - <?= $text; ?>

                                            </span>

                                        </td>

                                        <td>

                                            <form method="POST"
                                                  class="d-flex gap-2">

                                                <input type="hidden"
                                                       name="csrf_token"
                                                       value="<?= $_SESSION['csrf_token']; ?>">

                                                <input type="hidden"
                                                       name="product_id"
                                                       value="<?= $row['id']; ?>">

                                                <input type="number"
                                                       name="new_stock"
                                                       class="form-control"
                                                       min="0"
                                                       value="<?= $stock; ?>"
                                                       required>

                                                <button type="submit"
                                                        name="update_stock"
                                                        class="btn btn-primary">

                                                    <i class="fa fa-save"></i>

                                                </button>

                                            </form>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else : ?>

                                <tr>

                                    <td colspan="7"
                                        class="text-center text-muted py-4">

                                        No products found.

                                    </td>

                                </tr>

                            <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </div>

        </div>

        <!-- ADD STOCK -->

        <div class="col-lg-4 mb-4">

            <div class="card mb-4">

                <div class="card-header">

                    <h5 class="mb-0">

                        Add New Stock

                    </h5>

                </div>

                <div class="card-body">

                    <form method="POST">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= $_SESSION['csrf_token']; ?>">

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

                                <?php

                                $productList = $conn->query("
                                    SELECT id, name
                                    FROM products
                                    ORDER BY name ASC
                                ");

                                while($product = $productList->fetch_assoc()) :

                                ?>

                                    <option value="<?= $product['id']; ?>">

                                        <?= htmlspecialchars($product['name']); ?>

                                    </option>

                                <?php endwhile; ?>

                            </select>

                        </div>

                        <div class="mb-3">

                            <label class="form-label">
                                Quantity
                            </label>

                            <input type="number"
                                   name="quantity"
                                   min="1"
                                   class="form-control"
                                   required>

                        </div>

                        <div class="mb-4">

                            <label class="form-label">
                                Note
                            </label>

                            <textarea name="note"
                                      class="form-control"
                                      rows="3"
                                      placeholder="Optional note"></textarea>

                        </div>

                        <button type="submit"
                                name="add_stock"
                                class="btn btn-primary w-100">

                            <i class="fa fa-plus"></i>
                            Add Stock

                        </button>

                    </form>

                </div>

            </div>

            <!-- MOVEMENTS -->

            <div class="card">

                <div class="card-header">

                    <h5 class="mb-0">

                        Stock Movements

                    </h5>

                </div>

                <div class="card-body">

                    <div style="max-height:500px; overflow:auto;">

                        <?php if($movements && $movements->num_rows > 0) : ?>

                            <?php while($move = $movements->fetch_assoc()) : ?>

                                <?php

                                $movementClass =
                                    "movement-added";

                                if(
                                    $move['movement_type']
                                    === 'decrease'
                                ){
                                    $movementClass =
                                        "movement-decrease";
                                }

                                if(
                                    $move['movement_type']
                                    === 'increase'
                                ){
                                    $movementClass =
                                        "movement-increase";
                                }

                                ?>

                                <div class="border rounded p-3 mb-3">

                                    <div class="d-flex justify-content-between mb-2">

                                        <strong>

                                            <?= htmlspecialchars($move['product_name']); ?>

                                        </strong>

                                        <span class="badge <?= $movementClass; ?> text-white">

                                            <?= strtoupper($move['movement_type']); ?>

                                        </span>

                                    </div>

                                    <div class="small text-muted mb-1">

                                        Qty:
                                        <?= $move['quantity']; ?>

                                    </div>

                                    <div class="small text-muted mb-1">

                                        Staff:
                                        <?= htmlspecialchars($move['staff_name']); ?>

                                    </div>

                                    <?php if(!empty($move['note'])) : ?>

                                        <div class="small">

                                            <?= htmlspecialchars($move['note']); ?>

                                        </div>

                                    <?php endif; ?>

                                    <div class="small text-muted mt-2">

                                        <?= date(
                                            "d M Y H:i",
                                            strtotime($move['created_at'])
                                        ); ?>

                                    </div>

                                </div>

                            <?php endwhile; ?>

                        <?php else : ?>

                            <p class="text-muted mb-0">

                                No stock movement records found.

                            </p>

                        <?php endif; ?>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>