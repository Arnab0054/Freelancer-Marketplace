<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$uid = current_user_id();

$errors = [];
$editItem = null;

// Handle Add / Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    verify_csrf($_POST['csrf_token'] ?? '');
    $itemId = (int)($_POST['item_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $link = trim($_POST['project_link'] ?? '');

    if (strlen($title) < 3) $errors['title'] = 'Title must be at least 3 characters.';

    $image = null;
    if (!empty($_FILES['image']['name'])) {
        $allowed = ['jpg','jpeg','png','gif'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed)) {
            $errors['image'] = 'Only JPG, JPEG, PNG, GIF files are allowed.';
        } elseif ($_FILES['image']['size'] > 3 * 1024 * 1024) {
            $errors['image'] = 'Image must be smaller than 3MB.';
        } else {
            $image = 'pf_' . $uid . '_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../uploads/portfolio/' . $image);
        }
    }

    if (empty($errors)) {
        if ($itemId > 0) {
            // Update - verify ownership
            if ($image) {
                $stmt = $conn->prepare("UPDATE portfolio SET title=?, description=?, project_link=?, image=? WHERE id=? AND user_id=?");
                $stmt->bind_param("ssssii", $title, $description, $link, $image, $itemId, $uid);
            } else {
                $stmt = $conn->prepare("UPDATE portfolio SET title=?, description=?, project_link=? WHERE id=? AND user_id=?");
                $stmt->bind_param("sssii", $title, $description, $link, $itemId, $uid);
            }
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Portfolio item updated.');
        } else {
            $stmt = $conn->prepare("INSERT INTO portfolio (user_id, title, description, image, project_link) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("issss", $uid, $title, $description, $image, $link);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Portfolio item added.');
        }
        redirect('/freelancer-marketplace/user/portfolio.php');
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    verify_csrf($_GET['csrf'] ?? '');
    $delId = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM portfolio WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $delId, $uid);
    $stmt->execute();
    $stmt->close();
    set_flash('success', 'Portfolio item deleted.');
    redirect('/freelancer-marketplace/user/portfolio.php');
}

// Handle edit-load
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM portfolio WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $editId, $uid);
    $stmt->execute();
    $editItem = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$stmt = $conn->prepare("SELECT * FROM portfolio WHERE user_id=? ORDER BY created_at DESC");
$stmt->bind_param("i", $uid);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = "My Portfolio";
include __DIR__ . '/../includes/header.php';
?>

<h2>My Portfolio</h2>

<div class="form-box wide">
  <h3><?= $editItem ? 'Edit Portfolio Item' : 'Add Portfolio Item' ?></h3>
  <form method="POST" enctype="multipart/form-data" class="validate-form" novalidate>
    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="item_id" value="<?= $editItem['id'] ?? 0 ?>">

    <label>Project Title</label>
    <input type="text" name="title" required value="<?= clean($editItem['title'] ?? '') ?>">
    <?php if (!empty($errors['title'])): ?><span class="error-text"><?= $errors['title'] ?></span><?php endif; ?>

    <label>Description</label>
    <textarea name="description"><?= clean($editItem['description'] ?? '') ?></textarea>

    <label>Project Link (optional)</label>
    <input type="text" name="project_link" value="<?= clean($editItem['project_link'] ?? '') ?>" placeholder="https://...">

    <label>Image</label>
    <input type="file" name="image" accept="image/*">
    <?php if (!empty($errors['image'])): ?><span class="error-text"><?= $errors['image'] ?></span><?php endif; ?>

    <button type="submit" class="btn btn-primary" style="margin-top:16px;"><?= $editItem ? 'Update Item' : 'Add Item' ?></button>
    <?php if ($editItem): ?><a href="portfolio.php" class="btn btn-outline" style="margin-top:16px;">Cancel</a><?php endif; ?>
  </form>
</div>

<div class="grid grid-3">
  <?php foreach ($items as $item): ?>
    <div class="card portfolio-card">
      <?php if ($item['image']): ?>
        <img src="/freelancer-marketplace/uploads/portfolio/<?= clean($item['image']) ?>" style="width:100%;height:140px;object-fit:cover;border-radius:8px;margin-bottom:10px;">
      <?php else: ?>
        <div class="portfolio-placeholder">🎨</div>
      <?php endif; ?>
      <h3><?= clean($item['title']) ?></h3>
      <p style="font-size:.88rem;"><?= clean($item['description']) ?></p>
      <?php if ($item['project_link']): ?>
        <a href="<?= clean($item['project_link']) ?>" target="_blank" style="font-size:.85rem;color:var(--primary);">View Project →</a>
      <?php endif; ?>
      <div style="margin-top:10px;display:flex;gap:8px;">
        <a class="btn btn-outline btn-sm" href="?edit=<?= $item['id'] ?>">Edit</a>
        <a class="btn btn-danger btn-sm confirm-delete" href="?delete=<?= $item['id'] ?>&csrf=<?= csrf_token() ?>">Delete</a>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
