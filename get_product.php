<?php
require_once __DIR__ . '/includes/config.php';
if (!isset($_SESSION['user_id'])) { exit(); }
if (!isset($_GET['query']) || strlen(trim($_GET['query'])) < 2) { exit(); }

$query = trim($_GET['query']);
$stmt = $conn->prepare("SELECT p.*, IFNULL(SUM(b.quantity_remaining), 0) as stock FROM products p LEFT JOIN batches b ON p.id = b.product_id WHERE p.sku LIKE ? OR p.name LIKE ? GROUP BY p.id ORDER BY p.name ASC LIMIT 15");
$like = "%{$query}%"; $stmt->bind_param("ss", $like, $like); $stmt->execute(); $result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $stockClass = $row['stock'] <= $row['low_stock_limit'] ? 'color:#dc2626;font-weight:600' : '';
    $img = $row['photo'] ? "<img src='uploads/".h($row['photo'])."' style='width:40px;height:40px;border-radius:6px;object-fit:cover;margin-right:10px'>" : "<i class='fa fa-image' style='font-size:24px;color:#d1d5db;margin-right:10px;width:40px;text-align:center'></i>";
    
    echo '<div class="item" data-id="' . $row['id'] . '" data-unit="' . h($row['unit']) . '" data-price="' . $row['selling_price'] . '" style="padding:10px 14px;cursor:pointer;border-bottom:1px solid #f3f4f6;display:flex;align-items:center;justify-content:space-between">
        <div style="display:flex;align-items:center">' . $img . '<div><strong>' . h($row['name']) . '</strong><br><small style="color:#6b7280">' . h($row['sku']) . ' | Stock: <span style="' . $stockClass . '">' . $row['stock'] . ' ' . h($row['unit']) . '</span></small></div></div>
        <strong style="color:#1f2937">Rs. ' . number_format($row['selling_price']) . '</strong>
    </div>';
}