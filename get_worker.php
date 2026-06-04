<?php
require_once __DIR__ . '/includes/config.php';
if (!isset($_SESSION['user_id'])) { exit(); }
$q = trim($_GET['query'] ?? ''); $dk = intval($_GET['dk_id'] ?? 0);
if (empty($q) || $dk <= 0) { exit(); }
$stmt = $conn->prepare("SELECT * FROM shopkeeper_boys WHERE shopkeeper_id = ? AND name LIKE ? ORDER BY name ASC LIMIT 10");
$like = "%{$q}%"; $stmt->bind_param("is", $dk, $like); $stmt->execute(); $result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $img = $row['photo'] ? "<img src='uploads/".h($row['photo'])."'>" : "<i class='fa fa-user' style='font-size:20px;color:#9ca3af'></i>";
    echo "<div class='w-item' data-name='".h($row['name'])."' data-id='".$row['id']."'>$img <div><strong>".h($row['name'])."</strong><br><small>".h($row['phone']??'')."</small></div></div>";
}