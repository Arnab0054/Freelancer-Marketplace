<?php
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$ratings = $conn->query("SELECT ratings.*, jobs.title, f.name AS freelancer_name, c.name AS client_name
                          FROM ratings
                          JOIN jobs ON ratings.job_id = jobs.id
                          JOIN users f ON ratings.freelancer_id = f.id
                          JOIN users c ON ratings.client_id = c.id
                          ORDER BY ratings.created_at DESC")->fetch_all(MYSQLI_ASSOC);

$pageTitle = "All Ratings";
include __DIR__ . '/../includes/header.php';
?>

<h2>All Ratings & Reviews</h2>

<div class="table-wrap card">
<table>
  <tr><th>Job</th><th>Freelancer</th><th>Client</th><th>Rating</th><th>Review</th><th>Date</th></tr>
  <?php if (empty($ratings)): ?><tr><td colspan="6" style="text-align:center;color:var(--muted);">No ratings yet.</td></tr><?php endif; ?>
  <?php foreach ($ratings as $r): ?>
    <tr>
      <td><?= clean($r['title']) ?></td>
      <td><?= clean($r['freelancer_name']) ?></td>
      <td><?= clean($r['client_name']) ?></td>
      <td class="stars"><?= str_repeat('★', $r['rating']) . str_repeat('☆', 5-$r['rating']) ?></td>
      <td><?= clean($r['review'] ?: '—') ?></td>
      <td><?= date('M d, Y', strtotime($r['created_at'])) ?></td>
    </tr>
  <?php endforeach; ?>
</table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
