<?php
session_start();
require_once "../config.php";

// =====================================================
// SECURITY
// =====================================================

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['user_type'] !== 'staff' && $_SESSION['user_type'] !== 'admin')
) {
    header("Location: ../login.php");
    exit();
}

$staff_id = $_SESSION['user_id'];

// =====================================================
// GET SELECTED CUSTOMER
// =====================================================

$customer_id = isset($_GET['customer_id'])
    ? intval($_GET['customer_id'])
    : null;

// =====================================================
// SEND MESSAGE
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {

    $message = trim($_POST['message']);
    $receiver_id = intval($_POST['receiver_id']);

    if (!empty($message)) {

        $stmt = $conn->prepare("
            INSERT INTO chat_messages
            (sender_id, receiver_id, message, created_at)
            VALUES (?, ?, ?, NOW())
        ");

        $stmt->bind_param(
            "iis",
            $staff_id,
            $receiver_id,
            $message
        );

        $stmt->execute();

        header("Location: chat.php?customer_id=" . $receiver_id);
        exit();
    }
}

// =====================================================
// FETCH CUSTOMERS WITH CHAT HISTORY
// =====================================================

$customers = $conn->query("
    SELECT DISTINCT u.id, u.name
    FROM users u
    INNER JOIN chat_messages cm
        ON (u.id = cm.sender_id OR u.id = cm.receiver_id)
    WHERE u.user_type = 'customer'
    ORDER BY u.name ASC
");

// =====================================================
// FETCH CHAT MESSAGES (FIXED)
// =====================================================

$messages = null;

if ($customer_id) {

    $stmt = $conn->prepare("
        SELECT *
        FROM chat_messages
        WHERE 
            sender_id = ?
        OR
            receiver_id = ?
        ORDER BY created_at ASC
    ");

    $stmt->bind_param(
        "ii",
        $customer_id,
        $customer_id
    );

    $stmt->execute();
    $messages = $stmt->get_result();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Staff Chat</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
    body {
        background: #f4f6f9;
        font-family: 'Segoe UI', sans-serif;
        color: #111827;
    }

    :root{
        --primary:#2563eb;
        --dark:#111827;
        --bg:#f4f6f9;
        --card:#ffffff;
        --muted:#d1d5db;
    }

    /* ================= LAYOUT ================= */
    .card {
        border: none;
        border-radius: 16px;
        box-shadow: 0 6px 18px rgba(0,0,0,0.06);
        overflow: hidden;
    }

    .card-header {
        background: var(--dark) !important;
        color: #fff !important;
        font-weight: 600;
        padding: 14px 16px;
    }

    /* ================= CUSTOMER SIDEBAR ================= */
    .sidebar {
        height: 600px;
        overflow-y: auto;
        border-radius: 16px;
    }

    .list-group-item {
        border: none;
        padding: 14px 16px;
        transition: 0.2s ease;
        border-radius: 10px !important;
        margin: 4px 8px;
        color: var(--dark);
    }

    .list-group-item:hover {
        background: #eef2ff;
        transform: translateX(3px);
    }

    .list-group-item.active {
        background: var(--primary) !important;
        border: none;
        color: #fff !important;
        font-weight: 500;
    }

    /* ================= CHAT AREA ================= */
    .chat-box {
        height: 520px;
        overflow-y: auto;
        background: #fff;
        padding: 20px;
        border-radius: 14px;
        box-shadow: inset 0 0 0 1px #eef2f7;
    }

    /* MESSAGE STRUCTURE */
    .message {
        margin-bottom: 12px;
        display: flex;
    }

    .sent {
        justify-content: flex-end;
    }

    .received {
        justify-content: flex-start;
    }

    .bubble {
        padding: 12px 16px;
        border-radius: 16px;
        max-width: 70%;
        font-size: 14px;
        line-height: 1.4;
        box-shadow: 0 3px 10px rgba(0,0,0,0.06);
        position: relative;
    }

    .sent .bubble {
        background: var(--primary);
        color: #fff;
        border-bottom-right-radius: 6px;
    }

    .received .bubble {
        background: #e5e7eb;
        color: var(--dark);
        border-bottom-left-radius: 6px;
    }

    .bubble small {
        display: block;
        margin-top: 6px;
        font-size: 11px;
        opacity: 0.8;
    }

    /* ================= INPUT AREA ================= */
    .input-group {
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }

    .form-control {
        border: none;
        padding: 12px 14px;
        font-size: 14px;
    }

    .form-control:focus {
        box-shadow: none;
    }

    .btn-primary {
        background: var(--primary);
        border: none;
        padding: 0 20px;
        font-weight: 500;
    }

    .btn-primary:hover {
        background: #1d4ed8;
    }

    /* ================= EMPTY STATE ================= */
    .text-muted {
        color: #6b7280 !important;
    }

    /* ================= SCROLLBAR ================= */
    .chat-box::-webkit-scrollbar,
    .sidebar::-webkit-scrollbar {
        width: 6px;
    }

    .chat-box::-webkit-scrollbar-thumb,
    .sidebar::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 10px;
    }
</style>
    </style>
</head>

<body>

<div class="container-fluid py-4">

    <div class="row">

        <!-- CUSTOMER LIST -->
        <div class="col-md-3">

            <div class="card sidebar">

                <div class="card-header bg-dark text-white">
                    Customers
                </div>

                <div class="list-group list-group-flush">

                    <?php if ($customers->num_rows > 0): ?>

                        <?php while ($c = $customers->fetch_assoc()): ?>

                            <a href="?customer_id=<?= $c['id']; ?>"
                               class="list-group-item list-group-item-action
                               <?= ($customer_id == $c['id']) ? 'active' : ''; ?>">

                                <?= htmlspecialchars($c['name']); ?>

                            </a>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <div class="p-3 text-muted">
                            No chats yet
                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

        <!-- CHAT AREA -->
        <div class="col-md-9">

            <div class="card">

                <div class="card-header bg-dark text-white">
                    Chat Window
                </div>

                <div class="card-body">

                    <?php if ($customer_id): ?>

                        <!-- CHAT BOX -->
                        <div class="chat-box mb-3">

                            <?php if ($messages && $messages->num_rows > 0): ?>

                                <?php while ($msg = $messages->fetch_assoc()): ?>

                                    <div class="message 
                                        <?= ($msg['sender_id'] == $staff_id) ? 'sent' : 'received'; ?>">

                                        <div class="bubble">

                                            <?= htmlspecialchars($msg['message']); ?>

                                            <br>

                                            <small>
                                                <?= date("d M H:i", strtotime($msg['created_at'])); ?>
                                            </small>

                                        </div>

                                    </div>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <div class="text-muted text-center">
                                    No messages yet
                                </div>

                            <?php endif; ?>

                        </div>

                        <!-- SEND MESSAGE -->
                        <form method="POST">

                            <input type="hidden"
                                   name="receiver_id"
                                   value="<?= $customer_id; ?>">

                            <div class="input-group">

                                <input type="text"
                                       name="message"
                                       class="form-control"
                                       placeholder="Type your reply..."
                                       required>

                                <button class="btn btn-primary"
                                        name="send_message">

                                    Send

                                </button>

                            </div>

                        </form>

                    <?php else: ?>

                        <div class="text-center text-muted py-5">
                            Select a customer to start chatting
                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</div>

</body>
</html>