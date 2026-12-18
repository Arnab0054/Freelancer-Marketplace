<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$uid = current_user_id();

$stmt = $conn->prepare("SELECT jobs.*, users.name AS client_name, users.is_trusted
                         FROM bookmarks
                         JOIN jobs ON bookmarks.job_id = jobs.id
                         JOIN users ON jobs.client_id = users.id
                         WHERE bookmarks.user_id = ?
                         ORDER BY bookmarks.created_at DESC");
$stmt->bind_param("i", $uid);
$stmt->execute();
$jobs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = "Saved Jobs";
include __DIR__ . '/../includes/header.php';
?>

<div class="hero" style="padding:24px 16px 10px;">
  <h1 style="font-size:1.8rem;">💜 Your Saved Jobs</h1>
  <p>Jobs you bookmarked to apply for later.</p>
</div>

<div class="grid grid-3">
  <?php if (empty($jobs)): ?>
    <p style="color:var(--muted);">You haven't saved any jobs yet. Tap the ♡ icon on any job to save it here.</p>
  <?php endif; ?>
  <?php foreach ($jobs as $job): ?>
    <div class="job-card fade-in-card <?= $job['is_featured'] ? 'job-card-featured' : '' ?>">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;">
        <span class="status status-<?= $job['status'] ?>"><?= ucfirst($job['status']) ?></span>
        <a class="bookmark-btn active" href="toggle_bookmark.php?job_id=<?= $job['id'] ?>&csrf=<?= csrf_token() ?>&redirect=<?= urlencode('/freelancer-marketplace/user/saved_jobs.php') ?>" title="Remove from saved">♥</a>
      </div>
      <?php if ($job['is_urgent']): ?><span class="badge-urgent">🔥 Urgent</span><?php endif; ?>
      <?php if ($job['is_featured']): ?><span class="badge-featured">⭐ Featured</span><?php endif; ?>
      <h3><?= clean($job['title']) ?></h3>
      <div class="job-meta">
        by <?= clean($job['client_name']) ?> <?= $job['is_trusted'] ? '<span class="badge-trusted">★</span>' : '' ?>
        &middot; <?= date('M d, Y', strtotime($job['created_at'])) ?>
      </div>
      <div class="job-desc"><?= clean(mb_strimwidth($job['description'], 0, 110, '...')) ?></div>
      <div><span class="tag"><?= clean($job['category']) ?></span></div>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;">
        <b>৳<?= number_format($job['budget'], 2) ?></b>
        <a class="btn btn-outline btn-sm" href="job_details.php?id=<?= $job['id'] ?>">View Details</a>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
