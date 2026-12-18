<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$pageTitle = "Reports";
include __DIR__ . '/../includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;">
  <h2>Reports</h2>
  <a class="btn btn-primary" href="export_pdf.php" target="_blank">📄 Export as PDF</a>
</div>

<p style="color:var(--muted);font-size:.9rem;">
  Click "Export as PDF" to open a print-ready report in a new tab, then use your browser's
  Print dialog (Ctrl+P / Cmd+P) and choose "Save as PDF".
</p>

<?php
$totalUsers = $conn->query("SELECT COUNT(*) c FROM users WHERE role='user'")->fetch_assoc()['c'];
$totalJobs = $conn->query("SELECT COUNT(*) c FROM jobs")->fetch_assoc()['c'];
$completedJobs = $conn->query("SELECT COUNT(*) c FROM jobs WHERE status='completed'")->fetch_assoc()['c'];
$totalApplications = $conn->query("SELECT COUNT(*) c FROM applications")->fetch_assoc()['c'];
$topFreelancers = $conn->query("SELECT users.name, COUNT(hires.id) AS jobs_done, ROUND(AVG(ratings.rating),1) AS avg_rating
                                 FROM users
                                 LEFT JOIN hires ON hires.freelancer_id = users.id AND hires.status='completed'
                                 LEFT JOIN ratings ON ratings.freelancer_id = users.id
                                 WHERE users.role='user'
                                 GROUP BY users.id
                                 ORDER BY jobs_done DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);
$categoryBreakdown = $conn->query("SELECT category, COUNT(*) c FROM jobs GROUP BY category ORDER BY c DESC")->fetch_all(MYSQLI_ASSOC);
?>

<div class="grid grid-4">
  <div class="stat-card"><div class="num"><?= $totalUsers ?></div><div class="label">Total Users</div></div>
  <div class="stat-card"><div class="num"><?= $totalJobs ?></div><div class="label">Total Jobs</div></div>
  <div class="stat-card"><div class="num"><?= $completedJobs ?></div><div class="label">Completed Jobs</div></div>
  <div class="stat-card"><div class="num"><?= $totalApplications ?></div><div class="label">Total Applications</div></div>
</div>

<div class="grid grid-2" style="margin-top:20px;">
  <div class="card">
    <h3>Top Freelancers</h3>
    <table>
      <tr><th>Name</th><th>Jobs Done</th><th>Avg Rating</th></tr>
      <?php foreach ($topFreelancers as $f): ?>
        <tr><td><?= clean($f['name']) ?></td><td><?= $f['jobs_done'] ?></td><td><?= $f['avg_rating'] ?: '—' ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
  <div class="card">
    <h3>Jobs by Category</h3>
    <table>
      <tr><th>Category</th><th>Jobs</th></tr>
      <?php foreach ($categoryBreakdown as $c): ?>
        <tr><td><?= clean($c['category']) ?></td><td><?= $c['c'] ?></td></tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
