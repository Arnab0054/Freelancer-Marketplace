<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$uid = current_user_id();
$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM jobs WHERE id = ? AND client_id = ?");
$stmt->bind_param("ii", $id, $uid);
$stmt->execute();
$job = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$job) { set_flash('danger', 'Job not found.'); redirect('/freelancer-marketplace/user/my_jobs.php'); }
if ($job['status'] !== 'open') { set_flash('danger', 'You can only edit jobs that are still open.'); redirect('/freelancer-marketplace/user/my_jobs.php'); }

$errors = [];
$title = $job['title']; $description = $job['description']; $category = $job['category']; $budget = $job['budget'];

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
        $stmt = $conn->prepare("UPDATE jobs SET title=?, description=?, category=?, budget=? WHERE id=? AND client_id=?");
        $stmt->bind_param("sssdii", $title, $description, $category, $budget, $id, $uid);
        $stmt->execute();
        $stmt->close();
        set_flash('success', 'Job updated successfully.');
        redirect('/freelancer-marketplace/user/my_jobs.php');
    }
}

$pageTitle = "Edit Job";
include __DIR__ . '/../includes/header.php';
?>

<div class="form-box wide">
  <h2>Edit Job</h2>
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
      <?php foreach (['Web Development','Graphic Design','Content Writing','Digital Marketing','Mobile App Development','Data Entry','Video Editing','Other'] as $cat): ?>
        <option value="<?= $cat ?>" <?= $category === $cat ? 'selected' : '' ?>><?= $cat ?></option>
      <?php endforeach; ?>
    </select>

    <label>Budget (৳)</label>
    <input type="number" name="budget" min="1" step="0.01" required value="<?= clean($budget) ?>">
    <?php if (!empty($errors['budget'])): ?><span class="error-text"><?= $errors['budget'] ?></span><?php endif; ?>

    <button type="submit" class="btn btn-primary" style="margin-top:18px;">Save Changes</button>
    <a href="my_jobs.php" class="btn btn-outline" style="margin-top:18px;">Cancel</a>
  </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
