<?php
/**
 * ===============================
 * Kaimosi Online Shop - Functions
 * ===============================
 */

/**
 * Run a safe SQL query
 */
function runQuery($conn, $sql, $params = [], $types = "")
{
    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("SQL Prepare Failed: " . $conn->error);
    }

    if (!empty($params)) {

        // Auto detect parameter types
        if (empty($types)) {

            foreach ($params as $param) {

                if (is_int($param)) {
                    $types .= "i";
                } elseif (is_float($param)) {
                    $types .= "d";
                } else {
                    $types .= "s";
                }
            }
        }

        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();

    return $stmt->get_result();
}

/**
 * Format currency
 */
function formatCurrency($amount)
{
    global $currency;

    return $currency . " " . number_format($amount, 2);
}

/**
 * Add item to cart
 */
function addToCart($product_id, $qty = 1)
{
    if (!isset($_SESSION['cart'])) {

        $_SESSION['cart'] = [];
    }

    if (isset($_SESSION['cart'][$product_id])) {

        $_SESSION['cart'][$product_id] += $qty;

    } else {

        $_SESSION['cart'][$product_id] = $qty;
    }
}

/**
 * Remove item from cart
 */
function removeFromCart($product_id)
{
    if (isset($_SESSION['cart'][$product_id])) {

        unset($_SESSION['cart'][$product_id]);
    }
}

/**
 * Get total cart items
 */
function getCartCount()
{
    return isset($_SESSION['cart'])
        ? array_sum($_SESSION['cart'])
        : 0;
}

/**
 * Redirect helper
 */
function redirect($url)
{
    header("Location: " . $url);
    exit();
}

/**
 * Sanitize output
 */
function clean($string)
{
    return htmlspecialchars(
        trim($string),
        ENT_QUOTES,
        'UTF-8'
    );
}

/**
 * Generate CSRF token
 */
function generateCSRFToken()
{
    if (empty($_SESSION['csrf_token'])) {

        $_SESSION['csrf_token'] =
            bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token)
{
    return isset($_SESSION['csrf_token']) &&
           hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Upload image safely
 */
function uploadImage($file, $directory = "../assets/images/")
{
    if (
        !isset($file) ||
        $file['error'] !== 0
    ) {
        return "noimage.png";
    }

    $allowed = ['jpg', 'jpeg', 'png', 'webp'];

    $extension = strtolower(
        pathinfo($file['name'], PATHINFO_EXTENSION)
    );

    if (!in_array($extension, $allowed)) {

        return false;
    }

    $newName =
        time() .
        "_" .
        uniqid() .
        "." .
        $extension;

    $destination = $directory . $newName;

    if (move_uploaded_file($file['tmp_name'], $destination)) {

        return $newName;
    }

    return false;
}

/**
 * Delete image safely
 */
function deleteImage($filename, $directory = "../assets/images/")
{
    if (
        empty($filename) ||
        $filename === "noimage.png"
    ) {
        return;
    }

    $path = $directory . $filename;

    if (file_exists($path)) {

        unlink($path);
    }
}

/**
 * Track user login
 */
function trackLogin($conn, $user_id, $user_type)
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';

    $agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

    $stmt = $conn->prepare("
        INSERT INTO login_logs
        (
            user_id,
            user_type,
            login_time,
            ip_address,
            user_agent,
            status
        )
        VALUES (?, ?, NOW(), ?, ?, 'online')
    ");

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param(
        "isss",
        $user_id,
        $user_type,
        $ip,
        $agent
    );

    $stmt->execute();

    // Save login log ID
    $_SESSION['login_log_id'] = $stmt->insert_id;

    return true;
}

/**
 * Track logout
 */
function trackLogout($conn)
{
    if (!isset($_SESSION['login_log_id'])) {
        return;
    }

    $log_id = intval($_SESSION['login_log_id']);

    $stmt = $conn->prepare("
        UPDATE login_logs
        SET
            logout_time = NOW(),
            status = 'offline'
        WHERE id = ?
    ");

    if ($stmt) {

        $stmt->bind_param("i", $log_id);
        $stmt->execute();
    }
}

/**
 * Get online users count
 */
function getOnlineUsers($conn, $type = 'customer')
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM login_logs
        WHERE user_type = ?
        AND status = 'online'
    ");

    $stmt->bind_param("s", $type);

    $stmt->execute();

    $result = $stmt->get_result();

    $row = $result->fetch_assoc();

    return intval($row['total'] ?? 0);
}

/**
 * Get total sales
 */
function getTotalSales($conn)
{
    $result = $conn->query("
        SELECT IFNULL(SUM(total),0) AS total
        FROM orders
        WHERE status = 'Delivered'
    ");

    $row = $result->fetch_assoc();

    return $row['total'] ?? 0;
}

/**
 * Get low stock products
 */
function getLowStockProducts($conn, $limit = 5)
{
    return runQuery(
        $conn,
        "
        SELECT *
        FROM products
        WHERE quantity <= ?
        ORDER BY quantity ASC
        ",
        [$limit],
        "i"
    );
}
?>