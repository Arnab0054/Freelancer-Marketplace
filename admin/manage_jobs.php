<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if (isset($_GET['action'], $_GET['id'])) {
    verify_csrf($_GET['csrf'] ?? '');
    $jobId = (int)$_GET['id'];
    $action = $_GET['action'];

    if ($action === 'close') {
        $stmt = $conn->prepare("UPDATE jobs SET status='closed' WHERE id=? AND status='open'");
        $stmt->bind_param("i", $jobId); $stmt->execute(); $stmt->close();
        set_flash('success', 'Job closed.');
    } elseif ($action === 'feature') {
        $stmt = $conn->prepare("UPDATE jobs SET is_featured = NOT is_featured WHERE id=?");
        $stmt->bind_param("i", $jobId); $stmt->execute(); $stmt->close();
        set_flash('success', 'Featured status updated.');
    } elseif ($action === 'delete') {
        $stmt = $conn->prepare("DELETE FROM jobs WHERE id=?");
        $stmt->bind_param("i", $jobId); $stmt->execute(); $stmt->close();
        set_flash('success', 'Job deleted.');
    }
    redirect('/freelancer-marketplace/admin/manage_jobs.php');
}

$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$sql = "SELECT jobs.*, users.name AS client_name FROM jobs JOIN users ON jobs.client_id = users.id WHERE 1=1";
$params = []; $types = '';
if ($search !== '') {
    $sql .= " AND jobs.title LIKE ?";
    $params[] = "%$search%"; $types .= 's';
}
if ($statusFilter !== '') {
    $sql .= " AND jobs.status = ?";
    $params[] = $statusFilter; $types .= 's';
}
$sql .= " ORDER BY jobs.created_at DESC";

$stmt = $conn->prepare($sql);
if ($types !== '') $stmt->bind_param($types, ...$params);
$stmt->execute();
$jobs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$pageTitle = "Manage Jobs";
include __DIR__ . '/../includes/header.php';
?>

<h2>Manage Jobs</h2>

<form method="GET" class="filter-bar card">
  <div class="field"><label>Search Title</label><input type="text" name="search" value="<?= clean($search) ?>"></div>
  <div class="field">
    <label>Status</label>
    <select name="status">
      <option value="">All</option>
      <?php foreach (['open','hired','completed','closed'] as $s): ?>
        <option value="<?= $s ?>" <?= $statusFilter===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field" style="flex:0;"><button class="btn btn-primary" type="submit">Filter</button></div>
</form>

<div class="table-wrap card">
<table>
  <tr><th>Title</th><th>Client</th><th>Category</th><th>Budget</th><th>Status</th><th>Posted</th><th>Actions</th></tr>
  <?php foreach ($jobs as $j): ?>
    <tr>
      <td><?= clean($j['title']) ?> <?= $j['is_urgent'] ? '<span class="badge-urgent">🔥</span>' : '' ?> <?= $j['is_featured'] ? '<span class="badge-featured">⭐</span>' : '' ?></td>
      <td><?= clean($j['client_name']) ?></td>
      <td><?= clean($j['category']) ?></td>
      <td>৳<?= number_format($j['budget'],2) ?></td>
      <td><span class="status status-<?= $j['status'] ?>"><?= $j['status'] ?></span></td>
      <td><?= date('M d, Y', strtotime($j['created_at'])) ?></td>
      <td>
        <a class="btn btn-outline btn-sm" href="?action=feature&id=<?= $j['id'] ?>&csrf=<?= csrf_token() ?>"><?= $j['is_featured'] ? 'Unfeature' : '⭐ Feature' ?></a>
        <?php if ($j['status'] === 'open'): ?>
          <a class="btn btn-outline btn-sm confirm-delete" href="?action=close&id=<?= $j['id'] ?>&csrf=<?= csrf_token() ?>">Close</a>
        <?php endif; ?>
        <a class="btn btn-danger btn-sm confirm-delete" href="?action=delete&id=<?= $j['id'] ?>&csrf=<?= csrf_token() ?>">Delete</a>
      </td>
    </tr>
  <?php endforeach; ?>
</table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
