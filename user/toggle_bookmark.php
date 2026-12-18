<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
verify_csrf($_GET['csrf'] ?? '');

$uid = current_user_id();
$jobId = (int)($_GET['job_id'] ?? 0);
$redirectTo = $_GET['redirect'] ?? '/freelancer-marketplace/index.php';

if ($jobId > 0) {
    if (is_bookmarked($conn, $uid, $jobId)) {
        $stmt = $conn->prepare("DELETE FROM bookmarks WHERE user_id=? AND job_id=?");
        $stmt->bind_param("ii", $uid, $jobId);
        $stmt->execute();
        $stmt->close();
        set_flash('info', 'Removed from saved jobs.');
    } else {
        $stmt = $conn->prepare("INSERT IGNORE INTO bookmarks (user_id, job_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $uid, $jobId);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Job saved! Find it under "Saved Jobs".');
    }
}

redirect($redirectTo);
