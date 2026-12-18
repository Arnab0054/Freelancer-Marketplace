<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

if (!is_logged_in()) { http_response_code(401); echo json_encode([]); exit; }

$uid = current_user_id();
$otherId = (int)($_GET['with'] ?? 0);
$afterId = (int)($_GET['after'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM messages
                         WHERE ((sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?))
                         AND id > ? ORDER BY created_at ASC");
$stmt->bind_param("iiiii", $uid, $otherId, $otherId, $uid, $afterId);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (!empty($rows)) {
    $stmt = $conn->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?");
    $stmt->bind_param("ii", $otherId, $uid);
    $stmt->execute();
    $stmt->close();
}

$out = array_map(function ($m) use ($uid) {
    return [
        'id' => $m['id'],
        'mine' => $m['sender_id'] == $uid,
        'message' => htmlspecialchars($m['message'], ENT_QUOTES, 'UTF-8'),
        'time' => date('h:i A', strtotime($m['created_at'])),
    ];
}, $rows);

echo json_encode($out);
