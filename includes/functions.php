<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

/* ---------------- Security helpers ---------------- */

// Sanitize any string output to prevent XSS
function clean($str) {
    return htmlspecialchars(trim($str ?? ''), ENT_QUOTES, 'UTF-8');
}

// Generate CSRF token
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF token
function verify_csrf($token) {
    if (empty($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        die('Invalid request (CSRF check failed). Please go back and try again.');
    }
    return true;
}

/* ---------------- Auth helpers ---------------- */

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin() {
    return is_logged_in() && $_SESSION['role'] === 'admin';
}

function require_login() {
    if (!is_logged_in()) {
        header("Location: /freelancer-marketplace/auth/login.php");
        exit;
    }
}

function require_admin() {
    require_login();
    if (!is_admin()) {
        header("Location: /freelancer-marketplace/dashboard.php");
        exit;
    }
}

function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/* ---------------- Flash messages ---------------- */

function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/* ---------------- Notifications ---------------- */

function add_notification($conn, $user_id, $message, $link = '#') {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $message, $link);
    $stmt->execute();
    $stmt->close();
}

function unread_notification_count($conn, $user_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $result['c'];
}

/* ---------------- Trusted Freelancer Badge ---------------- */
// Automatically awarded after 5 completed (successful) jobs as a freelancer
function check_trusted_badge($conn, $freelancer_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM hires WHERE freelancer_id = ? AND status = 'completed'");
    $stmt->bind_param("i", $freelancer_id);
    $stmt->execute();
    $count = $stmt->get_result()->fetch_assoc()['c'];
    $stmt->close();

    if ($count >= 5) {
        $stmt = $conn->prepare("SELECT is_trusted FROM users WHERE id = ?");
        $stmt->bind_param("i", $freelancer_id);
        $stmt->execute();
        $already = $stmt->get_result()->fetch_assoc()['is_trusted'];
        $stmt->close();

        if (!$already) {
            $stmt = $conn->prepare("UPDATE users SET is_trusted = 1 WHERE id = ?");
            $stmt->bind_param("i", $freelancer_id);
            $stmt->execute();
            $stmt->close();
            add_notification($conn, $freelancer_id, "Congratulations! You earned the Trusted Freelancer badge for completing 5 jobs.", "/freelancer-marketplace/user/profile.php");
        }
    }
}

/* ---------------- Bookmarks ---------------- */

function is_bookmarked($conn, $user_id, $job_id) {
    $stmt = $conn->prepare("SELECT id FROM bookmarks WHERE user_id=? AND job_id=?");
    $stmt->bind_param("ii", $user_id, $job_id);
    $stmt->execute();
    $found = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $found;
}

/* ---------------- Messaging ---------------- */

function unread_message_count($conn, $user_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $result['c'];
}

/* ---------------- Misc helpers ---------------- */

function avg_rating($conn, $freelancer_id) {
    $stmt = $conn->prepare("SELECT AVG(rating) AS avg_r, COUNT(*) AS total FROM ratings WHERE freelancer_id = ?");
    $stmt->bind_param("i", $freelancer_id);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $res;
}

function redirect($url) {
    header("Location: $url");
    exit;
}
