<?php
// admin/categories.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ================= SECURITY =================

// Admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

// ================= ADD CATEGORY =================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {

    // Validate CSRF
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    $categoryName = trim($_POST['category_name']);

    // Validation
    if (empty($categoryName)) {

        $error = "Category name is required.";

    } elseif (strlen($categoryName) < 2) {

        $error = "Category name is too short.";

    } else {

        // Prevent duplicates
        $check = $conn->prepare("SELECT id FROM categories WHERE name = ?");
        $check->bind_param("s", $categoryName);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $error = "Category already exists.";

        } else {

            $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->bind_param("s", $categoryName);

            if ($stmt->execute()) {
                $message = "Category added successfully.";
            } else {
                $error = "Failed to add category.";
            }

            $stmt->close();
        }

        $check->close();
    }
}

// ================= DELETE CATEGORY =================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_category'])) {

    // Validate CSRF
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    $category_id = intval($_POST['category_id']);

    // Prevent deleting categories with products
    $checkProducts = $conn->prepare("
        SELECT id FROM products WHERE category_id = ? LIMIT 1
    ");

    $checkProducts->bind_param("i", $category_id);
    $checkProducts->execute();
    $productsResult = $checkProducts->get_result();

    if ($productsResult->num_rows > 0) {

        $error = "Cannot delete category with existing products.";

    } else {

        $delete = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $delete->bind_param("i", $category_id);

        if ($delete->execute()) {
            $message = "Category deleted successfully.";
        } else {
            $error = "Failed to delete category.";
        }

        $delete->close();
    }

    $checkProducts->close();
}

// ================= UPDATE CATEGORY =================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_category'])) {

    // Validate CSRF
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid CSRF token.");
    }

    $category_id   = intval($_POST['category_id']);
    $category_name = trim($_POST['category_name']);

    if (empty($category_name)) {

        $error = "Category name cannot be empty.";

    } else {

        // Duplicate check
        $check = $conn->prepare("
            SELECT id FROM categories
            WHERE name = ? AND id != ?
        ");

        $check->bind_param("si", $category_name, $category_id);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $error = "Another category with that name already exists.";

        } else {

            $update = $conn->prepare("
                UPDATE categories
                SET name = ?
                WHERE id = ?
            ");

            $update->bind_param("si", $category_name, $category_id);

            if ($update->execute()) {
                $message = "Category updated successfully.";
            } else {
                $error = "Failed to update category.";
            }

            $update->close();
        }

        $check->close();
    }
}

// ================= FETCH CATEGORIES =================

$categories = [];

