<?php
// customer/dashboard.php

session_start();

require_once "../config.php";
require_once "../functions.php";

// ================= SECURITY =================

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['user_type'] !== 'customer'
) {
    header("Location: login.php");
    exit;
}

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// ================= FETCH CUSTOMER =================

$customer_id = intval($_SESSION['user_id']);

$stmt = $conn->prepare("
    SELECT id, name, email, phone, created_at
    FROM users
    WHERE id = ?
    AND user_type = 'customer'
    LIMIT 1
");

$stmt->bind_param("i", $customer_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {

    session_destroy();

    header("Location: ../login.php");
    exit;
}

$customer = $result->fetch_assoc();

// ================= CUSTOMER STATS =================

// Total Orders
$orderQuery = $conn->prepare("
    SELECT COUNT(*) AS total_orders
    FROM orders
    WHERE user_id = ?
");

$orderQuery->bind_param("i", $customer_id);
$orderQuery->execute();

$total_orders = $orderQuery
    ->get_result()
    ->fetch_assoc()['total_orders'] ?? 0;

// Total Spending
$spendQuery = $conn->prepare("
    SELECT SUM(total) AS total_spent
    FROM orders
    WHERE user_id = ?
");

$spendQuery->bind_param("i", $customer_id);
$spendQuery->execute();

$total_spent = $spendQuery
    ->get_result()
    ->fetch_assoc()['total_spent'] ?? 0;

// Pending Orders
$pendingQuery = $conn->prepare("
    SELECT COUNT(*) AS pending_orders
    FROM orders
    WHERE user_id = ?
    AND status IN ('Pending', 'Processing')
");

$pendingQuery->bind_param("i", $customer_id);
$pendingQuery->execute();

$pending_orders = $pendingQuery
    ->get_result()
    ->fetch_assoc()['pending_orders'] ?? 0;

// Recent Orders
$recentOrders = $conn->prepare("
    SELECT id, total, status, created_at
    FROM orders
    WHERE user_id = ?
    ORDER BY id DESC
    LIMIT 5
");

$recentOrders->bind_param("i", $customer_id);
$recentOrders->execute();

$recent_result = $recentOrders->get_result();

$staffQuery = $conn->query("
    SELECT id 
    FROM users 
    WHERE user_type IN ('admin','staff') 
    LIMIT 1
");
$support = $staffQuery->fetch_assoc();
$support_id = $support['id'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Customer Dashboard</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

<style>
body{
    margin:0;
    font-family:'Segoe UI', sans-serif;
    background:#f4f6f9;
    color:#111827;
}

/* ================= SIDEBAR ================= */
.sidebar{
    position:fixed;
    top:0;
    left:0;
    width:250px;
    height:100vh;
    background:#111827;
    padding:20px;
    color:#fff;
}

.sidebar .brand{
    font-size:18px;
    font-weight:bold;
    margin-bottom:30px;
    display:flex;
    align-items:center;
    gap:10px;
}

.sidebar a{
    display:block;
    padding:12px 14px;
    color:#d1d5db;
    text-decoration:none;
    border-radius:12px;
    margin-bottom:8px;
    transition:0.2s;
}

.sidebar a:hover{
    background:rgba(37,99,235,0.15);
    color:#fff;
}

.sidebar a.active{
    background:#2563eb;
    color:#fff;
}

/* ================= MAIN ================= */
.main{
    margin-left:250px;
    padding:25px;
}

/* ================= CARDS ================= */
.dashboard-card{
    border:none;
    border-radius:16px;
    box-shadow:0 8px 20px rgba(0,0,0,0.06);
    color:#fff;
}

.bg-blue{background:linear-gradient(135deg,#2563eb,#1d4ed8);}
.bg-green{background:linear-gradient(135deg,#16a34a,#15803d);}
.bg-orange{background:linear-gradient(135deg,#f59e0b,#d97706);}
.bg-purple{background:linear-gradient(135deg,#8b5cf6,#7c3aed);}

/* ================= TABLE ================= */
.table-card{
    border:none;
    border-radius:16px;
    box-shadow:0 8px 20px rgba(0,0,0,0.06);
}

/* ================= BUTTONS ================= */
.btn-primary{
    background:#2563eb;
    border:none;
    border-radius:12px;
}

.btn-success{
    background:#16a34a;
    border:none;
    border-radius:12px;
}

/* ================= PROFILE ================= */
.profile-card{
    border:none;
    border-radius:16px;
    box-shadow:0 8px 20px rgba(0,0,0,0.06);
}

/* ================= TOP BAR ================= */
.topbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:20px;
}

.topbar h2{
    margin:0;
}
/* ================= CHAT FLOAT BUTTON ================= */
.chat-toggle{
    position:fixed;
    bottom:20px;
    right:20px;
    width:60px;
    height:60px;
    border-radius:50%;
    border:none;
    background:#2563eb;
    color:#fff;
    font-size:22px;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    z-index:9999;
    box-shadow:0 10px 25px rgba(0,0,0,0.25);
    transition:0.3s ease;
}

.chat-toggle:hover{
    background:#1d4ed8;
    transform:scale(1.05);
}

/* ================= CHAT BOX ================= */
.chat-box{
    position:fixed;
    bottom:90px;
    right:20px;
    width:340px;
    height:450px;
    background:#fff;
    border-radius:16px;
    overflow:hidden;
    display:none;
    flex-direction:column;
    z-index:9999;
    box-shadow:0 15px 40px rgba(0,0,0,0.25);
}

/* header */
.chat-header{
    background:#2563eb;
    color:#fff;
    padding:12px 14px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

/* messages */
.chat-messages{
    flex:1;
    overflow-y:auto;
    padding:12px;
    background:#f9fafb;
}

/* bubbles */
.message{
    margin-bottom:10px;
}

.message.you{
    text-align:right;
}

.message .bubble{
    display:inline-block;
    padding:10px 14px;
    border-radius:12px;
    max-width:75%;
}

.message.you .bubble{
    background:#2563eb;
    color:#fff;
}

.message.support .bubble{
    background:#e5e7eb;
}

/* footer */
.chat-footer{
    padding:10px;
    border-top:1px solid #eee;
    background:#fff;
}
</style>

</head>

<body>

<!-- NAVBAR -->

<div class="sidebar">

    <div class="brand">
        <i class="fa fa-store"></i>
        Kaimosi Shop
    </div>

    <a href="dashboard.php" class="active">
        <i class="fa fa-home me-2"></i> Dashboard
    </a>

    <a href="product_view.php">
        <i class="fa fa-box me-2"></i> Products
    </a>

    <a href="cart.php">
        <i class="fa fa-shopping-cart me-2"></i> Cart
    </a>

    <a href="orders.php">
        <i class="fa fa-receipt me-2"></i> Orders
    </a>

    <a href="account.php">
        <i class="fa fa-user me-2"></i> Account
    </a>

    <a href="logout.php" style="color:#f87171;">
        <i class="fa fa-sign-out-alt me-2"></i> Logout
    </a>

</div>

<!-- CONTENT -->

<div class="main">

    <!-- WELCOME -->

    <div class="mb-4">

        <h2 class="fw-bold">
            Welcome back,
            <?= htmlspecialchars($customer['name']); ?> 👋
        </h2>

        <p class="text-muted">
            Manage your orders, account and shopping activities.
        </p>

    </div>

    <!-- STATS -->

    <div class="row g-4 mb-4">

        <div class="col-md-3">

            <div class="card dashboard-card bg-blue">

                <div class="card-body d-flex justify-content-between align-items-center">

                    <div>

                        <h6>Total Orders</h6>

                        <h2><?= number_format($total_orders); ?></h2>

                    </div>

                    <i class="fa fa-shopping-cart"></i>

                </div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="card dashboard-card bg-green">

                <div class="card-body d-flex justify-content-between align-items-center">

                    <div>

                        <h6>Total Spent</h6>

                        <h2>KES <?= number_format($total_spent,2); ?></h2>

                    </div>

                    <i class="fa fa-wallet"></i>

                </div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="card dashboard-card bg-orange">

                <div class="card-body d-flex justify-content-between align-items-center">

                    <div>

                        <h6>Pending Orders</h6>

                        <h2><?= number_format($pending_orders); ?></h2>

                    </div>

                    <i class="fa fa-clock"></i>

                </div>

            </div>

        </div>

        <div class="col-md-3">

            <div class="card dashboard-card bg-purple">

                <div class="card-body d-flex justify-content-between align-items-center">

                    <div>

                        <h6>Account Since</h6>

                        <h5>
                            <?= date("M Y", strtotime($customer['created_at'])); ?>
                        </h5>

                    </div>

                    <i class="fa fa-user"></i>

                </div>

            </div>

        </div>

    </div>

    <!-- ACTION BUTTONS -->

    <div class="row g-4 mb-4">

        <div class="col-md-4">

            <a href="product_view.php"
               class="btn btn-primary w-100 p-3">

                <i class="fa fa-store"></i>
                Shop Products

            </a>

        </div>

        <div class="col-md-4">

            <a href="cart.php"
               class="btn btn-success w-100 p-3">

                <i class="fa fa-shopping-basket"></i>
                View Cart

            </a>

        </div>

        <div class="col-md-4">

            <a href="orders.php"
               class="btn btn-dark w-100 p-3">

                <i class="fa fa-box"></i>
                My Orders

            </a>

        </div>

    </div>

    <div class="row g-4">

        <!-- PROFILE CARD -->

        <div class="col-lg-4">

            <div class="card profile-card">

                <div class="card-header bg-dark text-white">

                    <i class="fa fa-user-circle"></i>
                    Profile Information

                </div>

                <div class="card-body">

                    <p>
                        <strong>Name:</strong><br>
                        <?= htmlspecialchars($customer['name']); ?>
                    </p>

                    <p>
                        <strong>Email:</strong><br>
                        <?= htmlspecialchars($customer['email']); ?>
                    </p>

                    <p>
                        <strong>Phone:</strong><br>
                        <?= htmlspecialchars($customer['phone'] ?? 'N/A'); ?>
                    </p>

                    <a href="account.php"
                       class="btn btn-outline-primary w-100">

                        Update Account

                    </a>

                </div>

            </div>

        </div>

        <!-- RECENT ORDERS -->

        <div class="col-lg-8">

            <div class="card table-card">

                <div class="card-header bg-primary text-white d-flex justify-content-between">

                    <span>
                        <i class="fa fa-history"></i>
                        Recent Orders
                    </span>

                    <a href="orders.php"
                       class="btn btn-light btn-sm">

                        View All

                    </a>

                </div>

                <div class="card-body p-0">

                    <table class="table table-hover mb-0">

                        <thead class="table-light">

                        <tr>

                            <th>Order ID</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>

                        </tr>

                        </thead>

                        <tbody>

                        <?php if ($recent_result->num_rows > 0): ?>

                            <?php while($order = $recent_result->fetch_assoc()): ?>

                                <tr>

                                    <td>
                                        #<?= $order['id']; ?>
                                    </td>

                                    <td>
                                        KES <?= number_format($order['total'],2); ?>
                                    </td>

                                    <td>

                                        <?php
                                        $status = $order['status'];

                                        if ($status === 'Pending') {
                                            echo '<span class="badge bg-warning text-dark">Pending</span>';
                                        } elseif ($status === 'Delivered') {
                                            echo '<span class="badge bg-success">Delivered</span>';
                                        } elseif ($status === 'Shipped') {
                                            echo '<span class="badge bg-info">Shipped</span>';
                                        } else {
                                            echo '<span class="badge bg-secondary">'
                                                . htmlspecialchars($status) .
                                            '</span>';
                                        }
                                        ?>

                                    </td>

                                    <td>
                                        <?= date("d M Y", strtotime($order['created_at'])); ?>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="4"
                                    class="text-center py-4">

                                    No orders found.

                                </td>

                            </tr>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    </div>

</div>

<!-- CHAT BUTTON -->

<button class="chat-toggle"
        onclick="toggleChat()">

    <i class="fa fa-comments"></i>

</button>

<!-- CHAT BOX -->

<div class="chat-box"
     id="chatBox">

    <div class="chat-header d-flex justify-content-between align-items-center">

        <strong>
            Customer Support
        </strong>

        <button class="btn btn-sm btn-light"
                onclick="toggleChat()">

            ✕

        </button>

    </div>

    <div class="chat-messages"
         id="chatMessages">

        <div class="message support">

            <div class="bubble">
                Hello 👋 How can we help you today?
            </div>

        </div>

    </div>

    <div class="chat-footer">

        <form id="chatForm">

            <div class="input-group">

                <input type="text"
                       id="chatInput"
                       class="form-control"
                       placeholder="Type message..."
                       required>

                <button class="btn btn-primary"
                        type="submit">

                    Send

                </button>

            </div>

        </form>

    </div>

</div>

<!-- FOOTER -->

<footer class="bg-dark text-white text-center py-3 mt-5">

    <div class="container">

        <p class="mb-1">
            © <?= date("Y"); ?> Kaimosi Shop
        </p>

        <small>
            Customer Support:
            +254 700 123 456
        </small>

    </div>

</footer>

<!-- JS -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

// ================= CHAT CONFIG =================

const staffId = <?= $support_id ?>; 

// ================= TOGGLE CHAT =================

function toggleChat() {

    const chatBox = document.getElementById('chatBox');

    if (chatBox.style.display === 'block') {

        chatBox.style.display = 'none';

    } else {

        chatBox.style.display = 'block';

        fetchMessages(); // load messages when opened
    }
}

// ================= FETCH MESSAGES =================

function fetchMessages() {

    fetch("../chat/chat_fetch.php?user_id=" + staffId)
        .then(res => res.text())
        .then(data => {

            const chatMessages = document.getElementById('chatMessages');

            chatMessages.innerHTML = data;

            chatMessages.scrollTop = chatMessages.scrollHeight;

        })
        .catch(err => console.error("Fetch error:", err));
}

// Auto refresh every 3 seconds
setInterval(() => {

    const chatBox = document.getElementById('chatBox');

    if (chatBox.style.display === 'block') {

        fetchMessages();

    }

}, 3000);

// ================= SEND MESSAGE =================

document
.getElementById('chatForm')
.addEventListener('submit', function(e){

    e.preventDefault();

    const input = document.getElementById('chatInput');

    const message = input.value.trim();

    if (message === '') return;

    fetch("../chat/chat_send.php", {

        method: "POST",

        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },

        body:
            "receiver_id=" + encodeURIComponent(staffId) +
            "&message=" + encodeURIComponent(message)

    })
    .then(res => res.json())
    .then(data => {

        if (data.status === "success") {

            input.value = "";

            fetchMessages(); // reload messages

        } else {

            alert(data.message);

        }

    })
    .catch(err => console.error("Send error:", err));

});

</script>

</body>
</html>