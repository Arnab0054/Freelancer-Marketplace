<?php
require_once __DIR__ . '/functions.php';
$flash = get_flash();

$notifCount = 0;
$recentNotifs = [];
$msgCount = 0;
if (is_logged_in()) {
    $notifCount = unread_notification_count($conn, current_user_id());
    $stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $recentNotifs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    $msgCount = unread_message_count($conn, current_user_id());
}

// Current path, used only to highlight the active sidebar link
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
function nav_active($path, $currentPath) { return $path === $currentPath ? ' active' : ''; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($pageTitle) ? clean($pageTitle) . ' - Freelancer Marketplace' : 'Freelancer Marketplace' ?></title>
<link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>💼</text></svg>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/freelancer-marketplace/assets/css/style.css">
</head>
<body>
<script>
  // Apply saved theme before paint to avoid flash
  if (localStorage.getItem('theme') === 'dark') {
    document.documentElement.setAttribute('data-theme', 'dark');
  }
</script>

<div class="app-shell">
  <aside class="sidebar" id="sidebar">
    <a class="brand" href="/freelancer-marketplace/index.php">
      <span class="brand-badge">💼</span>
      <span class="brand-text">Freelancer<span class="accent">Marketplace</span></span>
    </a>

    <nav class="sidebar-nav" id="navLinks">
      <a href="/freelancer-marketplace/index.php" class="<?= nav_active('/freelancer-marketplace/index.php', $currentPath) ?>"><span class="nav-ic">🧭</span> Browse Jobs</a>
      <?php if (is_logged_in() && !is_admin()): ?>
        <a href="/freelancer-marketplace/dashboard.php" class="<?= nav_active('/freelancer-marketplace/dashboard.php', $currentPath) ?>"><span class="nav-ic">📊</span> Dashboard</a>
        <a href="/freelancer-marketplace/user/post_job.php" class="<?= nav_active('/freelancer-marketplace/user/post_job.php', $currentPath) ?>"><span class="nav-ic">➕</span> Post a Job</a>
        <a href="/freelancer-marketplace/user/my_applications.php" class="<?= nav_active('/freelancer-marketplace/user/my_applications.php', $currentPath) ?>"><span class="nav-ic">📨</span> My Applications</a>
        <a href="/freelancer-marketplace/user/saved_jobs.php" class="<?= nav_active('/freelancer-marketplace/user/saved_jobs.php', $currentPath) ?>"><span class="nav-ic">♥</span> Saved</a>
        <a href="/freelancer-marketplace/user/portfolio.php" class="<?= nav_active('/freelancer-marketplace/user/portfolio.php', $currentPath) ?>"><span class="nav-ic">🖼️</span> Portfolio</a>
      <?php endif; ?>
      <?php if (is_admin()): ?>
        <a href="/freelancer-marketplace/admin/dashboard.php" class="<?= nav_active('/freelancer-marketplace/admin/dashboard.php', $currentPath) ?>"><span class="nav-ic">🛠️</span> Admin Panel</a>
      <?php endif; ?>

      <?php if (!is_logged_in()): ?>
        <a href="/freelancer-marketplace/auth/login.php" class="<?= nav_active('/freelancer-marketplace/auth/login.php', $currentPath) ?>"><span class="nav-ic">🔑</span> Login</a>
        <a href="/freelancer-marketplace/auth/register.php" class="btn-primary-nav">Register</a>
      <?php endif; ?>
    </nav>
  </aside>

  <div class="main-col">
    <header class="topbar">
      <button class="hamburger" id="hamburger">☰</button>
      <div class="topbar-right">
        <button id="themeToggle" class="icon-btn" title="Toggle dark mode">🌙</button>

        <?php if (is_logged_in()): ?>
          <div class="notif-wrap">
            <button id="notifBtn" class="icon-btn">🔔
              <?php if ($notifCount > 0): ?><span class="badge-dot"><?= $notifCount ?></span><?php endif; ?>
            </button>
            <div class="notif-dropdown" id="notifDropdown">
              <div class="notif-header">Notifications</div>
              <?php if (empty($recentNotifs)): ?>
                <div class="notif-empty">No notifications yet.</div>
              <?php else: ?>
                <?php foreach ($recentNotifs as $n): ?>
                  <a class="notif-item <?= $n['is_read'] ? '' : 'unread' ?>" href="<?= clean($n['link']) ?>">
                    <?= clean($n['message']) ?>
                    <div class="notif-time"><?= date('M d, h:i A', strtotime($n['created_at'])) ?></div>
                  </a>
                <?php endforeach; ?>
              <?php endif; ?>
              <a class="notif-viewall" href="/freelancer-marketplace/user/notifications.php">View all</a>
            </div>
          </div>

          <div class="user-wrap">
            <button id="userMenuBtn" class="user-trigger">
              👤 <?= clean($_SESSION['name']) ?>
              <?php if (!empty($_SESSION['is_trusted'])): ?><span class="badge-trusted" title="Trusted Freelancer">★</span><?php endif; ?>
            </button>
            <div class="user-dropdown" id="userDropdown">
              <a href="/freelancer-marketplace/user/profile.php" class="user-menu-item">👤 My Profile</a>
              <?php if (!is_admin()): ?>
                <a href="/freelancer-marketplace/user/messages.php" class="user-menu-item">✉️ Messages
                  <?php if ($msgCount > 0): ?><span class="badge-dot" style="position:static;margin-left:auto;"><?= $msgCount ?></span><?php endif; ?>
                </a>
              <?php endif; ?>
              <a href="/freelancer-marketplace/auth/logout.php" class="user-menu-item btn-logout">🚪 Logout</a>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </header>

    <div id="toastContainer" class="toast-container"></div>

    <main class="container">
    <?php if ($flash): ?>
      <div class="alert alert-<?= clean($flash['type']) ?>" data-toast="1"><?= clean($flash['message']) ?></div>
    <?php endif; ?>
