<?php
// staff/edit_product.php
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

// ✅ Validate Product ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid product ID.";
    header("Location: products.php");
    exit;
}

$product_id = intval($_GET['id']);

// ✅ Fetch product securely
$stmt = $conn->prepare("
    SELECT *
    FROM products
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $product_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    $_SESSION['error'] = "Product not found.";
    header("Location: products.php");
    exit;
}

$product = $result->fetch_assoc();

// ✅ Fetch categories
$categories = [];

$catQuery = $conn->query("
    SELECT id, name
    FROM categories
    ORDER BY name ASC
");

while ($row = $catQuery->fetch_assoc()) {
    $categories[] = $row;
}

// ✅ Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name        = trim($_POST['name']);
    $price       = floatval($_POST['price']);
    $quantity    = intval($_POST['quantity']);
    $category_id = intval($_POST['category_id']);
    $description = trim($_POST['description']);

    // ✅ Validation
    if (
        empty($name) ||
        empty($description) ||
        $price <= 0 ||
        $quantity < 0 ||
        $category_id <= 0
    ) {

        $message = "Please fill all fields correctly.";
        $message_type = "danger";

    } else {

        // Keep current image by default
        $imageName = $product['image'];

        // ✅ Handle new image upload
        if (
            isset($_FILES['image']) &&
            $_FILES['image']['error'] === 0
        ) {

            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

            $fileName = $_FILES['image']['name'];
            $fileTmp  = $_FILES['image']['tmp_name'];
            $fileSize = $_FILES['image']['size'];

            $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            // Validate image
            if (!in_array($extension, $allowed)) {

                $message = "Only JPG, PNG, GIF and WEBP images are allowed.";
                $message_type = "danger";

            } elseif ($fileSize > 5 * 1024 * 1024) {

                $message = "Image size must be less than 5MB.";
                $message_type = "danger";

            } else {

                $newImageName = time() . "_" . uniqid() . "." . $extension;

                $targetDir  = "../assets/images/";
                $targetFile = $targetDir . $newImageName;

                if (move_uploaded_file($fileTmp, $targetFile)) {

                    // Delete old image
                    if (
                        !empty($product['image']) &&
                        file_exists($targetDir . $product['image'])
                    ) {
                        unlink($targetDir . $product['image']);
                    }

                    $imageName = $newImageName;

                } else {

                    $message = "Failed to upload image.";
                    $message_type = "danger";
                }
            }
        }

        // ✅ Update database if no errors
        if (empty($message) || $message_type !== "danger") {

            $updateStmt = $conn->prepare("
                UPDATE products
                SET
                    name = ?,
                    price = ?,
                    quantity = ?,
                    category_id = ?,
                    description = ?,
                    image = ?
                WHERE id = ?
            ");

            $updateStmt->bind_param(
                "sdiissi",
                $name,
                $price,
                $quantity,
                $category_id,
                $description,
                $imageName,
                $product_id
            );

            if ($updateStmt->execute()) {

                $message = "✅ Product updated successfully!";
                $message_type = "success";

                // Refresh product data
                $stmt->execute();
                $product = $stmt->get_result()->fetch_assoc();

            } else {

                $message = "❌ Failed to update product.";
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

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Product - Staff Panel</title>

    <link rel="stylesheet"
          href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

    <style>
        
    body {
        background: #f4f6f9;
        font-family: 'Segoe UI', sans-serif;
        color: #111827;
    }

    /* HEADER ROW */
    .d-flex.justify-content-between {
        background: #ffffff;
        padding: 18px 22px;
        border-radius: 14px;
        box-shadow: 0 6px 18px rgba(0,0,0,0.06);
        margin-bottom: 20px;
        align-items: center;
    }

    h2 {
        margin: 0;
        font-weight: 700;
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
        color: #ffffff;
        font-weight: 600;
        padding: 16px 20px;
        border: none;
    }

    .card-body {
        background: #ffffff;
        padding: 24px;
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

    /* LABELS */
    label {
        font-weight: 600;
        margin-bottom: 6px;
        color: #111827;
    }

    /* BUTTONS */
    .btn {
        border-radius: 12px;
        font-weight: 500;
        padding: 10px 16px;
    }

    .btn-primary {
        background: #2563eb;
        border: none;
    }

    .btn-primary:hover {
        background: #1d4ed8;
    }

    .btn-secondary {
        background: #111827;
        border: none;
    }

    .btn-secondary:hover {
        opacity: 0.85;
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

    /* IMAGE PREVIEW */
    .product-preview {
        max-width: 200px;
        border-radius: 14px;
        border: 1px solid #e5e7eb;
        padding: 6px;
        background: #ffffff;
        box-shadow: 0 6px 16px rgba(0,0,0,0.06);
    }

    /* SMALL TEXT */
    small.text-muted {
        color: #6b7280 !important;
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
        <h2>Edit Product</h2>

        <a href="products.php"
           class="btn btn-secondary">
            ← Back to Products
        </a>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert alert-<?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="card">

        <div class="card-header bg-dark text-white">
            Product Information
        </div>

        <div class="card-body">

            <form method="POST"
                  enctype="multipart/form-data">

                <div class="form-group">
                    <label>
                        Product Name
                    </label>

                    <input type="text"
                           name="name"
                           class="form-control"
                           required
                           value="<?php echo htmlspecialchars($product['name']); ?>">
                </div>

                <div class="form-group">
                    <label>
                        Price (KES)
                    </label>

                    <input type="number"
                           step="0.01"
                           name="price"
                           class="form-control"
                           required
                           value="<?php echo htmlspecialchars($product['price']); ?>">
                </div>

                <div class="form-group">
                    <label>
                        Quantity
                    </label>

                    <input type="number"
                           name="quantity"
                           class="form-control"
                           min="0"
                           required
                           value="<?php echo htmlspecialchars($product['quantity']); ?>">
                </div>

                <div class="form-group">
                    <label>
                        Category
                    </label>

                    <select name="category_id"
                            class="form-control"
                            required>

                        <option value="">
                            -- Select Category --
                        </option>

                        <?php foreach ($categories as $cat): ?>

                            <option value="<?php echo $cat['id']; ?>"
                                <?php echo ($product['category_id'] == $cat['id']) ? 'selected' : ''; ?>>

                                <?php echo htmlspecialchars($cat['name']); ?>

                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>
                        Product Description
                    </label>

                    <textarea name="description"
                              rows="5"
                              class="form-control"
                              required><?php echo htmlspecialchars($product['description']); ?></textarea>
                </div>

                <div class="form-group">

                    <label>
                        Current Product Image
                    </label>

                    <div class="mb-3">

                        <?php if (
                            !empty($product['image']) &&
                            file_exists("../assets/images/" . $product['image'])
                        ): ?>

                            <img src="../assets/images/<?php echo htmlspecialchars($product['image']); ?>"
                                 alt="Product Image"
                                 class="product-preview">

                        <?php else: ?>

                            <p class="text-muted">
                                No image available.
                            </p>

                        <?php endif; ?>

                    </div>

                    <input type="file"
                           name="image"
                           class="form-control"
                           accept="image/*">

                    <small class="text-muted">
                        Leave empty to keep current image.
                    </small>

                </div>

                <button type="submit"
                        class="btn btn-primary">
                    💾 Update Product
                </button>

            </form>

        </div>

    </div>

</div>

</body>
</html>