<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
verify_csrf($_GET['csrf'] ?? '');

$uid = current_user_id();
$jobId = (int)($_GET['job_id'] ?? 0);
$applicationId = (int)($_GET['application_id'] ?? 0);

// Verify job belongs to logged-in user and is still open
$stmt = $conn->prepare("SELECT * FROM jobs WHERE id=? AND client_id=? AND status='open'");
$stmt->bind_param("ii", $jobId, $uid);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$job) { set_flash('danger', 'This job cannot be modified.'); redirect('/freelancer-marketplace/user/my_jobs.php'); }

// Verify application belongs to this job
$stmt = $conn->prepare("SELECT * FROM applications WHERE id=? AND job_id=?");
$stmt->bind_param("ii", $applicationId, $jobId);
$stmt->execute();
$application = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$application) { set_flash('danger', 'Application not found.'); redirect("/freelancer-marketplace/user/view_applications.php?job_id=$jobId"); }

$conn->begin_transaction();
try {
    // Mark chosen application as hired
    $stmt = $conn->prepare("UPDATE applications SET status='hired' WHERE id=?");
    $stmt->bind_param("i", $applicationId);
    $stmt->execute();
    $stmt->close();

    // Reject all other applications for this job
    $stmt = $conn->prepare("UPDATE applications SET status='rejected' WHERE job_id=? AND id<>?");
    $stmt->bind_param("ii", $jobId, $applicationId);
    $stmt->execute();
    $stmt->close();

    // Update job status
    $stmt = $conn->prepare("UPDATE jobs SET status='hired' WHERE id=?");
    $stmt->bind_param("i", $jobId);
    $stmt->execute();
    $stmt->close();

    // Create hire record
    $stmt = $conn->prepare("INSERT INTO hires (job_id, freelancer_id, client_id) VALUES (?, ?, ?)");
    $stmt->bind_param("iii", $jobId, $application['freelancer_id'], $uid);
    $stmt->execute();
    $stmt->close();

    $conn->commit();

    add_notification($conn, $application['freelancer_id'], "You've been hired for the job \"{$job['title']}\"!", "/freelancer-marketplace/user/my_applications.php");
    set_flash('success', 'Freelancer hired successfully!');
} catch (Exception $e) {
    $conn->rollback();
    set_flash('danger', 'Something went wrong while hiring. Please try again.');
}

redirect("/freelancer-marketplace/user/view_applications.php?job_id=$jobId");
