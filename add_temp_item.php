<?php
require_once __DIR__ . '/includes/config.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
if (!isset($_SESSION['purchase_cart'])) { $_SESSION['purchase_cart'] = []; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = intval($_POST['product_id'] ?? 0); $qty = floatval($_POST['qty'] ?? 0); $price = floatval($_POST['price'] ?? 0);
    $unit = trim($_POST['unit'] ?? 'pcs'); $supplier = trim($_POST['supplier'] ?? ''); $date = trim($_POST['date'] ?? '');
    if (!empty($supplier)) $_SESSION['supplier_name'] = $supplier;
    if (!empty($date)) $_SESSION['purchase_date'] = $date;
    if ($product_id > 0 && $qty > 0 && $price > 0) {
        $stmt = $conn->prepare("SELECT name FROM products WHERE id = ?"); $stmt->bind_param("i", $product_id); $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        if ($product) { $_SESSION['purchase_cart'][$product_id] = ['name'=>$product['name'],'qty'=>$qty,'price'=>$price,'unit'=>$unit]; echo "ok"; }
        else { echo "Product not found"; }
    } else { echo "Invalid data"; }
}