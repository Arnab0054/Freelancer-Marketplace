<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$totalUsers = $conn->query("SELECT COUNT(*) c FROM users WHERE role='user'")->fetch_assoc()['c'];
$totalJobs = $conn->query("SELECT COUNT(*) c FROM jobs")->fetch_assoc()['c'];
$openJobs = $conn->query("SELECT COUNT(*) c FROM jobs WHERE status='open'")->fetch_assoc()['c'];
$completedJobs = $conn->query("SELECT COUNT(*) c FROM jobs WHERE status='completed'")->fetch_assoc()['c'];
$totalApplications = $conn->query("SELECT COUNT(*) c FROM applications")->fetch_assoc()['c'];
$trustedFreelancers = $conn->query("SELECT COUNT(*) c FROM users WHERE is_trusted=1")->fetch_assoc()['c'];
$bannedUsers = $conn->query("SELECT COUNT(*) c FROM users WHERE status='banned'")->fetch_assoc()['c'];
$avgRatingAll = $conn->query("SELECT ROUND(AVG(rating),2) a FROM ratings")->fetch_assoc()['a'] ?? 0;

$recentUsers = $conn->query("SELECT * FROM users WHERE role='user' ORDER BY created_at DESC LIMIT 5");
$recentJobs = $conn->query("SELECT jobs.*, users.name FROM jobs JOIN users ON jobs.client_id=users.id ORDER BY jobs.created_at DESC LIMIT 5");

// ---- Chart data ----
$statusCounts = ['open'=>0,'hired'=>0,'completed'=>0,'closed'=>0];
$res = $conn->query("SELECT status, COUNT(*) c FROM jobs GROUP BY status");
while ($row = $res->fetch_assoc()) { $statusCounts[$row['status']] = (int)$row['c']; }

$categoryLabels = []; $categoryCounts = [];
$res = $conn->query("SELECT category, COUNT(*) c FROM jobs GROUP BY category ORDER BY c DESC LIMIT 8");
while ($row = $res->fetch_assoc()) { $categoryLabels[] = $row['category']; $categoryCounts[] = (int)$row['c']; }

