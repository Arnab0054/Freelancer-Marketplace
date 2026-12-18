<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$uid = current_user_id();
$otherId = (int)($_GET['with'] ?? 0);
$jobId = (int)($_GET['job_id'] ?? 0) ?: null;

if ($otherId === $uid || $otherId <= 0) { redirect('/freelancer-marketplace/user/messages.php'); }

$stmt = $conn->prepare("SELECT id, name, profile_pic, is_trusted FROM users WHERE id=?");
$stmt->bind_param("i", $otherId);
$stmt->execute();
$other = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$other) { set_flash('danger', 'User not found.'); redirect('/freelancer-marketplace/user/messages.php'); }

// Send message
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? '');
    $text = trim($_POST['message'] ?? '');
    if ($text !== '') {
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, job_id, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiis", $uid, $otherId, $jobId, $text);
        $stmt->execute();
        $stmt->close();
        add_notification($conn, $otherId, "New message from " . $_SESSION['name'], "/freelancer-marketplace/user/chat.php?with=$uid");
    }
    redirect("/freelancer-marketplace/user/chat.php?with=$otherId" . ($jobId ? "&job_id=$jobId" : ''));
}

// Mark incoming messages as read
$stmt = $conn->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?");
$stmt->bind_param("ii", $otherId, $uid);
$stmt->execute();
$stmt->close();

$stmt = $conn->prepare("SELECT * FROM messages WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?) ORDER BY created_at ASC");
$stmt->bind_param("iiii", $uid, $otherId, $otherId, $uid);
$stmt->execute();
$thread = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$lastId = !empty($thread) ? end($thread)['id'] : 0;

$pageTitle = "Chat with " . $other['name'];
include __DIR__ . '/../includes/header.php';
?>

<div class="chat-wrap card">
  <div class="chat-header">
    <img class="avatar-sm" src="/freelancer-marketplace/uploads/profile/<?= clean($other['profile_pic']) ?>" onerror="this.src='/freelancer-marketplace/assets/img/default.png'">
    <a href="public_profile.php?id=<?= $other['id'] ?>" class="chat-header-info">
      <b><?= clean($other['name']) ?></b> <?= $other['is_trusted'] ? '<span class="badge-trusted">★</span>' : '' ?>
      <span class="chat-status">💬 Direct conversation</span>
    </a>
  </div>

  <div class="chat-body" id="chatBody" data-uid="<?= $uid ?>" data-other="<?= $otherId ?>" data-last="<?= $lastId ?>">
    <?php if (empty($thread)): ?>
      <p style="text-align:center;color:var(--muted);padding:20px;">Say hello 👋 to start the conversation.</p>
    <?php endif; ?>
    <?php foreach ($thread as $m): ?>
      <div class="msg-row <?= $m['sender_id'] == $uid ? 'me' : 'them' ?>">
        <div class="msg-bubble">
          <?= nl2br(clean($m['message'])) ?>
          <div class="msg-time"><?= date('h:i A', strtotime($m['created_at'])) ?></div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <form method="POST" class="chat-input-bar" id="chatForm">
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
    <input type="text" name="message" placeholder="Type a message..." autocomplete="off" required>
    <button type="submit" class="btn btn-primary" title="Send">➤</button>
  </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
