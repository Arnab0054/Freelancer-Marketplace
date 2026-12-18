<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) { set_flash('danger', 'User not found.'); redirect('/freelancer-marketplace/index.php'); }

$ratingInfo = avg_rating($conn, $id);

$stmt = $conn->prepare("SELECT ratings.*, jobs.title FROM ratings JOIN jobs ON ratings.job_id = jobs.id WHERE freelancer_id=? ORDER BY ratings.created_at DESC");
$stmt->bind_param("i", $id);
$stmt->execute();
$reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare("SELECT * FROM portfolio WHERE user_id=? ORDER BY created_at DESC");
$stmt->bind_param("i", $id);
$stmt->execute();
$portfolio = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$completedJobs = $conn->query("SELECT COUNT(*) c FROM hires WHERE freelancer_id = $id AND status='completed'")->fetch_assoc()['c'];

$pageTitle = $user['name'];
include __DIR__ . '/../includes/header.php';
?>

<div class="card profile-hero-card">
  <div class="profile-banner"></div>
  <div class="profile-body">
    <div class="profile-header-row">
      <img class="avatar" src="/freelancer-marketplace/uploads/profile/<?= clean($user['profile_pic']) ?>" onerror="this.src='/freelancer-marketplace/assets/img/default.png'">
      <div>
        <h2 style="margin:0;"><?= clean($user['name']) ?> <?= $user['is_trusted'] ? '<span class="badge-trusted">★ Trusted Freelancer</span>' : '' ?></h2>
        <?php if ($ratingInfo['total'] > 0): ?>
          <div class="stars"><?= str_repeat('★', round($ratingInfo['avg_r'])) . str_repeat('☆', 5 - round($ratingInfo['avg_r'])) ?></div>
          <span style="font-size:.82rem;color:var(--muted);"><?= round($ratingInfo['avg_r'],1) ?>/5 (<?= $ratingInfo['total'] ?> reviews) &middot; <?= $completedJobs ?> jobs completed</span>
        <?php else: ?>
          <span style="font-size:.82rem;color:var(--muted);">No ratings yet &middot; <?= $completedJobs ?> jobs completed</span>
        <?php endif; ?>
      </div>
    </div>
    <p style="margin-top:16px;"><?= nl2br(clean($user['bio'] ?: 'No bio provided.')) ?></p>
    <?php if ($user['skills']): ?>
      <div class="skill-badges">
        <?php foreach (explode(',', $user['skills']) as $skill): ?>
          <?php if (trim($skill) === '') continue; ?>
          <span class="skill-badge"><?= clean(trim($skill)) ?></span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php if ($id != current_user_id()): ?>
      <a href="chat.php?with=<?= $id ?>" class="btn btn-primary btn-sm" style="margin-top:14px;">💬 Message <?= clean($user['name']) ?></a>
    <?php endif; ?>
  </div>
</div>

<div class="section-heading" style="margin-top:32px;">
  <h2>🖼️ Portfolio</h2>
  <div class="accent-underline"></div>
</div>
<div class="grid grid-3">
  <?php if (empty($portfolio)): ?><p style="color:var(--muted);">No portfolio items yet.</p><?php endif; ?>
  <?php foreach ($portfolio as $item): ?>
    <div class="card portfolio-card">
      <?php if ($item['image']): ?>
        <img src="/freelancer-marketplace/uploads/portfolio/<?= clean($item['image']) ?>" style="width:100%;height:140px;object-fit:cover;border-radius:8px;margin-bottom:10px;">
      <?php else: ?>
        <div class="portfolio-placeholder">🖼️</div>
      <?php endif; ?>
      <h3><?= clean($item['title']) ?></h3>
      <p style="font-size:.88rem;"><?= clean($item['description']) ?></p>
    </div>
  <?php endforeach; ?>
</div>

<div class="section-heading" style="margin-top:32px;">
  <h2>⭐ Reviews</h2>
  <div class="accent-underline"></div>
</div>
<div class="card">
  <?php if (empty($reviews)): ?>
    <p style="color:var(--muted);">No reviews yet.</p>
  <?php endif; ?>
  <?php foreach ($reviews as $r): ?>
    <div style="padding:10px 0;border-bottom:1px solid var(--border);">
      <div class="stars"><?= str_repeat('★', $r['rating']) . str_repeat('☆', 5 - $r['rating']) ?></div>
      <p style="margin:4px 0;font-size:.88rem;"><?= clean($r['review'] ?: 'No comment left.') ?></p>
      <span style="font-size:.75rem;color:var(--muted);">for "<?= clean($r['title']) ?>"</span>
    </div>
  <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
