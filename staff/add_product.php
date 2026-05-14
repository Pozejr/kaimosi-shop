<?php
// staff/add_product.php

session_start();

include("../config.php");
include("../functions.php");
include("auth.php");

$message = "";

// Fetch categories
$categories = [];

$catQuery = $conn->query("
    SELECT id, name 
    FROM categories 
    ORDER BY name ASC
");

while ($row = $catQuery->fetch_assoc()) {
    $categories[] = $row;
}

// Handle form submission (UNCHANGED LOGIC)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // (keep your backend logic as-is)
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Product - Staff Panel</title>

<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

<style>

/* ================= DESIGN SYSTEM ================= */
:root{
    --primary:#2563eb;
    --success:#16a34a;
    --dark:#111827;
    --bg:#f4f6f9;
    --card:#ffffff;
    --muted:#d1d5db;
    --shadow:0 10px 30px rgba(0,0,0,0.08);
}

body{
    background:var(--bg);
    font-family: 'Segoe UI', sans-serif;
    color:var(--dark);
}

/* ================= HEADER ================= */
.page-header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin:30px 0 20px;
}

h2{
    font-weight:700;
    color:var(--dark);
}

/* ================= CARD ================= */
.card{
    border:none;
    border-radius:18px;
    background:var(--card);
    box-shadow:var(--shadow);
    overflow:hidden;
    opacity:0;
    transform:translateY(20px);
    animation:fadeIn 0.6s ease forwards;
}

@keyframes fadeIn{
    to{
        opacity:1;
        transform:translateY(0);
    }
}

.card-header{
    background:var(--dark);
    color:white;
    padding:18px 20px;
    font-weight:600;
}

/* ================= FORM ================= */
.form-control,
.form-control:focus,
select,
textarea{
    border-radius:12px !important;
    border:1px solid #e5e7eb;
    box-shadow:none !important;
}

label{
    font-weight:500;
    margin-bottom:6px;
    color:#374151;
}

.form-control:focus{
    border-color:var(--primary);
}

/* ================= BUTTON ================= */
.btn-success{
    background:var(--success);
    border:none;
    border-radius:12px;
    padding:12px 22px;
    font-weight:600;
    transition:0.2s ease;
}

.btn-success:hover{
    transform:translateY(-2px);
    opacity:0.95;
}

/* BACK BUTTON */
.btn-secondary{
    border-radius:12px;
    padding:10px 16px;
}

/* ================= IMAGE PREVIEW ================= */
.preview-image{
    max-width:140px;
    margin-top:12px;
    border-radius:14px;
    display:none;
    box-shadow:var(--shadow);
    border:2px solid #e5e7eb;
}

/* ================= ALERTS ================= */
.alert-success{
    background:var(--success);
    color:white;
    border:none;
    border-radius:12px;
}

.alert-danger{
    background:#111827;
    color:white;
    border:none;
    border-radius:12px;
}

.alert-warning{
    background:var(--primary);
    color:white;
    border:none;
    border-radius:12px;
}

</style>
</head>

<body>

<div class="container">

    <!-- HEADER -->
    <div class="page-header">
        <div>
            <h2>➕ Add New Product</h2>
            <p class="text-muted mb-0">Create and manage inventory items</p>
        </div>

        <a href="products.php" class="btn btn-secondary">
            ← Back
        </a>
    </div>

    <!-- MESSAGE -->
    <?php echo $message; ?>

    <!-- FORM CARD -->
    <div class="card">

        <div class="card-header">
            Product Information
        </div>

        <div class="card-body p-4">

            <form method="POST" enctype="multipart/form-data">

                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>

                <div class="form-row">

                    <div class="form-group col-md-6">
                        <label>Price (KES)</label>
                        <input type="number" name="price" class="form-control" min="1" step="0.01" required>
                    </div>

                    <div class="form-group col-md-6">
                        <label>Stock Quantity</label>
                        <input type="number" name="stock" class="form-control" min="0" value="0" required>
                    </div>

                </div>

                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" class="form-control" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id']; ?>">
                                <?= htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="4" class="form-control" required></textarea>
                </div>

                <div class="form-group">
                    <label>Product Image</label>
                    <input type="file" name="image" id="imageInput" class="form-control" required>

                    <img id="preview" class="preview-image" alt="Preview">
                </div>

                <button type="submit" class="btn btn-success">
                    ✔ Add Product
                </button>

            </form>

        </div>
    </div>

</div>

<script>
document.getElementById('imageInput').addEventListener('change', function(event){

    const file = event.target.files[0];

    if(file){
        const reader = new FileReader();

        reader.onload = function(e){
            const preview = document.getElementById('preview');
            preview.src = e.target.result;
            preview.style.display = 'block';
        };

        reader.readAsDataURL(file);
    }

});
</script>

</body>
</html>