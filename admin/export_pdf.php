<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$totalUsers = $conn->query("SELECT COUNT(*) c FROM users WHERE role='user'")->fetch_assoc()['c'];
$totalJobs = $conn->query("SELECT COUNT(*) c FROM jobs")->fetch_assoc()['c'];
$openJobs = $conn->query("SELECT COUNT(*) c FROM jobs WHERE status='open'")->fetch_assoc()['c'];
$completedJobs = $conn->query("SELECT COUNT(*) c FROM jobs WHERE status='completed'")->fetch_assoc()['c'];
$totalApplications = $conn->query("SELECT COUNT(*) c FROM applications")->fetch_assoc()['c'];
$trustedFreelancers = $conn->query("SELECT COUNT(*) c FROM users WHERE is_trusted=1")->fetch_assoc()['c'];

$topFreelancers = $conn->query("SELECT users.name, COUNT(hires.id) AS jobs_done, ROUND(AVG(ratings.rating),1) AS avg_rating
                                 FROM users
                                 LEFT JOIN hires ON hires.freelancer_id = users.id AND hires.status='completed'
                                 LEFT JOIN ratings ON ratings.freelancer_id = users.id
                                 WHERE users.role='user'
                                 GROUP BY users.id
                                 ORDER BY jobs_done DESC LIMIT 10")->fetch_all(MYSQLI_ASSOC);

$categoryBreakdown = $conn->query("SELECT category, COUNT(*) c FROM jobs GROUP BY category ORDER BY c DESC")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Freelancer Marketplace - Platform Report</title>
<style>
  body { font-family: Arial, sans-serif; color: #1e2430; padding: 30px; }
  h1 { border-bottom: 3px solid #2563eb; padding-bottom: 10px; }
  h3 { margin-top: 28px; color: #2563eb; }
  table { width: 100%; border-collapse: collapse; margin-top: 10px; }
  th, td { border: 1px solid #ccc; padding: 8px 10px; text-align: left; font-size: .9rem; }
  th { background: #f0f4ff; }
  .stats { display: flex; gap: 16px; margin-top: 16px; flex-wrap: wrap; }
  .stat { border: 1px solid #ccc; border-radius: 8px; padding: 14px 20px; text-align: center; flex: 1; min-width: 120px; }
  .stat .num { font-size: 1.4rem; font-weight: bold; color: #2563eb; }
  .no-print { text-align: center; margin-bottom: 20px; }
  @media print { .no-print { display: none; } }
</style>
</head>
<body>

<div class="no-print">
  <button onclick="window.print()" style="padding:10px 20px;font-size:1rem;cursor:pointer;">🖨️ Print / Save as PDF</button>
</div>

<h1>Freelancer Marketplace &mdash; Platform Report</h1>
<p>Generated on <?= date('F d, Y h:i A') ?></p>

<div class="stats">
  <div class="stat"><div class="num"><?= $totalUsers ?></div>Total Users</div>
  <div class="stat"><div class="num"><?= $totalJobs ?></div>Total Jobs</div>
  <div class="stat"><div class="num"><?= $openJobs ?></div>Open Jobs</div>
  <div class="stat"><div class="num"><?= $completedJobs ?></div>Completed Jobs</div>
  <div class="stat"><div class="num"><?= $totalApplications ?></div>Applications</div>
  <div class="stat"><div class="num"><?= $trustedFreelancers ?></div>Trusted Freelancers</div>
</div>

<h3>Top Freelancers</h3>
<table>
  <tr><th>Name</th><th>Jobs Completed</th><th>Average Rating</th></tr>
  <?php foreach ($topFreelancers as $f): ?>
    <tr><td><?= clean($f['name']) ?></td><td><?= $f['jobs_done'] ?></td><td><?= $f['avg_rating'] ?: 'N/A' ?></td></tr>
  <?php endforeach; ?>
</table>

<h3>Jobs by Category</h3>
<table>
  <tr><th>Category</th><th>Number of Jobs</th></tr>
  <?php foreach ($categoryBreakdown as $c): ?>
    <tr><td><?= clean($c['category']) ?></td><td><?= $c['c'] ?></td></tr>
  <?php endforeach; ?>
</table>

<script>
  // Auto-trigger print dialog shortly after load (user can cancel and use the button instead)
  window.onload = function () { setTimeout(() => window.print(), 400); };
</script>
</body>
</html>
