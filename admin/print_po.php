<?php
// admin/print_po.php

session_start();
require_once "../config.php";
require_once "../vendor/autoload.php"; // if using composer

use TCPDF;

// ================= SECURITY =================

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['user_type'] !== 'admin'
) {
    die("Unauthorized access.");
}

// ================= GET PO =================

$po_id = intval($_GET['po_id'] ?? 0);

if ($po_id <= 0) {
    die("Invalid PO ID.");
}

// ================= FETCH PO =================

$poQuery = $conn->prepare("
    SELECT *
    FROM purchase_orders
    WHERE id = ?
    LIMIT 1
");

$poQuery->bind_param("i", $po_id);
$poQuery->execute();
$po = $poQuery->get_result()->fetch_assoc();

if (!$po) {
    die("PO not found.");
}

// ================= FETCH ITEMS =================

$itemsQuery = $conn->prepare("
    SELECT pu.*, p.name AS product_name
    FROM purchases pu
    LEFT JOIN products p ON pu.product_id = p.id
    WHERE pu.po_id = ?
");

$itemsQuery->bind_param("i", $po_id);
$itemsQuery->execute();
$items = $itemsQuery->get_result();

// ================= CREATE PDF =================

$pdf = new TCPDF();
$pdf->SetCreator("Kaimosi Shop");
$pdf->SetAuthor("Admin");
$pdf->SetTitle("Purchase Order");

// Remove header/footer
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

$pdf->AddPage();

// ================= HEADER =================

$html = "
<h2>KAIMOSI SHOP</h2>
<h4>Purchase Order</h4>

<table cellpadding='5'>
<tr>
    <td><strong>PO Number:</strong> {$po['po_number']}</td>
    <td><strong>Date:</strong> ".date("d M Y", strtotime($po['created_at']))."</td>
</tr>
<tr>
    <td><strong>Supplier:</strong> {$po['supplier_name']}</td>
    <td><strong>Status:</strong> {$po['status']}</td>
</tr>
</table>

<br><br>
";

// ================= ITEMS TABLE =================

$html .= "
<table border='1' cellpadding='6'>
<thead>
<tr style='background-color:#f2f2f2;'>
    <th><strong>#</strong></th>
    <th><strong>Product</strong></th>
    <th><strong>Qty</strong></th>
    <th><strong>Price</strong></th>
    <th><strong>Total</strong></th>
</tr>
</thead>
<tbody>
";

$count = 1;
$grandTotal = 0;

while ($row = $items->fetch_assoc()) {

    $total = $row['buying_price'] * $row['quantity'];
    $grandTotal += $total;

    $html .= "
    <tr>
        <td>{$count}</td>
        <td>{$row['product_name']}</td>
        <td>{$row['quantity']}</td>
        <td>KES ".number_format($row['buying_price'],2)."</td>
        <td>KES ".number_format($total,2)."</td>
    </tr>
    ";

    $count++;
}

$html .= "
</tbody>
</table>

<br><br>

<h3>Total: KES ".number_format($grandTotal,2)."</h3>

<br><br>

<p>Authorized By: __________________________</p>
<p>Signature: __________________________</p>
";

// ================= OUTPUT =================

$pdf->writeHTML($html, true, false, true, false, '');
$pdf->Output("PO_{$po['po_number']}.pdf", "I");