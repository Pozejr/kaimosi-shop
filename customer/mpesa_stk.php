<?php
session_start();
require_once "../config.php";

// =============================
// GET ORDER ID
// =============================

if (!isset($_GET['order_id'])) {
    die("Missing order ID");
}

$order_id = intval($_GET['order_id']);

// =============================
// FETCH ORDER
// =============================

$stmt = $conn->prepare("
    SELECT total, customer_phone
    FROM orders
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $order_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Order not found");
}

$order = $result->fetch_assoc();

$amount = (float)$order['total'];
$phone  = $order['customer_phone'];

// =============================
// VALIDATE PHONE
// =============================

if (!$phone) {
    die("Phone number missing");
}

// =============================
// MPESA CREDENTIALS
// =============================

$consumerKey    = "2OGRZnCvN1Ah89TueHsZ6gWdOR02LDIE0LdBX95cFnFqIYtG";
$consumerSecret = "FNSKT7KPPyBc95ieRRMK62en3hmxOPYgSBEZjUEml7xVlqWrVHKvWwf45H4AiGCL";
$BusinessShortCode = "174379"; // Test paybill
$Passkey        = "bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919";
$CallBackURL    = "https://yourdomain.com/customer/mpesa_callback.php";

// =============================
// ACCESS TOKEN
// =============================

$credentials = base64_encode($consumerKey . ":" . $consumerSecret);

$ch = curl_init("https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials");
curl_setopt($ch, CURLOPT_HTTPHEADER, ["Authorization: Basic " . $credentials]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response);
$access_token = $result->access_token;

// =============================
// PASSWORD
// =============================

$timestamp = date("YmdHis");
$password  = base64_encode($BusinessShortCode . $Passkey . $timestamp);

// =============================
// STK PUSH
// =============================

$stk_data = [
    "BusinessShortCode" => $BusinessShortCode,
    "Password"          => $password,
    "Timestamp"         => $timestamp,
    "TransactionType"   => "CustomerPayBillOnline",
    "Amount"            => $amount,
    "PartyA"            => $phone,
    "PartyB"            => $BusinessShortCode,
    "PhoneNumber"       => $phone,
    "CallBackURL"       => $CallBackURL,
    "AccountReference"  => "Order_" . $order_id,
    "TransactionDesc"   => "Payment for Order #" . $order_id
];

$ch = curl_init("https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest");

curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer " . $access_token
]);

curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($stk_data));

$response = curl_exec($ch);
curl_close($ch);

$res = json_decode($response, true);

// =============================
// RESPONSE
// =============================

if (isset($res['ResponseCode']) && $res['ResponseCode'] == "0") {

    // 🔥 SAVE PAYMENT INITIATED
    $conn->query("
        UPDATE orders
        SET status='Pending Payment'
        WHERE id = $order_id
    ");

    echo "<h3>📲 Check your phone to complete payment</h3>";

    echo "<script>
        setTimeout(function(){
            window.location.href = 'receipt.php?order_id=$order_id';
        }, 8000);
    </script>";

} else {

    echo "<h3>❌ Payment Failed</h3>";
    echo "<pre>" . print_r($res, true) . "</pre>";
}