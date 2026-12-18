<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
verify_csrf($_GET['csrf'] ?? '');

$uid = current_user_id();
$hireId = (int)($_GET['hire_id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM hires WHERE id=? AND client_id=? AND status='in_progress'");
$stmt->bind_param("ii", $hireId, $uid);
$stmt->execute();
$hire = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$hire) { set_flash('danger', 'Unable to complete this job.'); redirect('/freelancer-marketplace/user/my_jobs.php'); }

$stmt = $conn->prepare("UPDATE hires SET status='completed', completed_at=NOW() WHERE id=?");
$stmt->bind_param("i", $hireId);
$stmt->execute();
$stmt->close();

$stmt = $conn->prepare("UPDATE jobs SET status='completed' WHERE id=?");
$stmt->bind_param("i", $hire['job_id']);
$stmt->execute();
$stmt->close();

add_notification($conn, $hire['freelancer_id'], "Your client marked the job as completed. Great work!", "/freelancer-marketplace/user/my_applications.php");

// Check for automatic Trusted Freelancer badge (5 completed jobs)
check_trusted_badge($conn, $hire['freelancer_id']);

set_flash('success', 'Job marked as completed! Please rate the freelancer.');
redirect("/freelancer-marketplace/user/rate.php?hire_id=$hireId");
