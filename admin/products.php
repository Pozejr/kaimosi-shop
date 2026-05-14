<?php
// admin/products.php

require_once "../config.php";
require_once "../functions.php";

// ================= SECURITY =================

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['user_type'] !== 'admin'
) {
    header("Location: login.php");
    exit();
}

// ================= CSRF TOKEN =================

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$success = "";
$error   = "";

// ================= ADD PRODUCT =================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {

    // Validate CSRF
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid CSRF Token");
    }

    $name        = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price       = floatval($_POST['price']);
    $quantity    = intval($_POST['quantity']);
    $category_id = intval($_POST['category_id']);

    // Validation
    if (empty($name)) {

        $error = "Product name is required.";

    } elseif ($price <= 0) {

        $error = "Invalid product price.";

    } elseif ($quantity < 0) {

        $error = "Quantity cannot be negative.";

    } else {

        // Default image
        $image = "noimage.png";

        // Upload image
        if (
            isset($_FILES['image']) &&
            $_FILES['image']['error'] === 0
        ) {

            $allowed = ['jpg', 'jpeg', 'png', 'webp'];

            $fileName = $_FILES['image']['name'];
            $tmpName  = $_FILES['image']['tmp_name'];

            $ext = strtolower(
                pathinfo($fileName, PATHINFO_EXTENSION)
            );

            if (!in_array($ext, $allowed)) {

                $error = "Invalid image format.";

            } else {

                $image =
                    time() .
                    "_" .
                    uniqid() .
                    "." .
                    $ext;

                $target =
                    "../assets/images/" . $image;

                move_uploaded_file($tmpName, $target);
            }
        }

        // Insert product
        if (empty($error)) {

            $stmt = $conn->prepare("
                INSERT INTO products
                (
                    name,
                    description,
                    price,
                    quantity,
                    image,
                    category_id,
                    created_at
                )
                VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");

            $stmt->bind_param(
                "ssdisi",
                $name,
                $description,
                $price,
                $quantity,
                $image,
                $category_id
            );

            if ($stmt->execute()) {

                $success = "✅ Product added successfully.";

            } else {

                $error = "Failed to add product.";
            }

            $stmt->close();
        }
    }
}

// ================= DELETE PRODUCT =================

