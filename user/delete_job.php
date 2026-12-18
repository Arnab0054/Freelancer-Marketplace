<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
verify_csrf($_GET['csrf'] ?? '');

$uid = current_user_id();
$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT status FROM jobs WHERE id=? AND client_id=?");
$stmt->bind_param("ii", $id, $uid);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($job && $job['status'] === 'open') {
    $stmt = $conn->prepare("DELETE FROM jobs WHERE id=? AND client_id=?");
    $stmt->bind_param("ii", $id, $uid);
    $stmt->execute();
    $stmt->close();
    set_flash('success', 'Job deleted.');
} else {
    set_flash('danger', 'Unable to delete this job.');
}
redirect('/freelancer-marketplace/user/my_jobs.php');
