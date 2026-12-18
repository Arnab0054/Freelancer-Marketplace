<?php
require_once __DIR__ . '/../includes/functions.php';
if (is_logged_in()) redirect('/freelancer-marketplace/dashboard.php');

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($_POST['csrf_token'] ?? '');

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email.';
    if ($password === '') $errors['password'] = 'Password is required.';

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id, name, password, role, status, is_trusted FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user || !password_verify($password, $user['password'])) {
            $errors['general'] = 'Incorrect email or password.';
        } elseif ($user['status'] === 'banned') {
            $errors['general'] = 'Your account has been suspended. Contact admin.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['is_trusted'] = $user['is_trusted'];
            redirect('/freelancer-marketplace/dashboard.php');
        }
    }
}

$pageTitle = "Login";
include __DIR__ . '/../includes/header.php';

$type = ($_GET['type'] ?? '') === 'freelancer' ? 'freelancer' : 'client';
$isClient = $type === 'client';
?>

<div class="container page">
  <div class="auth-shell form-box">
    <h2 style="margin-bottom:4px;">Welcome back</h2>
    <p style="color:var(--muted);font-size:.88rem;margin-bottom:18px;">Log in to your WorkNest account.</p>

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

      <label>Email</label>
      <input type="email" name="email" required value="<?= clean($email) ?>">
      <?php if (!empty($errors['email'])): ?><span class="error-text"><?= $errors['email'] ?></span><?php endif; ?>

      <label>Password</label>
      <input type="password" name="password" required>
      <?php if (!empty($errors['password'])): ?><span class="error-text"><?= $errors['password'] ?></span><?php endif; ?>

      <button type="submit" class="btn btn-primary btn-block" style="margin-top:16px;">Log in as <?= $isClient ? 'Client' : 'Freelancer' ?></button>
    </form>

    <p style="margin-top:14px;font-size:.88rem;">No account? <a href="register.php?type=<?= $type ?>" style="color:var(--primary);font-weight:700;">Register here</a></p>
    <div class="auth-info-chip">🔑 Admin demo: admin@fm.com / Admin@123 (run setup_admin.php once)</div>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