if (
    isset($_GET['delete']) &&
    is_numeric($_GET['delete'])
) {

    $product_id = intval($_GET['delete']);

    // Fetch image
    $img = $conn->prepare("
        SELECT image
        FROM products
        WHERE id = ?
        LIMIT 1
    ");

    $img->bind_param("i", $product_id);
    $img->execute();

    $result = $img->get_result();

    if ($result->num_rows > 0) {

        $product = $result->fetch_assoc();

        // Delete image file
        if (
            !empty($product['image']) &&
            $product['image'] !== 'noimage.png'
        ) {

            $path =
                "../assets/images/" .
                $product['image'];

            if (file_exists($path)) {
                unlink($path);
            }
        }

        // Delete product
        $delete = $conn->prepare("
            DELETE FROM products
            WHERE id = ?
        ");

        $delete->bind_param("i", $product_id);

        if ($delete->execute()) {

            $success = "✅ Product deleted successfully.";

        } else {

            $error = "Failed to delete product.";
        }

        $delete->close();
    }

    $img->close();
}

// ================= FETCH PRODUCTS =================

$products = runQuery($conn, "
    SELECT
        p.id,
        p.name,
        p.description,
        p.price,
        p.quantity,
        p.image,
        c.name AS category_name
    FROM products p
    LEFT JOIN categories c
        ON p.category_id = c.id
    ORDER BY p.id DESC
");

// ================= FETCH CATEGORIES =================

$categories = runQuery($conn, "
    SELECT id, name
    FROM categories
    ORDER BY name ASC
");

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manage Products</title>

    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

       body{
    background:#f4f6f9;
    font-family:Arial, sans-serif;
}

/* PAGE HEADER */
h2{
    color:#111827;
}

/* CARDS */
.card{
    border:none;
    border-radius:16px;
    box-shadow:0 6px 18px rgba(0,0,0,0.08);
    overflow:hidden;
}

/* CARD HEADERS */
.card-header{
    background:#111827 !important;
    color:#ffffff !important;
    border-bottom:none;
    font-weight:600;
}

/* FORM INPUTS */
.form-control,
.form-select{
    border-radius:10px;
    border:1px solid #e5e7eb;
}

.form-control:focus,
.form-select:focus{
    border-color:#2563eb;
    box-shadow:0 0 0 0.2rem rgba(37,99,235,0.15);
}

/* PRIMARY BUTTON */
.btn-primary{
    background:#2563eb;
    border:none;
    border-radius:10px;
}

.btn-primary:hover{
    background:#1d4ed8;
}

/* BACK BUTTON */
.btn-dark{
    background:#111827;
    border:none;
    border-radius:10px;
}

/* TABLE HEADER */
.table thead{
    background:#111827;
    color:#ffffff;
}

.table tbody tr:hover{
    background:#f1f5f9;
}

/* PRODUCT IMAGE */
.product-image{
    width:70px;
    height:70px;
    object-fit:cover;
    border-radius:12px;
    border:1px solid #e5e7eb;
}

/* STOCK BADGES */
.stock-badge{
    padding:6px 12px;
    border-radius:999px;
    font-size:13px;
    font-weight:600;
}

/* STOCK COLORS (ONLY BLUE/GREEN SYSTEM) */
.low-stock{
    background:#111827;
    color:#ffffff;
}

.medium-stock{
    background:#2563eb;
    color:#ffffff;
}

.good-stock{
    background:#16a34a;
    color:#ffffff;
}

/* ALERTS */
.alert-success{
    background:#16a34a;
    color:#ffffff;
    border:none;
}

.alert-danger{
    background:#111827;
    color:#ffffff;
    border:none;
}

/* ICON BUTTONS */
.btn-warning{
    background:#2563eb;
    border:none;
    color:#ffffff;
    border-radius:8px;
}

.btn-warning:hover{
    background:#1d4ed8;
}

.btn-danger{
    background:#111827;
    border:none;
    border-radius:8px;
}

.btn-danger:hover{
    opacity:0.85;
}
    </style>

</head>

<body>

<div class="container py-4">

    <!-- HEADER -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="fw-bold">
                <i class="fa-solid fa-box-open"></i>
                Manage Products
            </h2>

            <p class="text-muted mb-0">
                Add, manage and delete products
            </p>

        </div>

        <a href="dashboard.php"
           class="btn btn-dark">

            <i class="fa fa-arrow-left"></i>
            Dashboard

        </a>

    </div>

    <!-- ALERTS -->

    <?php if (!empty($success)): ?>

        <div class="alert alert-success">
            <?= htmlspecialchars($success); ?>
        </div>

    <?php endif; ?>

    <?php if (!empty($error)): ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($error); ?>
        </div>

    <?php endif; ?>

    <!-- ADD PRODUCT -->

    <div class="card mb-4">

        <div class="card-header bg-dark text-white">

            <h5 class="mb-0">
                Add New Product
            </h5>

        </div>

        <div class="card-body">

            <form method="POST"
                  enctype="multipart/form-data">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= $_SESSION['csrf_token']; ?>">

                <div class="row">

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Product Name
                        </label>

                        <input type="text"
                               name="name"
                               class="form-control"
                               required>

                    </div>

                    <div class="col-md-3 mb-3">

                        <label class="form-label">
                            Price
                        </label>

                        <input type="number"
                               step="0.01"
                               name="price"
                               class="form-control"
                               required>

                    </div>

                    <div class="col-md-3 mb-3">

                        <label class="form-label">
                            Quantity
                        </label>

                        <input type="number"
                               name="quantity"
                               class="form-control"
                               value="0"
                               min="0"
                               required>

                    </div>

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Category
                        </label>

                        <select name="category_id"
                                class="form-select">

                            <option value="0">
                                Select Category
                            </option>

                            <?php while($cat = $categories->fetch_assoc()): ?>

                                <option value="<?= $cat['id']; ?>">

                                    <?= htmlspecialchars($cat['name']); ?>

                                </option>

                            <?php endwhile; ?>

                        </select>

                    </div>

                    <div class="col-md-6 mb-3">

                        <label class="form-label">
                            Product Image
                        </label>

                        <input type="file"
                               name="image"
                               class="form-control">

                    </div>

                    <div class="col-12 mb-3">

                        <label class="form-label">
                            Description
                        </label>

                        <textarea name="description"
                                  rows="4"
                                  class="form-control"></textarea>

                    </div>

                </div>

                <button type="submit"
                        name="add_product"
                        class="btn btn-primary">

                    <i class="fa fa-plus"></i>
                    Add Product

                </button>

            </form>

        </div>

    </div>

    <!-- PRODUCTS TABLE -->

    <div class="card">

        <div class="card-header bg-dark text-white">

            <h5 class="mb-0">
                All Products
            </h5>

        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>

                        <tr>

                            <th>ID</th>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th width="150">Action</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($products && $products->num_rows > 0): ?>

                        <?php while($row = $products->fetch_assoc()): ?>

                            <?php

                                $qty = intval($row['quantity']);

                                if ($qty <= 5) {

                                    $stockClass = "low-stock";
                                    $stockText  = "Low Stock";

                                } elseif ($qty <= 20) {

                                    $stockClass = "medium-stock";
                                    $stockText  = "Medium";

                                } else {

                                    $stockClass = "good-stock";
                                    $stockText  = "In Stock";
                                }
                            ?>

                            <tr>

                                <td>
                                    <?= $row['id']; ?>
                                </td>

                                <td>

                                    <?php if (
                                        !empty($row['image']) &&
                                        file_exists("../assets/images/" . $row['image'])
                                    ): ?>

                                        <img src="../assets/images/<?= htmlspecialchars($row['image']); ?>"
                                             class="product-image">

                                    <?php else: ?>

                                        <span class="text-muted">
                                            No Image
                                        </span>

                                    <?php endif; ?>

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

                                    <span class="stock-badge <?= $stockClass; ?>">

                                        <?= $qty; ?> - <?= $stockText; ?>

                                    </span>

                                </td>

                                <td>

                                    <a href="edit_product.php?id=<?= $row['id']; ?>"
                                       class="btn btn-warning btn-sm">

                                        <i class="fa fa-edit"></i>

                                    </a>

                                    <a href="products.php?delete=<?= $row['id']; ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Delete this product?');">

                                        <i class="fa fa-trash"></i>

                                    </a>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>