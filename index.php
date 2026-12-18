<?php
require_once __DIR__ . '/includes/functions.php';

// ---------- Search & Filter (server-side, prepared statements) ----------
$keyword = trim($_GET['keyword'] ?? '');
$category = trim($_GET['category'] ?? '');
$minBudget = $_GET['min_budget'] ?? '';
$maxBudget = $_GET['max_budget'] ?? '';
$sort = trim($_GET['sort'] ?? 'newest');

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9;
$offset = ($page - 1) * $perPage;

$where = " WHERE jobs.status = 'open'";
$params = [];
$types = '';

if ($keyword !== '') {
    $where .= " AND (jobs.title LIKE ? OR jobs.description LIKE ?)";
    $like = "%$keyword%";
    $params[] = $like; $params[] = $like;
    $types .= 'ss';
}
if ($category !== '') {
    $where .= " AND jobs.category = ?";
    $params[] = $category;
    $types .= 's';
}
if ($minBudget !== '') {
    $where .= " AND jobs.budget >= ?";
    $params[] = (float)$minBudget;
    $types .= 'd';
}
if ($maxBudget !== '') {
    $where .= " AND jobs.budget <= ?";
    $params[] = (float)$maxBudget;
    $types .= 'd';
}

// Total count for pagination
$countSql = "SELECT COUNT(*) c FROM jobs JOIN users ON jobs.client_id = users.id" . $where;
$stmt = $conn->prepare($countSql);
if ($types !== '') $stmt->bind_param($types, ...$params);
$stmt->execute();
$totalJobs = $stmt->get_result()->fetch_assoc()['c'];
$stmt->close();
$totalPages = max(1, ceil($totalJobs / $perPage));

switch ($sort) {
    case 'budget_high': $orderBy = 'jobs.budget DESC'; break;
    case 'budget_low':  $orderBy = 'jobs.budget ASC'; break;
    default:            $orderBy = 'jobs.created_at DESC';
}

$sql = "SELECT jobs.*, users.name AS client_name, users.is_trusted
        FROM jobs JOIN users ON jobs.client_id = users.id"
        . $where .
        " ORDER BY jobs.is_featured DESC, jobs.is_urgent DESC, $orderBy
          LIMIT ? OFFSET ?";
$params[] = $perPage; $params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$jobs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$myBookmarks = [];
if (is_logged_in()) {
    $res = $conn->query("SELECT job_id FROM bookmarks WHERE user_id = " . (int)current_user_id());
    while ($row = $res->fetch_assoc()) { $myBookmarks[] = $row['job_id']; }
}

// Preserve current filters for pagination/sort links
$qsBase = $_GET;
unset($qsBase['page']);

// Categories for the filter dropdown
$categories = $conn->query("SELECT DISTINCT category FROM jobs ORDER BY category ASC")->fetch_all(MYSQLI_ASSOC);

// ---------- Platform stats (for the hero stats bar) ----------
$statOpenJobs   = $conn->query("SELECT COUNT(*) c FROM jobs WHERE status='open'")->fetch_assoc()['c'];
$statFreelancers = $conn->query("SELECT COUNT(*) c FROM users WHERE role='user' AND status='active'")->fetch_assoc()['c'];
$statCompleted  = $conn->query("SELECT COUNT(*) c FROM hires WHERE status='completed'")->fetch_assoc()['c'];
$statPaidOut    = $conn->query("SELECT COALESCE(SUM(jobs.budget),0) s FROM hires JOIN jobs ON hires.job_id = jobs.id WHERE hires.status='completed'")->fetch_assoc()['s'];

// ---------- Top rated freelancers spotlight ----------
$topFreelancers = $conn->query(
    "SELECT users.id, users.name, users.skills, users.profile_pic, users.is_trusted,
            AVG(ratings.rating) AS avg_r, COUNT(ratings.id) AS total_r
     FROM users JOIN ratings ON ratings.freelancer_id = users.id
     WHERE users.status = 'active'
     GROUP BY users.id
     ORDER BY avg_r DESC, total_r DESC
     LIMIT 4"
)->fetch_all(MYSQLI_ASSOC);

// Simple emoji icon per category for the quick-filter chips
function category_icon($cat) {
    $map = [
        'web development' => '💻', 'app development' => '📱', 'mobile development' => '📱',
        'graphic design' => '🎨', 'design' => '🎨', 'writing' => '✍️', 'content writing' => '✍️',
        'marketing' => '📈', 'digital marketing' => '📈', 'video editing' => '🎬', 'video' => '🎬',
        'data entry' => '🗂️', 'seo' => '🔍', 'translation' => '🌐', 'photography' => '📷',
        'audio' => '🎧', 'music' => '🎧', 'consulting' => '💡',
    ];
    return $map[strtolower($cat)] ?? '🛠️';
}

