<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$uid = current_user_id();

$stmt = $conn->prepare("SELECT applications.*, jobs.title, jobs.budget, jobs.status AS job_status, jobs.id AS job_id,
                                hires.id AS hire_id, hires.status AS hire_status
                         FROM applications
                         JOIN jobs ON applications.job_id = jobs.id
                         LEFT JOIN hires ON hires.job_id = jobs.id AND hires.freelancer_id = applications.freelancer_id
                         WHERE applications.freelancer_id = ?
                         ORDER BY applications.created_at DESC");
$stmt->bind_param("i", $uid);
$stmt->execute();
$apps = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = "My Applications";
include __DIR__ . '/../includes/header.php';
?>

<h2>My Applications</h2>

<div class="table-wrap card">
<table>
  <tr><th>Job</th><th>Bid</th><th>Application Status</th><th>Work Status</th></tr>
  <?php if (empty($apps)): ?>
    <tr><td colspan="4" style="text-align:center;color:var(--muted);">You haven't applied to any jobs yet. <a href="/freelancer-marketplace/index.php">Browse jobs</a></td></tr>
  <?php endif; ?>
  <?php foreach ($apps as $a): ?>
    <tr>
      <td><a href="job_details.php?id=<?= $a['job_id'] ?>"><?= clean($a['title']) ?></a></td>
      <td>৳<?= number_format($a['bid_amount'], 2) ?></td>
      <td><span class="status status-<?= $a['status'] ?>"><?= $a['status'] ?></span></td>
      <td>
        <?php if ($a['hire_id']): ?>
          <span class="status status-<?= $a['hire_status'] ?>"><?= str_replace('_',' ',$a['hire_status']) ?></span>
        <?php else: ?>
          <span style="color:var(--muted);">—</span>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
</table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
