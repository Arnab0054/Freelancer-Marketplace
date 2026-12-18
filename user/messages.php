<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$uid = current_user_id();

// Find all conversation partners with last message + unread count
$sql = "SELECT
          other_id,
          u.name AS other_name, u.profile_pic, u.is_trusted,
          (SELECT message FROM messages
             WHERE (sender_id = ? AND receiver_id = other_id) OR (sender_id = other_id AND receiver_id = ?)
             ORDER BY created_at DESC LIMIT 1) AS last_message,
          (SELECT created_at FROM messages
             WHERE (sender_id = ? AND receiver_id = other_id) OR (sender_id = other_id AND receiver_id = ?)
             ORDER BY created_at DESC LIMIT 1) AS last_time,
          (SELECT COUNT(*) FROM messages WHERE sender_id = other_id AND receiver_id = ? AND is_read = 0) AS unread
        FROM (
          SELECT DISTINCT IF(sender_id = ?, receiver_id, sender_id) AS other_id
          FROM messages WHERE sender_id = ? OR receiver_id = ?
        ) t
        JOIN users u ON u.id = other_id
        ORDER BY last_time DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iiiiiiii", $uid, $uid, $uid, $uid, $uid, $uid, $uid, $uid);
$stmt->execute();
$conversations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = "Messages";
include __DIR__ . '/../includes/header.php';
?>

<h2>💬 Messages</h2>

<div class="card" style="padding:0;overflow:hidden;">
  <?php if (empty($conversations)): ?>
    <p style="padding:22px;color:var(--muted);">No conversations yet. Start one from a job's details page.</p>
  <?php endif; ?>
  <?php foreach ($conversations as $c): ?>
    <a href="chat.php?with=<?= $c['other_id'] ?>" class="conv-item <?= $c['unread'] > 0 ? 'unread' : '' ?>">
      <img class="avatar-sm" src="/freelancer-marketplace/uploads/profile/<?= clean($c['profile_pic']) ?>" onerror="this.src='/freelancer-marketplace/assets/img/default.png'">
      <div class="conv-body">
        <div class="conv-top">
          <b><?= clean($c['other_name']) ?> <?= $c['is_trusted'] ? '<span class="badge-trusted">★</span>' : '' ?></b>
          <span class="conv-time"><?= date('M d, h:i A', strtotime($c['last_time'])) ?></span>
        </div>
        <div class="conv-preview"><?= clean(mb_strimwidth($c['last_message'] ?? '', 0, 70, '...')) ?></div>
      </div>
      <?php if ($c['unread'] > 0): ?><span class="conv-badge"><?= $c['unread'] ?></span><?php endif; ?>
    </a>
  <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