$growthLabels = []; $growthCounts = [];
$res = $conn->query("SELECT DATE_FORMAT(created_at,'%b %Y') m, COUNT(*) c FROM users
                      WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                      GROUP BY YEAR(created_at), MONTH(created_at) ORDER BY MIN(created_at)");
while ($row = $res->fetch_assoc()) { $growthLabels[] = $row['m']; $growthCounts[] = (int)$row['c']; }

$pageTitle = "Admin Dashboard";
include __DIR__ . '/../includes/header.php';
?>

<h2>Admin Dashboard</h2>

<div class="grid grid-4">
  <div class="stat-card"><span class="stat-icon">👥</span><div class="num"><?= $totalUsers ?></div><div class="label">Total Users</div></div>
  <div class="stat-card"><span class="stat-icon">💼</span><div class="num"><?= $totalJobs ?></div><div class="label">Total Jobs</div></div>
  <div class="stat-card"><span class="stat-icon">🟢</span><div class="num"><?= $openJobs ?></div><div class="label">Open Jobs</div></div>
  <div class="stat-card"><span class="stat-icon">✅</span><div class="num"><?= $completedJobs ?></div><div class="label">Completed Jobs</div></div>
</div>
<div class="grid grid-4" style="margin-top:16px;">
  <div class="stat-card"><span class="stat-icon">📨</span><div class="num"><?= $totalApplications ?></div><div class="label">Total Applications</div></div>
  <div class="stat-card"><span class="stat-icon">⭐</span><div class="num"><?= $trustedFreelancers ?></div><div class="label">★ Trusted Freelancers</div></div>
  <div class="stat-card"><span class="stat-icon">🚫</span><div class="num"><?= $bannedUsers ?></div><div class="label">Banned Users</div></div>
  <div class="stat-card"><span class="stat-icon">📊</span><div class="num"><?= $avgRatingAll ?: 'N/A' ?></div><div class="label">Avg. Platform Rating</div></div>
</div>

<div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap;">
  <a class="btn btn-primary" href="manage_users.php">Manage Users</a>
  <a class="btn btn-primary" href="manage_jobs.php">Manage Jobs</a>
  <a class="btn btn-primary" href="view_ratings.php">View Ratings</a>
  <a class="btn btn-outline" href="reports.php">Reports & Export</a>
</div>

<div class="grid grid-2" style="margin-top:20px;">
  <div class="card">
    <h3>Recent Users</h3>
    <?php while ($u = $recentUsers->fetch_assoc()): ?>
      <div style="padding:8px 0;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;">
        <span><?= clean($u['name']) ?></span>
        <span class="status status-<?= $u['status'] ?>"><?= $u['status'] ?></span>
      </div>
    <?php endwhile; ?>
  </div>
  <div class="card">
    <h3>Recent Jobs</h3>
    <?php while ($j = $recentJobs->fetch_assoc()): ?>
      <div style="padding:8px 0;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;">
        <span><?= clean($j['title']) ?></span>
        <span class="status status-<?= $j['status'] ?>"><?= $j['status'] ?></span>
      </div>
    <?php endwhile; ?>
  </div>
</div>

<h3 style="margin-top:28px;">📊 Analytics</h3>
<div class="grid grid-3">
  <div class="card chart-card"><h4>Jobs by Status</h4><canvas id="statusChart"></canvas></div>
  <div class="card chart-card"><h4>Top Categories</h4><canvas id="categoryChart"></canvas></div>
  <div class="card chart-card"><h4>New Users (Last 6 Months)</h4><canvas id="growthChart"></canvas></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
const themeColors = {
  primary: getComputedStyle(document.documentElement).getPropertyValue('--primary').trim(),
  secondary: getComputedStyle(document.documentElement).getPropertyValue('--secondary').trim(),
  accent: getComputedStyle(document.documentElement).getPropertyValue('--accent').trim(),
  accent2: getComputedStyle(document.documentElement).getPropertyValue('--accent2').trim(),
  muted: getComputedStyle(document.documentElement).getPropertyValue('--muted').trim(),
  text: getComputedStyle(document.documentElement).getPropertyValue('--text').trim(),
};

new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: {
    labels: ['Open','Hired','Completed','Closed'],
    datasets: [{
      data: [<?= $statusCounts['open'] ?>, <?= $statusCounts['hired'] ?>, <?= $statusCounts['completed'] ?>, <?= $statusCounts['closed'] ?>],
      backgroundColor: [themeColors.accent, themeColors.accent2, themeColors.primary, '#e11d48'],
      borderWidth: 0,
    }]
  },
  options: { plugins: { legend: { labels: { color: themeColors.text } } } }
});

new Chart(document.getElementById('categoryChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($categoryLabels) ?>,
    datasets: [{
      label: 'Jobs',
      data: <?= json_encode($categoryCounts) ?>,
      backgroundColor: themeColors.secondary,
      borderRadius: 6,
    }]
  },
  options: {
    plugins: { legend: { display: false } },
    scales: {
      x: { ticks: { color: themeColors.muted } },
      y: { ticks: { color: themeColors.muted }, beginAtZero: true }
    }
  }
});

new Chart(document.getElementById('growthChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($growthLabels) ?>,
    datasets: [{
      label: 'New Users',
      data: <?= json_encode($growthCounts) ?>,
      borderColor: themeColors.primary,
      backgroundColor: themeColors.primary + '33',
      fill: true,
      tension: 0.35,
      pointBackgroundColor: themeColors.secondary,
    }]
  },
  options: {
    plugins: { legend: { display: false } },
    scales: {
      x: { ticks: { color: themeColors.muted } },
      y: { ticks: { color: themeColors.muted }, beginAtZero: true }
    }
  }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
