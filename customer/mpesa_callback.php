<?php
// customer/mpesa_callback.php

require_once "../config.php";

date_default_timezone_set("Africa/Nairobi");

// =========================
// READ CALLBACK JSON
// =========================

$callbackJSON = file_get_contents("php://input");

file_put_contents(
    "mpesa_callback_log.txt",
    date("Y-m-d H:i:s") . " => " . $callbackJSON . PHP_EOL,
    FILE_APPEND
);

$data = json_decode($callbackJSON, true);

// =========================
// VALIDATE CALLBACK
// =========================

if (
    !isset($data['Body']['stkCallback'])
) {

    http_response_code(400);

    echo json_encode([
        "ResultCode" => 1,
        "ResultDesc" => "Invalid callback structure"
    ]);

    exit;
}

$stkCallback = $data['Body']['stkCallback'];

$resultCode = $stkCallback['ResultCode'];
$resultDesc = $stkCallback['ResultDesc'];
$checkoutRequestID = $stkCallback['CheckoutRequestID'] ?? '';
$merchantRequestID = $stkCallback['MerchantRequestID'] ?? '';

// =========================
// HANDLE FAILED PAYMENT
// =========================

if ($resultCode != 0) {

    file_put_contents(
        "mpesa_failed_log.txt",
        date("Y-m-d H:i:s") .
        " => Failed Payment: " .
        $resultDesc .
        PHP_EOL,
        FILE_APPEND
    );

    echo json_encode([
        "ResultCode" => 0,
        "ResultDesc" => "Callback received"
    ]);

    exit;
}

// =========================
// EXTRACT METADATA
// =========================

$metadata = $stkCallback['CallbackMetadata']['Item'] ?? [];

$amount = 0;
$mpesaReceipt = '';
$phone = '';
$transactionDate = '';
$accountReference = '';

foreach ($metadata as $item) {

    $name = $item['Name'];

    switch ($name) {

        case "Amount":
            $amount = $item['Value'];
            break;

        case "MpesaReceiptNumber":
            $mpesaReceipt = $item['Value'];
            break;

        case "PhoneNumber":
            $phone = $item['Value'];
            break;

        case "TransactionDate":
            $transactionDate = $item['Value'];
            break;

        case "AccountReference":
            $accountReference = $item['Value'];
            break;
    }
}

// =========================
// EXTRACT ORDER ID
// Example: Order_15
// =========================

$order_id = 0;

if (
    preg_match('/Order_(\d+)/', $accountReference, $matches)
) {
    $order_id = intval($matches[1]);
}

// =========================
// VALIDATE ORDER
// =========================

if ($order_id <= 0) {

    file_put_contents(
        "mpesa_error_log.txt",
        date("Y-m-d H:i:s") .
        " => Invalid Order Reference" .
        PHP_EOL,
        FILE_APPEND
    );

    echo json_encode([
        "ResultCode" => 0,
        "ResultDesc" => "Invalid order reference"
    ]);

    exit;
}

// =========================
// FETCH ORDER
// =========================

$orderStmt = $conn->prepare("
    SELECT id, total, status
    FROM orders
    WHERE id = ?
    LIMIT 1
");

$orderStmt->bind_param("i", $order_id);
$orderStmt->execute();

$orderResult = $orderStmt->get_result();

if ($orderResult->num_rows === 0) {

    file_put_contents(
        "mpesa_error_log.txt",
        date("Y-m-d H:i:s") .
        " => Order Not Found: {$order_id}" .
        PHP_EOL,
        FILE_APPEND
    );

    echo json_encode([
        "ResultCode" => 0,
        "ResultDesc" => "Order not found"
    ]);

    exit;
}

$order = $orderResult->fetch_assoc();

// =========================
// PREVENT DUPLICATE PAYMENT
// =========================

if ($order['status'] === 'Paid') {

    echo json_encode([
        "ResultCode" => 0,
        "ResultDesc" => "Order already paid"
    ]);

    exit;
}

// =========================
// OPTIONAL AMOUNT CHECK
// =========================

$orderTotal = floatval($order['total']);

if ($amount < $orderTotal) {

    file_put_contents(
        "mpesa_error_log.txt",
        date("Y-m-d H:i:s") .
        " => Underpayment for Order {$order_id}" .
        PHP_EOL,
        FILE_APPEND
    );

    echo json_encode([
        "ResultCode" => 0,
        "ResultDesc" => "Underpayment detected"
    ]);

    exit;
}

// =========================
// UPDATE ORDER
// =========================

$update = $conn->prepare("
    UPDATE orders
    SET
        status = 'Paid',
        payment_method = 'M-Pesa',
        mpesa_receipt = ?,
        amount_paid = ?,
        paid_phone = ?,
        paid_at = NOW()
    WHERE id = ?
");

$update->bind_param(
    "sdsi",
    $mpesaReceipt,
    $amount,
    $phone,
    $order_id
);

$update->execute();

// =========================
// SAVE TRANSACTION LOG
// =========================

$log = $conn->prepare("
    INSERT INTO mpesa_transactions
    (
        order_id,
        checkout_request_id,
        merchant_request_id,
        mpesa_receipt,
        phone,
        amount,
        transaction_date,
        created_at
    )
    VALUES
    (?, ?, ?, ?, ?, ?, ?, NOW())
");

$log->bind_param(
    "issssds",
    $order_id,
    $checkoutRequestID,
    $merchantRequestID,
    $mpesaReceipt,
    $phone,
    $amount,
    $transactionDate
);

$log->execute();

// =========================
// SUCCESS RESPONSE
// =========================

header('Content-Type: application/json');

echo json_encode([
    "ResultCode" => 0,
    "ResultDesc" => "Callback processed successfully"
]);