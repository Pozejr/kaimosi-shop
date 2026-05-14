<?php
session_start();
require_once "../config.php";

// ================= SECURITY =================

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit("Unauthorized access.");
}

$current_user_id   = intval($_SESSION['user_id']);
$current_user_type = $_SESSION['user_type'] ?? 'customer';

// ================= FETCH CHAT =================

// ✅ FIXED LOGIC:
// Customer sees:
// 1. Messages they sent to staff/admin
// 2. Messages staff/admin sent to them

$sql = "
    SELECT
        c.id,
        c.sender_id,
        c.receiver_id,
        c.message,
        c.created_at,
        c.is_read,
        u.name AS sender_name
    FROM chat_messages c
    INNER JOIN users u
        ON c.sender_id = u.id
    WHERE
        (
            c.sender_id = ?
            AND c.receiver_id IN (
                SELECT id FROM users WHERE user_type IN ('admin','staff')
            )
        )
        OR
        (
            c.receiver_id = ?
            AND c.sender_id IN (
                SELECT id FROM users WHERE user_type IN ('admin','staff')
            )
        )
    ORDER BY c.created_at ASC
    LIMIT 100
";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "ii",
    $current_user_id,
    $current_user_id
);

$stmt->execute();
$result = $stmt->get_result();

// ================= MARK AS READ =================

$updateRead = $conn->prepare("
    UPDATE chat_messages
    SET is_read = 1
    WHERE receiver_id = ?
    AND is_read = 0
");

$updateRead->bind_param("i", $current_user_id);
$updateRead->execute();

// ================= DISPLAY =================

if ($result->num_rows > 0) {

    while ($row = $result->fetch_assoc()) {

        $isMine = ($row['sender_id'] == $current_user_id);

        $messageClass = $isMine
            ? "message you"
            : "message support";
?>

        <div class="<?= $messageClass; ?>">

            <div class="bubble">
                <?= nl2br(htmlspecialchars($row['message'])); ?>
                <br>
                <small>
                    <?= date("H:i", strtotime($row['created_at'])); ?>
                </small>
            </div>

        </div>

<?php
    }

} else {
?>

    <div class="text-center text-muted py-3">
        No messages yet.
    </div>

<?php
}

$stmt->close();
?>