<?php
require_once __DIR__ . '/../includes/functions.php';
if (is_logged_in()) redirect('/freelancer-marketplace/dashboard.php');

$errors = [];
$name = $email = $phone = '';
$type = ($_GET['type'] ?? $_POST['type'] ?? '') === 'freelancer' ? 'freelancer' : 'client';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? '');

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $company = trim($_POST['company'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $skills = trim($_POST['skills'] ?? '');

    if ($name === '' || strlen($name) < 3) $errors['name'] = 'Name must be at least 3 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email address.';
    if (strlen($password) < 6) $errors['password'] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors['confirm_password'] = 'Passwords do not match.';

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors['email'] = 'This email is already registered.';
        }
        $stmt->close();
    }

    if (empty($errors)) {
        $bio = $type === 'client' && $company !== '' ? "Company: $company" : ($type === 'freelancer' && $title !== '' ? $title : '');
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (name, email, password, phone, role, bio, skills) VALUES (?, ?, ?, ?, 'user', ?, ?)");
        $stmt->bind_param("ssssss", $name, $email, $hashed, $phone, $bio, $skills);
        if ($stmt->execute()) {
            $stmt->close();
            set_flash('success', 'Registration successful! Please log in.');
            redirect('/freelancer-marketplace/auth/login.php');
        } else {
            $errors['general'] = 'Something went wrong. Please try again.';
        }
    }
}

$pageTitle = "Register";
include __DIR__ . '/../includes/header.php';

$isClient = $type === 'client';
?>

<div class="container page">
  <div class="auth-shell form-box">
    <h2 style="margin-bottom:4px;">Create your account</h2>
    <p style="color:var(--muted);font-size:.88rem;margin-bottom:18px;"><?= $isClient ? "Sign up to post jobs and hire freelancers." : "Sign up to find work and apply to jobs." ?></p>

    <div class="role-switch">
      <a href="?type=client" class="role-opt <?= $isClient ? 'active' : '' ?>">
        <i class="fa-solid fa-briefcase"></i><b>Client</b><small>I'm hiring talent</small>
      </a>
      <a href="?type=freelancer" class="role-opt <?= !$isClient ? 'active' : '' ?>">
        <i class="fa-solid fa-laptop-code"></i><b>Freelancer</b><small>I'm looking for work</small>
      </a>
    </div>

    <?php if (!empty($errors['general'])): ?><div class="alert alert-danger"><?= clean($errors['general']) ?></div><?php endif; ?>

    <form method="POST" class="validate-form" novalidate>
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="type" value="<?= $type ?>">

      <label>Full Name</label>
      <input type="text" name="name" required value="<?= clean($name) ?>">
      <?php if (!empty($errors['name'])): ?><span class="error-text"><?= $errors['name'] ?></span><?php endif; ?>

      <?php if ($isClient): ?>
        <label>Company / business name <span class="muted">(optional)</span></label>
        <input type="text" name="company" placeholder="e.g. Nova Digital Ltd.">
      <?php endif; ?>

      <label>Email</label>
      <input type="email" name="email" required value="<?= clean($email) ?>">
      <?php if (!empty($errors['email'])): ?><span class="error-text"><?= $errors['email'] ?></span><?php endif; ?>

      <label>Phone (optional)</label>
      <input type="text" name="phone" value="<?= clean($phone) ?>">

      <label>Password</label>
      <input type="password" name="password" required data-minlen="6">
      <?php if (!empty($errors['password'])): ?><span class="error-text"><?= $errors['password'] ?></span><?php endif; ?>

      <label>Confirm Password</label>
      <input type="password" name="confirm_password" required data-match="password">
      <?php if (!empty($errors['confirm_password'])): ?><span class="error-text"><?= $errors['confirm_password'] ?></span><?php endif; ?>

      <?php if (!$isClient): ?>
        <label>Professional title <span class="muted">(optional)</span></label>
        <input type="text" name="title" placeholder="e.g. WordPress Developer">

        <label>Skills (comma separated)</label>
        <input type="text" name="skills" placeholder="e.g. Web Design, WordPress">
      <?php endif; ?>

      <button type="submit" class="btn btn-primary btn-block" style="margin-top:16px;">Create <?= $isClient ? 'client' : 'freelancer' ?> account</button>
    </form>

    <p style="margin-top:14px;font-size:.88rem;">Already have an account? <a href="login.php?type=<?= $type ?>" style="color:var(--primary);font-weight:700;">Login</a></p>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
