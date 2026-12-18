<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$uid = current_user_id();
$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT jobs.*, users.name AS client_name, users.id AS client_id, users.is_trusted
                         FROM jobs JOIN users ON jobs.client_id = users.id WHERE jobs.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$job) { set_flash('danger', 'Job not found.'); redirect('/freelancer-marketplace/index.php'); }

$isOwner = ($job['client_id'] == $uid);
$appCount = 0;
if ($isOwner) {
    $appCount = $conn->query("SELECT COUNT(*) c FROM applications WHERE job_id=$id")->fetch_assoc()['c'];
}
$bookmarked = !$isOwner ? is_bookmarked($conn, $uid, $id) : false;
$alreadyApplied = false;
if (!$isOwner) {
    $stmt = $conn->prepare("SELECT id FROM applications WHERE job_id=? AND freelancer_id=?");
    $stmt->bind_param("ii", $id, $uid);
    $stmt->execute();
    $alreadyApplied = $stmt->get_result()->num_rows > 0;
    $stmt->close();
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isOwner && $job['status'] === 'open' && !$alreadyApplied) {
    verify_csrf($_POST['csrf_token'] ?? '');
    $proposal = trim($_POST['proposal'] ?? '');
    $bid = $_POST['bid_amount'] ?? '';

    if (strlen($proposal) < 20) $errors['proposal'] = 'Proposal must be at least 20 characters.';
    if (!is_numeric($bid) || $bid <= 0) $errors['bid_amount'] = 'Enter a valid bid amount.';

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO applications (job_id, freelancer_id, proposal, bid_amount) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iisd", $id, $uid, $proposal, $bid);
        if ($stmt->execute()) {
            add_notification($conn, $job['client_id'], "New application received for your job \"{$job['title']}\".", "/freelancer-marketplace/user/view_applications.php?job_id=$id");
            set_flash('success', 'Application submitted successfully!');
            redirect("/freelancer-marketplace/user/job_details.php?id=$id");
        } else {
            $errors['general'] = 'You may have already applied to this job.';
        }
    }
}

$pageTitle = $job['title'];
include __DIR__ . '/../includes/header.php';
?>

<div class="job-layout">
  <div>
    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:start;flex-wrap:wrap;gap:10px;">
        <div>
          <h2><?= clean($job['title']) ?></h2>
          <div class="job-meta">
            Posted by <a href="public_profile.php?id=<?= $job['client_id'] ?>"><?= clean($job['client_name']) ?></a>
            <?= $job['is_trusted'] ? '<span class="badge-trusted">★</span>' : '' ?>
            &middot; <?= date('M d, Y', strtotime($job['created_at'])) ?>
          </div>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
          <span class="status status-<?= $job['status'] ?>"><?= $job['status'] ?></span>
          <?php if (!$isOwner): ?>
            <a class="bookmark-btn <?= $bookmarked ? 'active' : '' ?>" href="toggle_bookmark.php?job_id=<?= $job['id'] ?>&csrf=<?= csrf_token() ?>&redirect=<?= urlencode('/freelancer-marketplace/user/job_details.php?id=' . $job['id']) ?>" title="<?= $bookmarked ? 'Remove from saved' : 'Save this job' ?>">♥</a>
          <?php endif; ?>
        </div>
      </div>

      <div style="margin:6px 0;">
        <?php if ($job['is_urgent']): ?><span class="badge-urgent">🔥 Urgent</span><?php endif; ?>
        <?php if ($job['is_featured']): ?><span class="badge-featured">⭐ Featured</span><?php endif; ?>
      </div>

      <h4 style="margin:16px 0 4px;">Job Description</h4>
      <p><?= nl2br(clean($job['description'])) ?></p>
      <div><span class="tag"><?= clean($job['category']) ?></span></div>
    </div>

    <?php if (!$isOwner): ?>
      <div class="form-box wide">
        <?php if ($job['status'] !== 'open'): ?>
          <div class="alert alert-info">This job is no longer accepting applications.</div>
        <?php elseif ($alreadyApplied): ?>
          <div class="alert alert-info">You have already applied to this job.</div>
        <?php else: ?>
          <h3>Apply for this Job</h3>
          <?php if (!empty($errors['general'])): ?><div class="alert alert-danger"><?= clean($errors['general']) ?></div><?php endif; ?>
          <form method="POST" class="validate-form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <label>Your Proposal</label>
            <textarea name="proposal" required placeholder="Explain why you're a great fit for this job..." id="proposalInput" maxlength="1000"></textarea>
            <div style="text-align:right;font-size:.72rem;color:var(--muted);" id="proposalCount">0 / 1000</div>
            <?php if (!empty($errors['proposal'])): ?><span class="error-text"><?= $errors['proposal'] ?></span><?php endif; ?>

            <label>Your Bid Amount (৳)</label>
            <input type="number" name="bid_amount" min="1" step="0.01" required>
            <?php if (!empty($errors['bid_amount'])): ?><span class="error-text"><?= $errors['bid_amount'] ?></span><?php endif; ?>

            <button type="submit" class="btn btn-primary btn-block" style="margin-top:16px;">🚀 Submit Application</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="job-side-card">
    <div class="price-box">
      <div class="price-label">Project Budget</div>
      <div class="price-value">৳<?= number_format($job['budget'], 2) ?></div>
    </div>
    <div class="card">
      <div class="side-row"><span>Category</span><span class="tag"><?= clean($job['category']) ?></span></div>
      <div class="side-row"><span>Status</span><span class="status status-<?= $job['status'] ?>"><?= $job['status'] ?></span></div>
      <div class="side-row"><span>Posted</span><span><?= date('M d, Y', strtotime($job['created_at'])) ?></span></div>
      <?php if ($isOwner): ?>
        <div class="side-row"><span>Applications</span><span><b><?= $appCount ?></b></span></div>
      <?php endif; ?>

      <div style="margin-top:14px;display:flex;flex-direction:column;gap:8px;">
        <?php if ($isOwner): ?>
          <a class="btn btn-primary btn-block" href="view_applications.php?job_id=<?= $job['id'] ?>">📋 View Applications (<?= $appCount ?>)</a>
        <?php else: ?>
          <a class="btn btn-outline btn-block" href="chat.php?with=<?= $job['client_id'] ?>&job_id=<?= $job['id'] ?>">💬 Message <?= clean($job['client_name']) ?></a>
          <a class="btn btn-outline btn-block" href="public_profile.php?id=<?= $job['client_id'] ?>">👤 View Client Profile</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
  const proposalInput = document.getElementById('proposalInput');
  const proposalCount = document.getElementById('proposalCount');
  if (proposalInput && proposalCount) {
    const update = () => proposalCount.textContent = proposalInput.value.length + ' / 1000';
    proposalInput.addEventListener('input', update);
    update();
  }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
