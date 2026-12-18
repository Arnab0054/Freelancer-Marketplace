<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

// Ban / Unban / Delete actions
if (isset($_GET['action'], $_GET['id'])) {
    verify_csrf($_GET['csrf'] ?? '');
    $targetId = (int)$_GET['id'];
    $action = $_GET['action'];

    if ($targetId === current_user_id()) {
        set_flash('danger', 'You cannot perform this action on your own account.');
        redirect('/freelancer-marketplace/admin/manage_users.php');
    }

    if ($action === 'ban') {
        $stmt = $conn->prepare("UPDATE users SET status='banned' WHERE id=? AND role='user'");
        $stmt->bind_param("i", $targetId); $stmt->execute(); $stmt->close();
        set_flash('success', 'User banned.');
    } elseif ($action === 'unban') {
        $stmt = $conn->prepare("UPDATE users SET status='active' WHERE id=? AND role='user'");
        $stmt->bind_param("i", $targetId); $stmt->execute(); $stmt->close();
        set_flash('success', 'User unbanned.');
    } elseif ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM users WHERE id=? AND role='user'");
        $stmt->bind_param("i", $targetId); $stmt->execute(); $stmt->close();
        set_flash('success', 'User deleted.');
    }
    redirect('/freelancer-marketplace/admin/manage_users.php');
}

// Search / filter
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "SELECT users.*, 
        (SELECT COUNT(*) FROM jobs WHERE jobs.client_id = users.id) AS jobs_posted,
        (SELECT COUNT(*) FROM hires WHERE hires.freelancer_id = users.id AND hires.status='completed') AS jobs_completed
        FROM users WHERE role='user'";
$params = []; $types = '';

if ($search !== '') {
    $sql .= " AND (name LIKE ? OR email LIKE ?)";
    $like = "%$search%";
    $params[] = $like; $params[] = $like; $types .= 'ss';
}
if ($statusFilter !== '') {
    $sql .= " AND status = ?";
    $params[] = $statusFilter; $types .= 's';
}
$sql .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
if ($types !== '') $stmt->bind_param($types, ...$params);
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = "Manage Users";
include __DIR__ . '/../includes/header.php';
?>

<h2>Manage Users</h2>

<form method="GET" class="filter-bar card">
  <div class="field">
    <label>Search</label>
    <input type="text" name="search" placeholder="Name or email..." value="<?= clean($search) ?>">
  </div>
  <div class="field">
    <label>Status</label>
    <select name="status">
      <option value="">All</option>
      <option value="active" <?= $statusFilter==='active'?'selected':'' ?>>Active</option>
      <option value="banned" <?= $statusFilter==='banned'?'selected':'' ?>>Banned</option>
    </select>
  </div>
  <div class="field" style="flex:0;"><button class="btn btn-primary" type="submit">Filter</button></div>
</form>

<div class="table-wrap card">
<table>
  <tr><th>Name</th><th>Email</th><th>Jobs Posted</th><th>Jobs Completed</th><th>Badge</th><th>Status</th><th>Actions</th></tr>
  <?php foreach ($users as $u): ?>
    <tr>
      <td><?= clean($u['name']) ?></td>
      <td><?= clean($u['email']) ?></td>
      <td><?= $u['jobs_posted'] ?></td>
      <td><?= $u['jobs_completed'] ?></td>
      <td><?= $u['is_trusted'] ? '<span class="badge-trusted">★ Trusted</span>' : '—' ?></td>
      <td><span class="status status-<?= $u['status'] ?>"><?= $u['status'] ?></span></td>
      <td>
        <?php if ($u['status'] === 'active'): ?>
          <a class="btn btn-outline btn-sm confirm-delete" href="?action=ban&id=<?= $u['id'] ?>&csrf=<?= csrf_token() ?>">Ban</a>
        <?php else: ?>
          <a class="btn btn-success btn-sm confirm-delete" href="?action=unban&id=<?= $u['id'] ?>&csrf=<?= csrf_token() ?>">Unban</a>
        <?php endif; ?>
        <a class="btn btn-danger btn-sm confirm-delete" href="?action=delete&id=<?= $u['id'] ?>&csrf=<?= csrf_token() ?>">Delete</a>
      </td>
    </tr>
  <?php endforeach; ?>
</table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