$query = $conn->query("
    SELECT c.id, c.name,
    (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS total_products
    FROM categories c
    ORDER BY c.id DESC
");

if ($query && $query->num_rows > 0) {

    while ($row = $query->fetch_assoc()) {
        $categories[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>

body{
    background:#f4f6f9;
}

/* NAVBAR */
.navbar{
    background:#111827;
}

.navbar-brand,
.nav-link{
    color:white !important;
}

/* CARDS */
.card{
    border:none;
    border-radius:16px;
    box-shadow:0 6px 18px rgba(0,0,0,0.08);
}

/* TABLE HEADER */
.table th{
    background:#111827;
    color:#ffffff;
}

/* PRIMARY BUTTON (GREEN → BLUE SYSTEM) */
.btn-success{
    background:#16a34a;
    border:none;
    border-radius:10px;
}

.btn-success:hover{
    background:#14532d;
}

/* EDIT BUTTON */
.btn-warning{
    background:#2563eb;
    border:none;
    color:#fff;
    border-radius:8px;
}

.btn-warning:hover{
    background:#1d4ed8;
}

/* DELETE BUTTON */
.btn-danger{
    background:#111827;
    border:none;
    border-radius:8px;
}

.btn-danger:hover{
    opacity:0.85;
}

/* INPUTS */
.form-control{
    border-radius:10px;
    border:1px solid #e5e7eb;
}

.form-control:focus{
    border-color:#2563eb;
    box-shadow:0 0 0 0.2rem rgba(37,99,235,0.15);
}

/* MODAL */
.modal-content{
    border-radius:16px;
    border:none;
}

/* FOOTER */
.footer{
    margin-top:50px;
    padding:20px;
    text-align:center;
    background:#111827;
    color:#ffffff;
    border-radius:12px;
}
.footer span{
    color:#16a34a;
    font-weight:bold;
}
    </style>
</head>

<body>

<!-- NAVBAR -->

<nav class="navbar navbar-expand-lg">
    <div class="container">

        <a class="navbar-brand" href="dashboard.php">
            Admin Panel
        </a>

        <div class="ms-auto">

            <a href="dashboard.php" class="btn btn-light btn-sm">
                Dashboard
            </a>

            <a href="../logout.php" class="btn btn-danger btn-sm">
                Logout
            </a>

        </div>
    </div>
</nav>

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h2>Manage Categories</h2>

    </div>

    <!-- ALERTS -->

    <?php if (!empty($message)) : ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)) : ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <!-- ADD CATEGORY -->

    <div class="card mb-4">

        <div class="card-header">
            <strong>Add Category</strong>
        </div>

        <div class="card-body">

            <form method="POST">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= $_SESSION['csrf_token']; ?>">

                <div class="row">

                    <div class="col-md-10 mb-3">

                        <input type="text"
                               name="category_name"
                               class="form-control"
                               placeholder="Enter category name"
                               required>

                    </div>

                    <div class="col-md-2 mb-3">

                        <button type="submit"
                                name="add_category"
                                class="btn btn-success w-100">

                            Add

                        </button>

                    </div>

                </div>

            </form>

        </div>

    </div>

    <!-- CATEGORY TABLE -->

    <div class="card">

        <div class="card-header">
            <strong>All Categories</strong>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover align-middle">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Category</th>
                            <th>Total Products</th>
                            <th width="220">Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($categories) > 0) : ?>

                        <?php foreach ($categories as $cat) : ?>

                            <tr>

                                <td><?= $cat['id']; ?></td>

                                <td>
                                    <?= htmlspecialchars($cat['name']); ?>
                                </td>

                                <td>
                                    <?= $cat['total_products']; ?>
                                </td>

                                <td>

                                    <!-- EDIT BUTTON -->

                                    <button
                                        class="btn btn-warning btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#editModal<?= $cat['id']; ?>">

                                        Edit

                                    </button>

                                    <!-- DELETE FORM -->

                                    <form method="POST"
                                          style="display:inline;">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= $_SESSION['csrf_token']; ?>">

                                        <input type="hidden"
                                               name="category_id"
                                               value="<?= $cat['id']; ?>">

                                        <button type="submit"
                                                name="delete_category"
                                                class="btn btn-danger btn-sm"
                                                onclick="return confirm('Delete this category?')">

                                            Delete

                                        </button>

                                    </form>

                                </td>

                            </tr>

                            <!-- EDIT MODAL -->

                            <div class="modal fade"
                                 id="editModal<?= $cat['id']; ?>"
                                 tabindex="-1">

                                <div class="modal-dialog">

                                    <div class="modal-content">

                                        <form method="POST">

                                            <div class="modal-header">

                                                <h5 class="modal-title">
                                                    Edit Category
                                                </h5>

                                                <button type="button"
                                                        class="btn-close"
                                                        data-bs-dismiss="modal"></button>

                                            </div>

                                            <div class="modal-body">

                                                <input type="hidden"
                                                       name="csrf_token"
                                                       value="<?= $_SESSION['csrf_token']; ?>">

                                                <input type="hidden"
                                                       name="category_id"
                                                       value="<?= $cat['id']; ?>">

                                                <div class="mb-3">

                                                    <label class="form-label">
                                                        Category Name
                                                    </label>

                                                    <input type="text"
                                                           name="category_name"
                                                           class="form-control"
                                                           value="<?= htmlspecialchars($cat['name']); ?>"
                                                           required>

                                                </div>

                                            </div>

                                            <div class="modal-footer">

                                                <button type="button"
                                                        class="btn btn-secondary"
                                                        data-bs-dismiss="modal">

                                                    Close

                                                </button>

                                                <button type="submit"
                                                        name="update_category"
                                                        class="btn btn-success">

                                                    Save Changes

                                                </button>

                                            </div>

                                        </form>

                                    </div>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    <?php else : ?>

                        <tr>

                            <td colspan="4" class="text-center text-muted">
                                No categories found.
                            </td>

                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>

<!-- FOOTER -->
<div class="container">
    <div class="footer">
        © <?= date("Y"); ?> 
        <span>Quantum Hydra Technologies</span>
        — All Rights Reserved
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>