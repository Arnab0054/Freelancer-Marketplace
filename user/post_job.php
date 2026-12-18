<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();

$errors = [];
$title = $description = $category = '';
$budget = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? '');

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $budget = $_POST['budget'] ?? '';

    if (strlen($title) < 5) $errors['title'] = 'Title must be at least 5 characters.';
    if (strlen($description) < 20) $errors['description'] = 'Description must be at least 20 characters.';
    if ($category === '') $errors['category'] = 'Category is required.';
    if (!is_numeric($budget) || $budget <= 0) $errors['budget'] = 'Enter a valid budget amount.';

    if (empty($errors)) {
        $uid = current_user_id();
        $isUrgent = isset($_POST['is_urgent']) ? 1 : 0;
        $stmt = $conn->prepare("INSERT INTO jobs (client_id, title, description, category, budget, is_urgent) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssdi", $uid, $title, $description, $category, $budget, $isUrgent);
        if ($stmt->execute()) {
            set_flash('success', 'Job posted successfully!');
            redirect('/freelancer-marketplace/user/my_jobs.php');
        } else {
            $errors['general'] = 'Failed to post job. Please try again.';
        }
    }
}

$pageTitle = "Post a Job";
include __DIR__ . '/../includes/header.php';
?>

<div class="form-box wide">
  <h2>Post a New Job</h2>
  <?php if (!empty($errors['general'])): ?><div class="alert alert-danger"><?= clean($errors['general']) ?></div><?php endif; ?>

  <form method="POST" class="validate-form" novalidate>
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

    <label>Job Title</label>
    <input type="text" name="title" required value="<?= clean($title) ?>">
    <?php if (!empty($errors['title'])): ?><span class="error-text"><?= $errors['title'] ?></span><?php endif; ?>

    <label>Description</label>
    <textarea name="description" required><?= clean($description) ?></textarea>
    <?php if (!empty($errors['description'])): ?><span class="error-text"><?= $errors['description'] ?></span><?php endif; ?>

    <label>Category</label>
    <select name="category" required>
      <option value="">-- Select --</option>
      <?php foreach (['Web Development','Graphic Design','Content Writing','Digital Marketing','Mobile App Development','Data Entry','Video Editing','Other'] as $cat): ?>
        <option value="<?= $cat ?>" <?= $category === $cat ? 'selected' : '' ?>><?= $cat ?></option>
      <?php endforeach; ?>
    </select>
    <?php if (!empty($errors['category'])): ?><span class="error-text"><?= $errors['category'] ?></span><?php endif; ?>

    <label>Budget (৳)</label>
    <input type="number" name="budget" min="1" step="0.01" required value="<?= clean($budget) ?>">
    <?php if (!empty($errors['budget'])): ?><span class="error-text"><?= $errors['budget'] ?></span><?php endif; ?>

    <label class="urgent-check">
      <input type="checkbox" name="is_urgent" value="1"> 🔥 Mark as Urgent <span style="color:var(--muted);font-weight:400;">(gets a highlighted badge to attract faster applicants)</span>
    </label>

    <button type="submit" class="btn btn-primary" style="margin-top:18px;">Post Job</button>
  </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
