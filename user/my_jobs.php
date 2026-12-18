<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$uid = current_user_id();

$stmt = $conn->prepare("SELECT jobs.*, (SELECT COUNT(*) FROM applications WHERE applications.job_id = jobs.id) AS app_count
                         FROM jobs WHERE client_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $uid);
$stmt->execute();
$jobs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = "My Posted Jobs";
include __DIR__ . '/../includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;">
  <h2>My Posted Jobs</h2>
  <a class="btn btn-primary" href="post_job.php">+ Post New Job</a>
</div>

<div class="table-wrap card">
<table>
  <tr><th>Title</th><th>Category</th><th>Budget</th><th>Status</th><th>Applicants</th><th>Actions</th></tr>
  <?php if (empty($jobs)): ?>
    <tr><td colspan="6" style="text-align:center;color:var(--muted);">No jobs posted yet.</td></tr>
  <?php endif; ?>
  <?php foreach ($jobs as $j): ?>
    <tr>
      <td><a href="job_details.php?id=<?= $j['id'] ?>"><?= clean($j['title']) ?></a></td>
      <td><?= clean($j['category']) ?></td>
      <td>৳<?= number_format($j['budget'], 2) ?></td>
      <td><span class="status status-<?= $j['status'] ?>"><?= $j['status'] ?></span></td>
      <td><a href="view_applications.php?job_id=<?= $j['id'] ?>"><?= $j['app_count'] ?> applicant(s)</a></td>
      <td>
        <?php if ($j['status'] === 'open'): ?>
          <a class="btn btn-outline btn-sm" href="edit_job.php?id=<?= $j['id'] ?>">Edit</a>
          <a class="btn btn-danger btn-sm confirm-delete" href="delete_job.php?id=<?= $j['id'] ?>&csrf=<?= csrf_token() ?>">Delete</a>
        <?php elseif ($j['status'] === 'hired'): ?>
          <a class="btn btn-success btn-sm" href="view_applications.php?job_id=<?= $j['id'] ?>">Manage</a>
        <?php else: ?>
          <span style="color:var(--muted);font-size:.8rem;">—</span>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
</table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