$pageTitle = "Browse Jobs";
include __DIR__ . '/includes/header.php';
?>

<div class="hero">
  <div class="hero-content">
    <h1>Hire trusted freelancers,<br>or find your next job.</h1>
    <p>Post jobs, apply with a winning proposal, hire, chat and get paid — all in one place.</p>
    <form method="GET" action="/freelancer-marketplace/index.php" class="search-box">
      <input type="text" name="keyword" placeholder="Search jobs, e.g. 'landing page'" value="<?= clean($keyword) ?>">
      <button class="btn btn-accent" type="submit">🔍 Search</button>
    </form>
    <?php if (!empty($categories)): ?>
    <div class="hero-cats-row">
      <span class="hero-cats-label">Popular:</span>
      <div class="hero-cats">
        <?php foreach (array_slice($categories, 0, 6) as $c): ?>
          <a href="?category=<?= urlencode($c['category']) ?>"><?= clean($c['category']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<div class="stats-bar">
  <div class="stat-pill"><span class="stat-icon">💼</span><div class="num" data-target="<?= (int)$statOpenJobs ?>">0</div><div class="label">Open Jobs</div></div>
  <div class="stat-pill"><span class="stat-icon">👥</span><div class="num" data-target="<?= (int)$statFreelancers ?>">0</div><div class="label">Freelancers</div></div>
  <div class="stat-pill"><span class="stat-icon">✅</span><div class="num" data-target="<?= (int)$statCompleted ?>">0</div><div class="label">Projects Completed</div></div>
  <div class="stat-pill"><span class="stat-icon">💰</span><div class="num" data-target="<?= (int)$statPaidOut ?>">0</div><div class="label">৳ Paid to Freelancers</div></div>
</div>

<?php if (!empty($categories)): ?>
<div class="category-chips">
  <a href="/freelancer-marketplace/index.php" class="cat-chip <?= $category === '' ? 'active' : '' ?>">🗂️ All</a>
  <?php foreach ($categories as $c): ?>
    <a href="?category=<?= urlencode($c['category']) ?>" class="cat-chip <?= $category === $c['category'] ? 'active' : '' ?>">
      <?= category_icon($c['category']) ?> <?= clean($c['category']) ?>
    </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div id="jobListings"></div>

<form method="GET" class="filter-bar card">
  <div class="field">
    <label>Keyword</label>
    <input type="text" id="liveSearch" name="keyword" placeholder="Search title or description..." value="<?= clean($keyword) ?>">
  </div>
  <div class="field">
    <label>Category</label>
    <select name="category">
      <option value="">All Categories</option>
      <?php foreach ($categories as $c): ?>
        <option value="<?= clean($c['category']) ?>" <?= $category === $c['category'] ? 'selected' : '' ?>><?= clean($c['category']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field">
    <label>Min Budget</label>
    <input type="number" name="min_budget" min="0" value="<?= clean($minBudget) ?>">
  </div>
  <div class="field">
    <label>Max Budget</label>
    <input type="number" name="max_budget" min="0" value="<?= clean($maxBudget) ?>">
  </div>
  <div class="field" style="flex:0;">
    <button class="btn btn-primary" type="submit">Filter</button>
  </div>
</form>

<div class="sort-bar">
  <h3 style="margin:0;"><?= $totalJobs ?> open job<?= $totalJobs === 1 ? '' : 's' ?> found</h3>
  <form method="GET" id="sortForm">
    <?php foreach ($qsBase as $k => $v) { if ($k !== 'sort') echo '<input type="hidden" name="'.clean($k).'" value="'.clean($v).'">'; } ?>
    <label style="margin:0;font-size:.85rem;">Sort by:</label>
    <select name="sort" onchange="document.getElementById('sortForm').submit()">
      <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
      <option value="budget_high" <?= $sort === 'budget_high' ? 'selected' : '' ?>>Budget: High to Low</option>
      <option value="budget_low" <?= $sort === 'budget_low' ? 'selected' : '' ?>>Budget: Low to High</option>
    </select>
  </form>
</div>

<div class="grid grid-3">
  <?php if (empty($jobs)): ?>
    <p style="color:var(--muted);">No jobs match your search right now.</p>
  <?php endif; ?>
  <?php foreach ($jobs as $job): ?>
    <div class="job-card fade-in-card <?= $job['is_featured'] ? 'job-card-featured' : '' ?>">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;">
        <span class="status status-open">Open</span>
        <?php if (is_logged_in()): ?>
          <a class="bookmark-btn <?= in_array($job['id'], $myBookmarks) ? 'active' : '' ?>"
             href="/freelancer-marketplace/user/toggle_bookmark.php?job_id=<?= $job['id'] ?>&csrf=<?= csrf_token() ?>&redirect=<?= urlencode($_SERVER['REQUEST_URI']) ?>"
             title="Save job">♥</a>
        <?php endif; ?>
      </div>
      <div>
        <?php if ($job['is_urgent']): ?><span class="badge-urgent">🔥 Urgent</span><?php endif; ?>
        <?php if ($job['is_featured']): ?><span class="badge-featured">⭐ Featured</span><?php endif; ?>
      </div>
      <h3><?= clean($job['title']) ?></h3>
      <div class="job-meta">
        by <?= clean($job['client_name']) ?> <?= $job['is_trusted'] ? '<span class="badge-trusted">★</span>' : '' ?>
        &middot; <?= date('M d, Y', strtotime($job['created_at'])) ?>
      </div>
      <div class="job-desc"><?= clean(mb_strimwidth($job['description'], 0, 110, '...')) ?></div>
      <div><span class="tag"><?= clean($job['category']) ?></span></div>
      <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;">
        <b>৳<?= number_format($job['budget'], 2) ?></b>
        <a class="btn btn-outline btn-sm" href="/freelancer-marketplace/user/job_details.php?id=<?= $job['id'] ?>">View Details</a>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php if ($totalPages > 1): ?>
  <div class="pagination">
    <?php
      $qs = $qsBase;
      for ($p = 1; $p <= $totalPages; $p++):
        $qs['page'] = $p;
        $active = $p === $page;
    ?>
      <a href="?<?= http_build_query($qs) ?>" class="page-link <?= $active ? 'active' : '' ?>"><?= $p ?></a>
    <?php endfor; ?>
  </div>
<?php endif; ?>

<?php if (!empty($topFreelancers)): ?>
<div class="section-heading reveal">
  <h2>⭐ Top Rated Freelancers</h2>
  <p>Highly rated talent, trusted by clients on the platform.</p>
  <div class="accent-underline"></div>
</div>
<div class="grid grid-4">
  <?php foreach ($topFreelancers as $f): ?>
    <div class="freelancer-card reveal">
      <img class="avatar" src="/freelancer-marketplace/uploads/profile/<?= clean($f['profile_pic'] ?: 'default.png') ?>" alt="<?= clean($f['name']) ?>" onerror="this.src='/freelancer-marketplace/assets/img/default.png'">
      <h4><?= clean($f['name']) ?> <?= $f['is_trusted'] ? '<span class="badge-trusted" title="Trusted Freelancer">★</span>' : '' ?></h4>
      <div class="fl-skills"><?= clean(mb_strimwidth($f['skills'] ?? '', 0, 50, '...')) ?></div>
      <div class="fl-rating stars"><?= str_repeat('★', round($f['avg_r'])) . str_repeat('☆', 5 - round($f['avg_r'])) ?></div>
      <div style="font-size:.75rem;color:var(--muted);margin-top:2px;"><?= number_format($f['avg_r'], 1) ?> (<?= $f['total_r'] ?> reviews)</div>
      <a href="/freelancer-marketplace/user/public_profile.php?id=<?= $f['id'] ?>" class="btn btn-outline btn-sm" style="margin-top:12px;">View Profile</a>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="section-heading reveal" id="howItWorks">
  <h2>How It Works</h2>
  <p>Three simple steps to get your project done or land your next gig.</p>
  <div class="accent-underline"></div>
</div>
<div class="steps-grid reveal">
  <div class="step-card">
    <div class="step-num">1</div>
    <h4>Post or Browse</h4>
    <p>Clients post a job with budget and details; freelancers browse open jobs that match their skills.</p>
  </div>
  <div class="step-card">
    <div class="step-num">2</div>
    <h4>Apply & Hire</h4>
    <p>Freelancers send a proposal with their bid; clients review applications and hire the best fit.</p>
  </div>
  <div class="step-card">
    <div class="step-num">3</div>
    <h4>Deliver & Get Rated</h4>
    <p>Work gets marked complete, payment is settled, and both sides leave a rating & review.</p>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
