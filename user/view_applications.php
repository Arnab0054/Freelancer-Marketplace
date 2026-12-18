<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$uid = current_user_id();
$jobId = (int)($_GET['job_id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM jobs WHERE id=? AND client_id=?");
$stmt->bind_param("ii", $jobId, $uid);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$job) { set_flash('danger', 'Job not found.'); redirect('/freelancer-marketplace/user/my_jobs.php'); }

$stmt = $conn->prepare("SELECT applications.*, users.name, users.id AS freelancer_id, users.is_trusted, users.skills
                         FROM applications JOIN users ON applications.freelancer_id = users.id
                         WHERE applications.job_id = ? ORDER BY applications.created_at ASC");
$stmt->bind_param("i", $jobId);
$stmt->execute();
$applicants = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// If already hired, fetch hire info
$hire = null;
if ($job['status'] !== 'open') {
    $stmt = $conn->prepare("SELECT * FROM hires WHERE job_id = ?");
    $stmt->bind_param("i", $jobId);
    $stmt->execute();
    $hire = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$pageTitle = "Applications";
include __DIR__ . '/../includes/header.php';
?>

<h2>Applications for: <?= clean($job['title']) ?></h2>
<p class="job-meta">Status: <span class="status status-<?= $job['status'] ?>"><?= $job['status'] ?></span></p>

<?php if ($hire && $job['status'] === 'hired'): ?>
  <div class="alert alert-info">
    You hired <b><?= clean($applicants[array_search($hire['freelancer_id'], array_column($applicants,'freelancer_id'))]['name'] ?? 'freelancer') ?></b> for this job.
    <a href="mark_complete.php?hire_id=<?= $hire['id'] ?>&csrf=<?= csrf_token() ?>" class="btn btn-success btn-sm confirm-delete" style="margin-left:10px;">Mark as Completed</a>
  </div>
<?php elseif ($job['status'] === 'completed'): ?>
  <div class="alert alert-success">This job has been marked completed. Thank you!</div>
<?php endif; ?>

<?php if (empty($applicants)): ?>
  <p style="color:var(--muted);">No applications received yet.</p>
<?php endif; ?>

<div class="grid grid-2">
  <?php foreach ($applicants as $a): ?>
    <div class="card">
      <div style="display:flex;justify-content:space-between;">
        <h3><a href="public_profile.php?id=<?= $a['freelancer_id'] ?>"><?= clean($a['name']) ?></a>
          <?= $a['is_trusted'] ? '<span class="badge-trusted">★</span>' : '' ?>
        </h3>
        <span class="status status-<?= $a['status'] ?>"><?= $a['status'] ?></span>
      </div>
      <p style="font-size:.85rem;color:var(--muted);">Skills: <?= clean($a['skills'] ?: 'Not specified') ?></p>
      <p><?= nl2br(clean($a['proposal'])) ?></p>
      <p><b>Bid: ৳<?= number_format($a['bid_amount'], 2) ?></b></p>

      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">
        <a href="chat.php?with=<?= $a['freelancer_id'] ?>&job_id=<?= $jobId ?>" class="btn btn-outline btn-sm">💬 Message</a>
        <?php if ($job['status'] === 'open' && $a['status'] === 'pending'): ?>
          <a href="hire.php?job_id=<?= $jobId ?>&application_id=<?= $a['id'] ?>&csrf=<?= csrf_token() ?>" class="btn btn-primary btn-sm confirm-delete">Hire This Freelancer</a>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
