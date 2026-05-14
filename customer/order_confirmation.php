<?php
// customer/order_confirmation.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// =============================
// SECURITY CHECK
// =============================

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['user_type'] !== 'customer'
) {
    header("Location: login.php");
    exit;
}

// =============================
// VALIDATE ORDER ID
// =============================

if (
    !isset($_GET['id']) ||
    !is_numeric($_GET['id'])
) {
    $_SESSION['error'] = "Invalid order ID.";
    header("Location: orders.php");
    exit;
}

$order_id = intval($_GET['id']);
$user_id  = intval($_SESSION['user_id']);

// =============================
// FETCH ORDER
// =============================

$stmt = $conn->prepare("
    SELECT *
    FROM orders
    WHERE id = ?
    AND user_id = ?
    LIMIT 1
");

$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = "Order not found.";
    header("Location: orders.php");
    exit;
}

$order = $result->fetch_assoc();

// =============================
// FETCH ORDER ITEMS
// =============================

$stmtItems = $conn->prepare("
    SELECT oi.*, p.name, p.image
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");

$stmtItems->bind_param("i", $order_id);
$stmtItems->execute();

$order_items = $stmtItems->get_result();

// =============================
// PICKUP STATIONS
// =============================

$stations = [
    "Nairobi" => ["Westlands Pickup","CBD GPO","South B Station"],
    "Kisumu"  => ["Kisumu CBD Pickup","Mega Plaza Station"],
    "Mombasa" => ["Nyali Pickup","Mombasa CBD Station"],
    "Nakuru"  => ["Nakuru CBD Pickup","Afraha Stadium Station"]
];

// =============================
// HANDLE DELIVERY + PAYMENT
// =============================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $county  = trim($_POST['county'] ?? '');
    $station = trim($_POST['station'] ?? '');
    $phone   = trim($_POST['phone'] ?? '');

    // CLEAN PHONE
    $phone = preg_replace('/[^0-9]/', '', $phone);

    if (preg_match('/^07\d{8}$/', $phone)) {
        $phone = '254' . substr($phone, 1);
    }

    // VALIDATION
    if (empty($county) || empty($station) || empty($phone)) {

        $error = "All delivery fields are required.";

    } elseif (
        !isset($stations[$county]) ||
        !in_array($station, $stations[$county])
    ) {

        $error = "Invalid pickup station selected.";

    } elseif (!preg_match('/^2547\d{8}$/', $phone)) {

        $error = "Invalid Safaricom phone number.";

    } else {

        // SAVE DELIVERY INFO
        $save = $conn->prepare("
            UPDATE orders
            SET county = ?, pickup_station = ?, customer_phone = ?
            WHERE id = ?
        ");

        $save->bind_param("sssi", $county, $station, $phone, $order_id);
        $save->execute();

        // STORE FOR STK
        $_SESSION['stk_order_id'] = $order_id;
        $_SESSION['stk_phone']    = $phone;

        // 🔥 REDIRECT TO STK + RECEIPT FLOW
        header(
            "Location: mpesa_stk.php?order_id=" .
            $order_id .
            "&redirect=receipt"
        );

        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Order Confirmation</title>

<link rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

<link rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
body{
    background:#f4f6f9;
    font-family:'Segoe UI', sans-serif;
    color:#111827;
}

/* ================= CONTAINER ================= */
.container{
    max-width:1100px;
}

/* ================= CARDS ================= */
.card{
    border:none;
    border-radius:16px;
    box-shadow:0 10px 30px rgba(0,0,0,0.06);
    overflow:hidden;
}

/* ================= HEADER ================= */
.card-header{
    border:none;
    padding:14px 18px;
    font-weight:600;
}

/* ================= SUCCESS ALERT ================= */
.alert-success{
    border:none;
    border-radius:14px;
    background:linear-gradient(135deg,#16a34a,#15803d);
    color:#fff;
    box-shadow:0 10px 25px rgba(22,163,74,0.25);
}

.alert-danger{
    border-radius:14px;
}

/* ================= ORDER SUMMARY ================= */
.order-title{
    font-size:14px;
    color:#6b7280;
}

.order-total{
    font-size:26px;
    font-weight:700;
    color:#16a34a;
}

/* ================= TABLE ================= */
.table{
    margin:0;
}

.table thead{
    background:#111827;
    color:#fff;
}

.table thead th{
    font-size:13px;
    font-weight:500;
    padding:14px;
}

.table td{
    vertical-align:middle;
    padding:14px;
}

.table img{
    width:60px;
    height:60px;
    object-fit:cover;
    border-radius:12px;
    border:1px solid #e5e7eb;
}

/* ================= BADGE ================= */
.status-badge{
    font-size:12px;
    padding:6px 12px;
    border-radius:999px;
}

/* ================= FORM ================= */
.form-control,
.form-select{
    height:48px;
    border-radius:12px;
    border:1px solid #e5e7eb;
    transition:0.2s;
}

.form-control:focus,
.form-select:focus{
    border-color:#2563eb;
    box-shadow:0 0 0 3px rgba(37,99,235,0.15);
}

/* ================= BUTTONS ================= */
.btn{
    border-radius:12px;
    padding:10px 16px;
    font-weight:500;
}

.btn-success{
    background:#16a34a;
    border:none;
}

.btn-success:hover{
    background:#15803d;
}

.btn-primary{
    background:#2563eb;
    border:none;
}

.btn-primary:hover{
    background:#1d4ed8;
}

.btn-secondary{
    border-radius:12px;
}

/* ================= SECTION ICONS ================= */
.section-title i{
    margin-right:6px;
}

/* ================= SPACING ================= */
.card-body{
    padding:20px;
}
</style>
</head>

<body>

<div class="container py-5">

<!-- SUCCESS -->
<div class="alert alert-success shadow-sm">
    <h4 class="mb-2">
        <i class="fa fa-check-circle"></i>
        Order Confirmed
    </h4>
    Your order has been placed successfully
</div>

<?php if (!empty($error)) : ?>
<div class="alert alert-danger">
    <?= htmlspecialchars($error); ?>
</div>
<?php endif; ?>

<!-- ORDER SUMMARY -->
<div class="card mb-4">
<div class="card-header bg-dark text-white">
<h5 class="mb-0"><i class="fa fa-receipt"></i> Order Summary</h5>
</div>

<div class="card-body">
<div class="row">

<div class="col-md-6">
<p><strong>Order ID:</strong> #<?= $order['id']; ?></p>

<p>
<strong>Status:</strong>
<span class="badge bg-warning text-dark status-badge">
<?= htmlspecialchars($order['status']); ?>
</span>
</p>
</div>

<div class="col-md-6 text-md-end">
<h4 class="text-success">
<?= $currency; ?>
<?= number_format($order['total'], 2); ?>
</h4>
</div>

</div>
</div>
</div>

<!-- ITEMS -->
<div class="card mb-4">
<div class="card-header bg-primary text-white">
<h5 class="mb-0"><i class="fa fa-box"></i> Order Items</h5>
</div>

<div class="card-body p-0">
<div class="table-responsive">
<table class="table table-hover mb-0">

<thead class="table-dark">
<tr>
<th>Image</th>
<th>Product</th>
<th>Quantity</th>
<th>Price</th>
<th>Subtotal</th>
</tr>
</thead>

<tbody>

<?php while($item = $order_items->fetch_assoc()) : ?>
<tr>

<td width="90">
<?php if (!empty($item['image'])) : ?>
<img src="../assets/images/<?= htmlspecialchars($item['image']); ?>"
     width="70" height="70" style="object-fit:cover;">
<?php endif; ?>
</td>

<td><?= htmlspecialchars($item['name']); ?></td>

<td><?= $item['quantity']; ?></td>

<td><?= $currency; ?> <?= number_format($item['price'], 2); ?></td>

<td>
<?= $currency; ?>
<?= number_format($item['price'] * $item['quantity'], 2); ?>
</td>

</tr>
<?php endwhile; ?>

</tbody>
</table>
</div>
</div>
</div>

<!-- DELIVERY -->
<div class="card mb-4">
<div class="card-header bg-success text-white">
<h5 class="mb-0"><i class="fa fa-truck"></i> Delivery & Payment</h5>
</div>

<div class="card-body">

<form method="POST">

<!-- COUNTY -->
<div class="mb-3">
<label class="form-label">Select County</label>

<select name="county" id="county"
        class="form-select"
        required onchange="updateStations()">

<option value="">-- Select County --</option>

<?php foreach($stations as $county => $list): ?>
<option value="<?= $county; ?>"><?= $county; ?></option>
<?php endforeach; ?>

</select>
</div>

<!-- STATION -->
<div class="mb-3" id="station-group" style="display:none;">
<label class="form-label">Pickup Station</label>
<select name="station" id="station" class="form-select" required></select>
</div>

<!-- PHONE -->
<div class="mb-4">
<label class="form-label">M-Pesa Phone Number</label>

<input type="text"
       name="phone"
       class="form-control"
       placeholder="2547XXXXXXXX"
       required>

<small class="text-muted">Enter Safaricom number.</small>
</div>

<!-- BUTTONS -->
<div class="d-flex flex-wrap gap-2">

<button type="submit" class="btn btn-success">
<i class="fa fa-mobile-screen"></i>
Pay with M-Pesa
</button>

<a href="orders.php" class="btn btn-secondary">
<i class="fa fa-box"></i> My Orders
</a>

<a href="product_view.php" class="btn btn-primary">
<i class="fa fa-cart-shopping"></i> Continue Shopping
</a>

</div>

</form>

</div>
</div>

</div>

<script>

const stations = <?= json_encode($stations); ?>;

function updateStations(){

    const county = document.getElementById('county').value;
    const stationSelect = document.getElementById('station');

    stationSelect.innerHTML = "";

    if(stations[county]){

        stations[county].forEach(function(station){

            let option = document.createElement('option');
            option.value = station;
            option.textContent = station;

            stationSelect.appendChild(option);
        });

        document.getElementById('station-group').style.display = 'block';

    } else {
        document.getElementById('station-group').style.display = 'none';
    }
}

</script>

</body>
</html>