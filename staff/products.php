<?php
// staff/products.php

session_start();
include("../config.php");
include("../functions.php");

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'staff') {
    header("Location: login.php");
    exit;
}

$search = trim($_GET['search'] ?? '');
$category_filter = intval($_GET['category'] ?? 0);

$categories = $conn->query("
    SELECT id, name 
    FROM categories 
    ORDER BY name ASC
");

$sql = "
    SELECT 
        p.id,
        p.name,
        p.price,
        p.image,
        p.quantity,
        p.created_at,
        c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE 1
";

$params = [];
$types = "";

if (!empty($search)) {
    $sql .= " AND (p.name LIKE ? OR c.name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

if ($category_filter > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category_filter;
    $types .= "i";
}

$sql .= " ORDER BY p.id DESC";

$result = !empty($params)
    ? runQuery($conn, $sql, $params, $types)
    : $conn->query($sql);

$total_products = $conn->query("SELECT COUNT(*) AS total FROM products")
    ->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Products</title>

<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">

<style>

:root{
    --primary:#2563eb;
    --secondary:#16a34a;
    --dark:#111827;
    --bg:#f4f6f9;
    --card:#ffffff;
    --text:#111827;
    --muted:#d1d5db;
    --border:#e5e7eb;
}

body{
    background:var(--bg);
    font-family:Segoe UI, sans-serif;
    color:var(--text);
}

/* HEADER */
h2{
    font-weight:700;
    color:var(--dark);
}

.small-text{
    color:#6b7280;
    font-size:13px;
}

/* LAYOUT */
.top-actions{
    display:flex;
    justify-content:space-between;
    align-items:center;
    flex-wrap:wrap;
    gap:10px;
}

/* CARD */
.card-box{
    background:var(--card);
    border:none;
    border-radius:16px;
    box-shadow:0 10px 25px rgba(0,0,0,0.06);
    transition:0.2s;
}

.card-box:hover{
    transform:translateY(-2px);
}

/* INPUTS */
.form-control, select{
    border-radius:12px;
    border:1px solid var(--border);
    height:45px;
}

.form-control:focus, select:focus{
    border-color:var(--primary);
    box-shadow:0 0 0 3px rgba(37,99,235,0.12);
}

/* BUTTONS */
/* ================= BUTTON SYSTEM (CUSTOM ONLY) ================= */

.btn{
    border-radius:12px;
    font-weight:500;
    padding:8px 14px;
    font-size:13px;
    transition:0.2s ease;
    border:none;
    display:inline-flex;
    align-items:center;
    gap:6px;
}

/* PRIMARY (BLUE - MAIN ACTIONS) */
.btn-primary{
    background:var(--primary);
    color:#fff;
}

.btn-primary:hover{
    background:#1d4ed8;
}

/* SUCCESS (GREEN - ADD / SAVE / POSITIVE) */
.btn-success{
    background:var(--secondary);
    color:#fff;
}

.btn-success:hover{
    background:#15803d;
}

/* DARK (NAVIGATION / DASHBOARD) */
.btn-dark{
    background:var(--dark);
    color:#fff;
}

.btn-dark:hover{
    background:#0b1220;
}

/* OUTLINE (SECONDARY ACTIONS) */
.btn-outline{
    background:transparent;
    border:1px solid var(--border);
    color:var(--dark);
}

.btn-outline:hover{
    background:rgba(37,99,235,0.06);
    border-color:var(--primary);
    color:var(--primary);
}

/* DANGER (DELETE ONLY) */
.btn-danger{
    background:#dc2626;
    color:#fff;
}

.btn-danger:hover{
    background:#b91c1c;
}

/* SMALL BUTTONS */
.btn-sm{
    padding:6px 10px;
    font-size:12px;
    border-radius:10px;
}

/* TABLE */
.table{
    margin:0;
}

.table thead th{
    background:var(--dark);
    color:#fff;
    position:sticky;
    top:0;
    z-index:2;
    font-size:13px;
}

.table td{
    vertical-align:middle !important;
    border-color:#eef0f2;
}

/* scroll table */
.table-responsive{
    max-height:520px;
    overflow-y:auto;
    border-radius:12px;
}

/* PRODUCT IMAGE */
.product-img{
    width:60px;
    height:60px;
    object-fit:cover;
    border-radius:12px;
    border:1px solid var(--border);
}

/* STOCK BADGES */
.stock-badge{
    padding:6px 10px;
    border-radius:999px;
    font-size:12px;
}

.badge-success{
    background:rgba(22,163,74,0.12);
    color:var(--secondary);
}

.badge-warning{
    background:rgba(245,158,11,0.12);
    color:#b45309;
}

.badge-danger{
    background:rgba(220,38,38,0.12);
    color:#dc2626;
}

/* ACTION BUTTONS */
.btn-warning{
    background:#fbbf24;
    border:none;
    color:#111;
}

.btn-danger{
    background:#dc2626;
    border:none;
}

.btn-sm{
    border-radius:10px;
    font-size:12px;
}

</style>
</head>

<body>

<div class="container mt-4">

<!-- HEADER -->
<div class="top-actions mb-3">
    <div>
        <h2> Manage Products</h2>
        <p class="small-text">Total Products: <?= $total_products ?></p>
    </div>

    <div>
        <a href="dashboard.php" class="btn btn-dark">← Dashboard</a>
        <a href="add_product.php" class="btn btn-success">➕ Add Product</a>
    </div>
</div>

<!-- FILTER -->
<div class="card card-box mb-4">
<div class="card-body">

<form method="GET">
<div class="row">

<div class="col-md-5 mb-2">
<input type="text" name="search" class="form-control"
placeholder="Search products..." value="<?= htmlspecialchars($search) ?>">
</div>

<div class="col-md-3 mb-2">
<select name="category" class="form-control">
<option value="0">All Categories</option>
<?php while($cat = $categories->fetch_assoc()): ?>
<option value="<?= $cat['id'] ?>"
<?= $category_filter == $cat['id'] ? 'selected' : '' ?>>
<?= htmlspecialchars($cat['name']) ?>
</option>
<?php endwhile; ?>
</select>
</div>

<div class="col-md-4 mb-2">
<button class="btn btn-primary">🔍 Search</button>
<a href="products.php" class="btn btn-outline-secondary">Reset</a>
</div>

</div>
</form>

</div>
</div>

<!-- TABLE -->
<div class="card card-box">
<div class="card-body table-responsive">

<table class="table table-hover">

<thead>
<tr>
<th>ID</th>
<th>Image</th>
<th>Product</th>
<th>Category</th>
<th>Price</th>
<th>Stock</th>
<th>Date</th>
<th>Action</th>
</tr>
</thead>

<tbody>

<?php if ($result && $result->num_rows > 0): ?>
<?php while($p = $result->fetch_assoc()): ?>

<?php
$stock = "success";
if ($p['quantity'] <= 0) $stock = "danger";
elseif ($p['quantity'] <= 5) $stock = "warning";
?>

<tr>
<td>#<?= $p['id'] ?></td>

<td>
<?php if(!empty($p['image'])): ?>
<img src="../assets/images/<?= $p['image'] ?>" class="product-img">
<?php else: ?>
<span class="text-muted">No image</span>
<?php endif; ?>
</td>

<td><strong><?= htmlspecialchars($p['name']) ?></strong></td>

<td><?= htmlspecialchars($p['category_name'] ?? 'Uncategorized') ?></td>

<td><strong>KES <?= number_format($p['price'],2) ?></strong></td>

<td>
<span class="stock-badge badge-<?= $stock ?>">
<?= $p['quantity'] ?> in stock
</span>
</td>

<td>
<?= date("d M Y", strtotime($p['created_at'])) ?>
</td>

<td>
<a href="edit_product.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
<a href="delete_product.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-danger"
onclick="return confirm('Delete product?')">Delete</a>
</td>

</tr>

<?php endwhile; ?>
<?php else: ?>
<tr><td colspan="8" class="text-center">No products found</td></tr>
<?php endif; ?>

</tbody>

</table>

</div>
</div>

</div>

</body>
</html>