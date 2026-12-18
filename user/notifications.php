<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$uid = current_user_id();

// Mark all as read when visiting this page
$stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$stmt->close();

$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $uid);
$stmt->execute();
$notifs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = "Notifications";
include __DIR__ . '/../includes/header.php';
?>

<h2>Notifications</h2>

<div class="card" style="padding:0;">
  <?php if (empty($notifs)): ?>
    <p style="padding:20px;color:var(--muted);">You have no notifications yet.</p>
  <?php endif; ?>
  <?php foreach ($notifs as $n): ?>
    <a href="<?= clean($n['link']) ?>" style="display:block;padding:14px 18px;border-bottom:1px solid var(--border);">
      <div><?= clean($n['message']) ?></div>
      <div style="font-size:.75rem;color:var(--muted);margin-top:3px;"><?= date('M d, Y h:i A', strtotime($n['created_at'])) ?></div>
    </a>
  <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
