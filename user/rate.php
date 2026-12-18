<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$uid = current_user_id();
$hireId = (int)($_GET['hire_id'] ?? 0);

$stmt = $conn->prepare("SELECT hires.*, jobs.title FROM hires JOIN jobs ON hires.job_id = jobs.id
                         WHERE hires.id=? AND hires.client_id=? AND hires.status='completed'");
$stmt->bind_param("ii", $hireId, $uid);
$stmt->execute();
$hire = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$hire) { set_flash('danger', 'Unable to rate this job.'); redirect('/freelancer-marketplace/user/my_jobs.php'); }

// Check if already rated
$stmt = $conn->prepare("SELECT * FROM ratings WHERE job_id = ?");
$stmt->bind_param("i", $hire['job_id']);
$stmt->execute();
$existingRating = $stmt->get_result()->fetch_assoc();
$stmt->close();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$existingRating) {
    verify_csrf($_POST['csrf_token'] ?? '');
    $rating = (int)($_POST['rating'] ?? 0);
    $review = trim($_POST['review'] ?? '');

    if ($rating < 1 || $rating > 5) $errors['rating'] = 'Please select a rating between 1 and 5.';

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO ratings (job_id, freelancer_id, client_id, rating, review) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("iiiis", $hire['job_id'], $hire['freelancer_id'], $uid, $rating, $review);
        $stmt->execute();
        $stmt->close();
        add_notification($conn, $hire['freelancer_id'], "You received a $rating-star rating for \"{$hire['title']}\".", "/freelancer-marketplace/user/profile.php");
        set_flash('success', 'Thank you for your feedback!');
        redirect('/freelancer-marketplace/user/my_jobs.php');
    }
}

$pageTitle = "Rate Freelancer";
include __DIR__ . '/../includes/header.php';
?>

<div class="form-box">
  <h2>Rate Your Experience</h2>
  <p class="job-meta">Job: <?= clean($hire['title']) ?></p>

  <?php if ($existingRating): ?>
    <div class="alert alert-info">You already rated this job <?= $existingRating['rating'] ?>/5 stars.</div>
  <?php else: ?>
    <form method="POST" class="validate-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <label>Rating</label>
      <select name="rating" required>
        <option value="">-- Select --</option>
        <option value="5">⭐⭐⭐⭐⭐ Excellent</option>
        <option value="4">⭐⭐⭐⭐ Good</option>
        <option value="3">⭐⭐⭐ Average</option>
        <option value="2">⭐⭐ Below Average</option>
        <option value="1">⭐ Poor</option>
      </select>
      <?php if (!empty($errors['rating'])): ?><span class="error-text"><?= $errors['rating'] ?></span><?php endif; ?>

      <label>Review (optional)</label>
      <textarea name="review" placeholder="Share your experience..."></textarea>

      <button type="submit" class="btn btn-primary btn-block" style="margin-top:16px;">Submit Rating</button>
    </form>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
