<?php
session_start();
require_once "../config.php";

$order_id = intval($_GET['order_id'] ?? 0);

$stmt = $conn->prepare("
    SELECT o.*, u.name AS customer_name
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.id = ?
    LIMIT 1
");

$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Receipt not found.");
}

$order = $result->fetch_assoc();

// Fetch items
$items = $conn->prepare("
    SELECT oi.*, p.name
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
");

$items->bind_param("i", $order_id);
$items->execute();
$itemsResult = $items->get_result();

// ================= BUSINESS DETAILS =================
$business_name    = "Kaimosi Online Shop";
$business_email   = "kaimosionline@gmail.com";
$business_phone   = "0758882563";
$business_address = "Kaimosi, Kenya";
?>

<!DOCTYPE html>
<html>
<head>
<title>Receipt #<?= $order['id']; ?></title>

<style>

body{
    font-family: 'Segoe UI', Arial;
    background:#f4f6f9;
    padding:30px;
}

.receipt{
    max-width:800px;
    margin:auto;
    background:#fff;
    border-radius:12px;
    box-shadow:0 5px 20px rgba(0,0,0,0.08);
    padding:30px;
}

/* HEADER */

.header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    border-bottom:2px solid #eee;
    padding-bottom:15px;
    margin-bottom:20px;
}

.brand h2{
    margin:0;
    color:#1E90FF;
}

.brand small{
    color:#666;
}

/* INFO GRID */

.info{
    display:flex;
    justify-content:space-between;
    margin-bottom:20px;
}

.info div{
    font-size:14px;
    line-height:1.6;
}

/* TABLE */

table{
    width:100%;
    border-collapse:collapse;
    margin-top:10px;
}

th{
    background:#1E90FF;
    color:#fff;
    text-align:left;
    padding:10px;
}

td{
    padding:10px;
    border-bottom:1px solid #eee;
}

.total-box{
    text-align:right;
    margin-top:20px;
}

.total-box h2{
    color:#0A58CA;
}

/* FOOTER */

.footer{
    margin-top:30px;
    text-align:center;
    font-size:13px;
    color:#777;
}

/* BUTTON */

.no-print{
    text-align:center;
    margin-top:20px;
}

.btn{
    padding:12px 20px;
    border:none;
    background:#1E90FF;
    color:#fff;
    border-radius:8px;
    cursor:pointer;
}

/* PRINT */

@media print{

    body{
        background:#fff;
        padding:0;
    }

    .receipt{
        box-shadow:none;
        border-radius:0;
    }

    .no-print{
        display:none;
    }
}

</style>
</head>

<body>

<div class="receipt">

    <!-- HEADER -->
    <div class="header">

        <div class="brand">
            <h2><?= $business_name; ?></h2>
            <small><?= $business_address; ?></small>
        </div>

        <div>
            <strong>Receipt #<?= $order['id']; ?></strong><br>
            <?= date("d M Y H:i", strtotime($order['created_at'])); ?>
        </div>

    </div>

    <!-- CUSTOMER + BUSINESS INFO -->
    <div class="info">

        <div>
            <strong>Billed To:</strong><br>
            <?= htmlspecialchars($order['customer_name']); ?><br>
            <?= htmlspecialchars($order['customer_phone'] ?? ""); ?>
        </div>

        <div>
            <strong>Contact:</strong><br>
            <?= $business_email; ?><br>
            <?= $business_phone; ?>
        </div>

    </div>

    <!-- ITEMS -->
    <table>

        <tr>
            <th>Product</th>
            <th>Qty</th>
            <th>Price</th>
            <th>Total</th>
        </tr>

        <?php while($item = $itemsResult->fetch_assoc()): ?>

        <tr>
            <td><?= htmlspecialchars($item['name']); ?></td>
            <td><?= $item['quantity']; ?></td>
            <td>KES <?= number_format($item['price'],2); ?></td>
            <td>KES <?= number_format($item['price']*$item['quantity'],2); ?></td>
        </tr>

        <?php endwhile; ?>

    </table>

    <!-- TOTAL -->
    <div class="total-box">

        <h2>
            Total: KES <?= number_format($order['total'],2); ?>
        </h2>

        <p>Status: <strong><?= htmlspecialchars($order['status']); ?></strong></p>

        <?php if(!empty($order['mpesa_receipt'])): ?>
            <p>M-Pesa Code: <strong><?= $order['mpesa_receipt']; ?></strong></p>
        <?php endif; ?>

    </div>

    <!-- FOOTER -->
    <div class="footer">

        Thank you for shopping with us ❤️<br>
        <?= $business_name; ?>

    </div>

</div>

<!-- BUTTON -->
<div class="no-print">
    <button class="btn" onclick="printReceipt()">Print / Save PDF</button>
</div>

<script>

function printReceipt(){
    window.print();

    setTimeout(function(){
        window.location.href = "orders.php";
    }, 1500);
}

</script>

</body>
</html>