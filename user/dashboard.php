<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$uid = current_user_id();

$jobsPosted = $conn->query("SELECT COUNT(*) c FROM jobs WHERE client_id = $uid")->fetch_assoc()['c'];
$applicationsSent = $conn->query("SELECT COUNT(*) c FROM applications WHERE freelancer_id = $uid")->fetch_assoc()['c'];
$activeHiresAsFreelancer = $conn->query("SELECT COUNT(*) c FROM hires WHERE freelancer_id = $uid AND status='in_progress'")->fetch_assoc()['c'];
$completedAsFreelancer = $conn->query("SELECT COUNT(*) c FROM hires WHERE freelancer_id = $uid AND status='completed'")->fetch_assoc()['c'];
$ratingInfo = avg_rating($conn, $uid);

$stmt = $conn->prepare("SELECT is_trusted FROM users WHERE id=?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$isTrusted = $stmt->get_result()->fetch_assoc()['is_trusted'];
$stmt->close();

// Recent jobs posted by this user
$myJobs = $conn->query("SELECT * FROM jobs WHERE client_id = $uid ORDER BY created_at DESC LIMIT 5");

// Recent applications sent
$stmt = $conn->prepare("SELECT applications.*, jobs.title FROM applications
                         JOIN jobs ON applications.job_id = jobs.id
                         WHERE applications.freelancer_id = ? ORDER BY applications.created_at DESC LIMIT 5");
$stmt->bind_param("i", $uid);
$stmt->execute();
$myApps = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = "Dashboard";
include __DIR__ . '/../includes/header.php';
?>

<h2>My Dashboard <?= $isTrusted ? '<span class="badge-trusted">★ Trusted Freelancer</span>' : '' ?></h2>

<?php if (!$isTrusted && $completedAsFreelancer > 0): ?>
  <div class="alert alert-info"><?= 5 - $completedAsFreelancer ?> more completed job(s) to earn the ⭐ Trusted Freelancer badge!</div>
<?php endif; ?>

<div class="grid grid-4">
  <div class="stat-card"><span class="stat-icon">📝</span><div class="num"><?= $jobsPosted ?></div><div class="label">Jobs Posted</div></div>
  <div class="stat-card"><span class="stat-icon">📤</span><div class="num"><?= $applicationsSent ?></div><div class="label">Applications Sent</div></div>
  <div class="stat-card"><span class="stat-icon">⚡</span><div class="num"><?= $activeHiresAsFreelancer ?></div><div class="label">Active Work</div></div>
  <div class="stat-card"><span class="stat-icon">✅</span><div class="num"><?= $completedAsFreelancer ?></div><div class="label">Completed Jobs</div></div>
</div>

<div class="grid grid-2" style="margin-top:20px;">
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <h3>My Posted Jobs</h3>
      <a class="btn btn-primary btn-sm" href="post_job.php">+ Post Job</a>
    </div>
    <?php if ($myJobs->num_rows === 0): ?>
      <p style="color:var(--muted);">You haven't posted any jobs yet.</p>
    <?php else: ?>
      <?php while ($j = $myJobs->fetch_assoc()): ?>
        <div style="padding:10px 0;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
          <a href="job_details.php?id=<?= $j['id'] ?>"><?= clean($j['title']) ?></a>
          <span class="status status-<?= $j['status'] ?>"><?= $j['status'] ?></span>
        </div>
      <?php endwhile; ?>
      <a href="my_jobs.php" style="font-size:.85rem;color:var(--primary);">View all my jobs →</a>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3>My Recent Applications</h3>
    <?php if (empty($myApps)): ?>
      <p style="color:var(--muted);">You haven't applied to any jobs yet.</p>
    <?php else: ?>
      <?php foreach ($myApps as $a): ?>
        <div style="padding:10px 0;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;">
          <a href="job_details.php?id=<?= $a['job_id'] ?>"><?= clean($a['title']) ?></a>
          <span class="status status-<?= $a['status'] ?>"><?= $a['status'] ?></span>
        </div>
      <?php endforeach; ?>
      <a href="my_applications.php" style="font-size:.85rem;color:var(--primary);">View all applications →</a>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
