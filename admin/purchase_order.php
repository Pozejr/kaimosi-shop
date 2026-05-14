<?php
require_once "../config.php";

$id = intval($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT
        pu.*,
        p.name AS product_name,
        u.name AS admin_name
    FROM purchases pu
    LEFT JOIN products p ON pu.product_id = p.id
    LEFT JOIN users u ON pu.purchased_by = u.id
    WHERE pu.id = ?
    LIMIT 1
");

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Purchase not found.");
}

$data = $result->fetch_assoc();

// BUSINESS DETAILS
$business_name = "Kaimosi Online Shop";
$business_email = "kaimosionline@gmail.com";
$business_phone = "0758882563";
$business_address = "Kaimosi, Kenya";
?>

<!DOCTYPE html>
<html>
<head>
<title>Purchase Order #<?= $data['id']; ?></title>

<style>

body{
    font-family:'Segoe UI', Arial, sans-serif;
    background:#f4f6f9;
    padding:30px;
}

/* THEME COLORS */
:root{
    --primary:#2563eb;
    --dark:#0f172a;
    --accent:#10b981;
}

/* CONTAINER */
.po-container{
    max-width:850px;
    margin:auto;
    background:#fff;
    padding:30px;
    border-radius:16px;
    box-shadow:0 6px 20px rgba(0,0,0,0.08);
}

/* HEADER */
.header{
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    border-bottom:3px solid #eef2f7;
    padding-bottom:18px;
    margin-bottom:25px;
}

.brand h2{
    margin:0;
    color:var(--primary);
    font-weight:700;
}

.brand small{
    color:#64748b;
}

.po-info{
    text-align:right;
}

.po-info strong{
    color:var(--dark);
    font-size:16px;
}

/* INFO BOXES */
.info{
    display:flex;
    justify-content:space-between;
    margin-bottom:25px;
    font-size:14px;
    background:#f8fafc;
    padding:15px;
    border-radius:12px;
}

.info div{
    line-height:1.7;
}

/* TABLE */
table{
    width:100%;
    border-collapse:collapse;
    margin-top:10px;
    border-radius:10px;
    overflow:hidden;
}

th{
    background:var(--dark);
    color:#fff;
    text-align:left;
    padding:12px;
    font-size:14px;
}

td{
    padding:12px;
    border-bottom:1px solid #eee;
    font-size:14px;
}

/* TOTAL BOX */
.total{
    text-align:right;
    margin-top:25px;
    padding:15px;
    background:#f1f5f9;
    border-radius:12px;
}

.total h2{
    color:var(--primary);
    margin:0;
}

/* FOOTER */
.footer{
    margin-top:30px;
    font-size:13px;
    color:#64748b;
    text-align:center;
}

/* BUTTON */
.print-btn{
    margin-top:20px;
    text-align:center;
}

.btn{
    padding:12px 22px;
    border:none;
    background:var(--primary);
    color:#fff;
    border-radius:10px;
    cursor:pointer;
    font-weight:600;
}

.btn:hover{
    background:#1d4ed8;
}

/* PRINT MODE */
@media print{

    body{
        background:#fff;
        padding:0;
    }

    .po-container{
        box-shadow:none;
        border-radius:0;
    }

    .print-btn{
        display:none;
    }
}

</style>
</head>

<body>

<div class="po-container">

    <!-- HEADER -->
 <div class="header">

    <div class="brand">
        <h2><?= $business_name; ?></h2>
        <small><?= $business_address; ?></small><br>
        <small><?= $business_email; ?> | <?= $business_phone; ?></small>
    </div>

    <div class="po-info">
        <strong>Purchase Order</strong><br>
        <span style="color:#2563eb;font-weight:600;">
            PO #<?= $data['id']; ?>
        </span><br>
        <?= date("d M Y", strtotime($data['created_at'])); ?>
    </div>

</div>

    </div>

    <!-- SUPPLIER INFO -->
    <div class="info">

        <div>
            <strong>Supplier:</strong><br>
            <?= htmlspecialchars($data['supplier_name']); ?><br>
            Source: <?= htmlspecialchars($data['purchase_source']); ?>
        </div>

        <div>
            <strong>Processed By:</strong><br>
            <?= htmlspecialchars($data['admin_name']); ?>
        </div>

    </div>

    <!-- TABLE -->
    <table>

        <tr>
            <th>Product</th>
            <th>Unit Price</th>
            <th>Quantity</th>
            <th>Total</th>
        </tr>

        <tr>
            <td><?= htmlspecialchars($data['product_name']); ?></td>
            <td>KES <?= number_format($data['buying_price'],2); ?></td>
            <td><?= $data['quantity']; ?></td>
            <td>KES <?= number_format($data['total_cost'],2); ?></td>
        </tr>

    </table>

    <!-- TOTAL -->
    <div class="total">
        <h2>Total: KES <?= number_format($data['total_cost'],2); ?></h2>
    </div>

    <!-- FOOTER -->
    <div class="footer">
        This is a system generated purchase order.<br>
        <?= $business_name; ?>
    </div>

</div>

<!-- BUTTON -->
<div class="print-btn">
    <button class="btn" onclick="window.print()">Print / Save PDF</button>
</div>

<script>
window.onafterprint = function () {
    window.location.href = "purchases.php";
};
</script>

</body>
</html>