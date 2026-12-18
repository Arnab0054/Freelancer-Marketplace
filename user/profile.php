<?php
require_once __DIR__ . '/../includes/functions.php';
require_login();
$uid = current_user_id();

$stmt = $conn->prepare("SELECT * FROM users WHERE id=?");
$stmt->bind_param("i", $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? '');
    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'profile') {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $skills = trim($_POST['skills'] ?? '');

        if (strlen($name) < 3) $errors['name'] = 'Name must be at least 3 characters.';

        $profilePic = $user['profile_pic'];
        if (!empty($_FILES['profile_pic']['name'])) {
            $allowed = ['jpg','jpeg','png','gif'];
            $ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $errors['profile_pic'] = 'Only JPG, JPEG, PNG, GIF files are allowed.';
            } elseif ($_FILES['profile_pic']['size'] > 2 * 1024 * 1024) {
                $errors['profile_pic'] = 'Image must be smaller than 2MB.';
            } else {
                $newName = 'user_' . $uid . '_' . time() . '.' . $ext;
                $destination = __DIR__ . '/../uploads/profile/' . $newName;
                if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $destination)) {
                    $profilePic = $newName;
                } else {
                    $errors['profile_pic'] = 'Failed to upload image.';
                }
            }
        }

        if (empty($errors)) {
            $stmt = $conn->prepare("UPDATE users SET name=?, phone=?, bio=?, skills=?, profile_pic=? WHERE id=?");
            $stmt->bind_param("sssssi", $name, $phone, $bio, $skills, $profilePic, $uid);
            $stmt->execute();
            $stmt->close();
            $_SESSION['name'] = $name;
            set_flash('success', 'Profile updated successfully.');
            redirect('/freelancer-marketplace/user/profile.php');
        }
    }

    if ($formType === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_new_password'] ?? '';

        if (!password_verify($current, $user['password'])) {
            $errors['current_password'] = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $errors['new_password'] = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $errors['confirm_new_password'] = 'New passwords do not match.';
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $stmt->bind_param("si", $hashed, $uid);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Password changed successfully.');
            redirect('/freelancer-marketplace/user/profile.php');
        }
    }
}

$ratingInfo = avg_rating($conn, $uid);
$pageTitle = "My Profile";
include __DIR__ . '/../includes/header.php';
?>

<div class="grid grid-2">
  <div class="card profile-hero-card">
    <div class="profile-banner"></div>
    <div class="profile-body">
      <div class="profile-header-row">
        <img class="avatar" src="/freelancer-marketplace/uploads/profile/<?= clean($user['profile_pic']) ?>" onerror="this.src='/freelancer-marketplace/assets/img/default.png'">
        <div>
          <h3 style="margin:0;"><?= clean($user['name']) ?> <?= $user['is_trusted'] ? '<span class="badge-trusted">★</span>' : '' ?></h3>
          <?php if ($ratingInfo['total'] > 0): ?>
            <div class="stars"><?= str_repeat('★', round($ratingInfo['avg_r'])) . str_repeat('☆', 5 - round($ratingInfo['avg_r'])) ?></div>
            <span style="font-size:.8rem;color:var(--muted);"><?= round($ratingInfo['avg_r'],1) ?> (<?= $ratingInfo['total'] ?> reviews)</span>
          <?php else: ?>
            <span style="font-size:.8rem;color:var(--muted);">No ratings yet</span>
          <?php endif; ?>
        </div>
      </div>

      <h2 style="margin-top:22px;">Profile Information</h2>
    <form method="POST" enctype="multipart/form-data" class="validate-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="form_type" value="profile">

      <label>Full Name</label>
      <input type="text" name="name" required value="<?= clean($user['name']) ?>">
      <?php if (!empty($errors['name'])): ?><span class="error-text"><?= $errors['name'] ?></span><?php endif; ?>

      <label>Phone</label>
      <input type="text" name="phone" value="<?= clean($user['phone']) ?>">

      <label>Skills (comma-separated)</label>
      <input type="text" name="skills" value="<?= clean($user['skills']) ?>" placeholder="e.g. PHP, WordPress, UI Design">

      <label>Bio</label>
      <textarea name="bio" placeholder="Tell clients about yourself..."><?= clean($user['bio']) ?></textarea>

      <label>Profile Picture</label>
      <input type="file" name="profile_pic" accept="image/*">
      <?php if (!empty($errors['profile_pic'])): ?><span class="error-text"><?= $errors['profile_pic'] ?></span><?php endif; ?>

      <button type="submit" class="btn btn-primary" style="margin-top:16px;">Save Profile</button>
    </form>
    </div>
  </div>

  <div class="card">
    <h2>Change Password</h2>
    <form method="POST" class="validate-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="form_type" value="password">

      <label>Current Password</label>
      <input type="password" name="current_password" required>
      <?php if (!empty($errors['current_password'])): ?><span class="error-text"><?= $errors['current_password'] ?></span><?php endif; ?>

      <label>New Password</label>
      <input type="password" name="new_password" required data-minlen="6">
      <?php if (!empty($errors['new_password'])): ?><span class="error-text"><?= $errors['new_password'] ?></span><?php endif; ?>

      <label>Confirm New Password</label>
      <input type="password" name="confirm_new_password" required data-match="new_password">
      <?php if (!empty($errors['confirm_new_password'])): ?><span class="error-text"><?= $errors['confirm_new_password'] ?></span><?php endif; ?>

      <button type="submit" class="btn btn-primary" style="margin-top:16px;">Change Password</button>
    </form>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
