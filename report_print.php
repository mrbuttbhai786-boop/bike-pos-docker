<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
// Sales
$sStmt = $conn->prepare("SELECT COUNT(*) as bc, IFNULL(SUM(grand_total),0) as ts, IFNULL(SUM(total_cost),0) as tc, IFNULL(SUM(grand_total - total_cost),0) as prof FROM sales WHERE DATE(CONVERT_TZ(created_at,'+00:00','+05:00')) BETWEEN ? AND ?");
$sStmt->bind_param("ss", $from, $to); $sStmt->execute(); $sData = $sStmt->get_result()->fetch_assoc();
$todaySales = $conn->query("SELECT IFNULL(SUM(grand_total),0) as ts, COUNT(*) as bc FROM sales WHERE DATE(CONVERT_TZ(created_at,'+00:00','+05:00')) = CURDATE()")->fetch_assoc();
// Top Products
$topStmt = $conn->prepare("SELECT p.name, p.sku, p.category, p.unit, SUM(si.quantity) as sq, SUM(si.total) as rev FROM sale_items si JOIN products p ON si.product_id=p.id JOIN sales s ON si.sale_id=s.id WHERE DATE(CONVERT_TZ(s.created_at,'+00:00','+05:00')) BETWEEN ? AND ? GROUP BY si.product_id ORDER BY sq DESC LIMIT 10");
$topStmt->bind_param("ss", $from, $to); $topStmt->execute(); $topRes = $topStmt->get_result();
// Purchases
$pStmt = $conn->prepare("SELECT COUNT(*) as pc, IFNULL(SUM(b.quantity_total * b.purchase_price),0) as tp FROM batches b WHERE b.purchase_date BETWEEN ? AND ?");
$pStmt->bind_param("ss", $from, $to); $pStmt->execute(); $pData = $pStmt->get_result()->fetch_assoc();
// Damage
$dStmt = $conn->prepare("SELECT COUNT(*) as dc, IFNULL(SUM(d.quantity * d.purchase_price),0) as tl FROM damage_items d WHERE DATE(CONVERT_TZ(d.created_at,'+00:00','+05:00')) BETWEEN ? AND ?");
$dStmt->bind_param("ss", $from, $to); $dStmt->execute(); $dData = $dStmt->get_result()->fetch_assoc();
// Expenses
$eStmt = $conn->prepare("SELECT COUNT(*) as ec, IFNULL(SUM(amount),0) as te FROM expenses WHERE expense_date BETWEEN ? AND ?");
$eStmt->bind_param("ss", $from, $to); $eStmt->execute(); $eData = $eStmt->get_result()->fetch_assoc();
// Inventory Value
$invVal = $conn->query("SELECT IFNULL(SUM(b.quantity_remaining * b.purchase_price), 0) as total, COUNT(DISTINCT b.product_id) as unique_products FROM batches b WHERE b.quantity_remaining > 0")->fetch_assoc();
// Purchase Payable
$ppOut = $conn->query("SELECT IFNULL(SUM(total_amount - paid_amount), 0) as outstanding, COUNT(*) as cnt FROM purchases WHERE payment_status != 'paid'")->fetch_assoc();
// Total Products
$totalProds = $conn->query("SELECT COUNT(*) as c FROM products WHERE status='active'")->fetch_assoc()['c'];
// Category-wise sales
$catSalesStmt = $conn->prepare("SELECT p.category, IFNULL(SUM(si.total),0) as total, SUM(si.quantity) as qty FROM sale_items si JOIN products p ON si.product_id=p.id JOIN sales s ON si.sale_id=s.id WHERE DATE(CONVERT_TZ(s.created_at,'+00:00','+05:00')) BETWEEN ? AND ? AND p.category IS NOT NULL AND p.category != '' GROUP BY p.category ORDER BY total DESC");
$catSalesStmt->bind_param("ss", $from, $to); $catSalesStmt->execute(); $catSalesRes = $catSalesStmt->get_result();
// Expense Breakdown
$eCatStmt = $conn->prepare("SELECT category, IFNULL(SUM(amount),0) as total FROM expenses WHERE expense_date BETWEEN ? AND ? GROUP BY category ORDER BY total DESC");
$eCatStmt->bind_param("ss", $from, $to); $eCatStmt->execute(); $eCatRes = $eCatStmt->get_result();
// Dukandar Outstanding
$dkOut = $conn->query("SELECT IFNULL(SUM(s.grand_total), 0) as total, COUNT(s.id) as bill_count, COUNT(DISTINCT s.shopkeeper_id) as dk_count FROM sales s WHERE s.shopkeeper_id IS NOT NULL AND s.shopkeeper_settled = 0")->fetch_assoc();
// Today's detailed bills
$todayBills = $conn->query("SELECT bill_no, customer_name, customer_phone, grand_total, created_at FROM sales WHERE DATE(CONVERT_TZ(created_at,'+00:00','+05:00')) = CURDATE() ORDER BY created_at DESC LIMIT 20");
// All active products
$allProducts = $conn->query("SELECT p.sku, p.name, p.category, p.brand, p.unit, p.selling_price, IFNULL(SUM(b.quantity_remaining),0) as stock, p.low_stock_limit FROM products p LEFT JOIN batches b ON p.id=b.product_id WHERE p.status='active' GROUP BY p.id ORDER BY p.category, p.name ASC");
$grossProfit = $sData['prof'] ?? 0;
$damageLoss = $dData['tl'] ?? 0;
$totalExpenses = $eData['te'] ?? 0;
$netProfit = $grossProfit - $damageLoss - $totalExpenses;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Daily Report - AM BIKE PARTS</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:Arial,sans-serif;font-size:13px;color:#000;padding:15px;max-width:800px;margin:0 auto;line-height:1.5}
h1{text-align:center;font-size:22px;margin-bottom:2px;text-transform:uppercase}
h2{text-align:center;font-size:14px;color:#555;margin-bottom:10px}
h3{font-size:15px;margin:15px 0 8px;border-bottom:2px solid #000;padding-bottom:4px}
.shop-info{text-align:center;font-size:11px;margin-bottom:12px;line-height:1.4}
table{width:100%;border-collapse:collapse;margin:8px 0}
th{background:#eee;padding:6px 8px;font-size:11px;text-align:left;border:1px solid #999}
td{padding:5px 8px;font-size:11px;border:1px solid #ccc}
.r{text-align:right}
.bold{font-weight:700}
.green{color:#16a34a}
.red{color:#dc2626}
.amber{color:#d97706}
.summary-box{display:flex;flex-wrap:wrap;gap:10px;margin:10px 0}
.summary-item{flex:1;min-width:150px;border:2px solid #000;padding:10px;text-align:center;border-radius:4px}
.summary-item .val{font-size:20px;font-weight:900}
.summary-item .lbl{font-size:10px;color:#555;text-transform:uppercase}
.footer{text-align:center;font-size:10px;margin-top:15px;color:#888}
.watermark{position:fixed;top:50%;left:50%;transform:translate(-50%,-50%) rotate(-30deg);font-size:60px;color:rgba(0,0,0,0.03);pointer-events:none;font-weight:900;white-space:nowrap;z-index:-1}
@media print{
body{padding:5mm;font-size:11px}
h1{font-size:18px}h2{font-size:12px}h3{font-size:13px}
th,td{padding:3px 5px;font-size:10px}
.watermark{font-size:50px}
}
</style>
</head>
<body>
<div class="watermark">AM BIKE PARTS</div>
<h1>AM BUTT AUTO</h1>
<h2>Daily Summary Report</h2>
<div class="shop-info">FSD, Mansoorabad, Rozapark Main Road | 📞 0328-9921616 / 0325-9921616</div>
<div class="shop-info">Report Date: <?php echo date('d-M-Y h:i A'); ?> | Period: <?php echo date('d-M-Y', strtotime($from)); ?> to <?php echo date('d-M-Y', strtotime($to)); ?></div>
<h3>📊 Quick Summary</h3>
<div class="summary-box">
    <div class="summary-item"><div class="lbl">Today's Sales</div><div class="val green">Rs. <?php echo number_format($todaySales['ts']??0); ?></div><div style="font-size:9px"><?php echo $todaySales['bc']??0;?> bills</div></div>
    <div class="summary-item"><div class="lbl">Gross Profit</div><div class="val green">Rs. <?php echo number_format($grossProfit); ?></div></div>
    <div class="summary-item"><div class="lbl">Total Expenses</div><div class="val red">Rs. <?php echo number_format($totalExpenses); ?></div></div>
    <div class="summary-item"><div class="lbl">NET PROFIT</div><div class="val <?php echo $netProfit>=0?'green':'red';?>">Rs. <?php echo number_format($netProfit); ?></div></div>
    <div class="summary-item"><div class="lbl">Inventory Value</div><div class="val amber">Rs. <?php echo number_format($invVal['total']??0); ?></div><div style="font-size:9px"><?php echo $invVal['unique_products']??0;?> products</div></div>
    <div class="summary-item"><div class="lbl">Purchase Payable</div><div class="val red">Rs. <?php echo number_format($ppOut['outstanding']??0); ?></div><div style="font-size:9px"><?php echo $ppOut['cnt']??0;?> pending</div></div>
    <div class="summary-item"><div class="lbl">Dukandar Outstanding</div><div class="val red">Rs. <?php echo number_format($dkOut['total']??0); ?></div><div style="font-size:9px"><?php echo $dkOut['dk_count']??0;?> dukandars</div></div>
    <div class="summary-item"><div class="lbl">Active Products</div><div class="val"><?php echo $totalProds; ?></div></div>
</div>
<h3>🧾 Today's Bills (Last 20)</h3>
<?php if($todayBills->num_rows > 0): ?>
<table>
<thead><tr><th>Bill No</th><th>Time</th><th>Customer</th><th>Amount</th></tr></thead>
<tbody>
<?php while($b = $todayBills->fetch_assoc()): ?>
<tr><td style="font-family:monospace;font-size:10px"><?php echo h($b['bill_no']);?></td><td><?php echo date('h:i A', strtotime($b['created_at']));?></td><td><?php echo h($b['customer_name']?:'-');?></td><td class="r bold">Rs. <?php echo number_format($b['grand_total']);?></td></tr>
<?php endwhile; ?>
</tbody>
</table>
<?php else: ?><p style="color:#888;text-align:center">No bills today</p><?php endif; ?>
<h3>🏆 Top Selling Products</h3>
<?php if($topRes->num_rows > 0): ?>
<table>
<thead><tr><th>Product</th><th>Category</th><th class="r">Sold Qty</th><th class="r">Revenue</th></tr></thead>
<tbody>
<?php while($row = $topRes->fetch_assoc()): ?>
<tr><td><strong><?php echo h($row['name']);?></strong></td><td><?php echo h($row['category']??'-');?></td><td class="r"><?php echo number_format($row['sq'],2);?></td><td class="r bold">Rs. <?php echo number_format($row['rev']);?></td></tr>
<?php endwhile; ?>
</tbody>
</table>
<?php else: ?><p style="color:#888;text-align:center">No sales data</p><?php endif; ?>
<h3>📦 Category-Wise Sales</h3>
<?php if($catSalesRes->num_rows > 0): ?>
<table>
<thead><tr><th>Category</th><th class="r">Qty Sold</th><th class="r">Revenue</th></tr></thead>
<tbody>
<?php while($row = $catSalesRes->fetch_assoc()): ?>
<tr><td><strong><?php echo h($row['category']);?></strong></td><td class="r"><?php echo number_format($row['qty'],2);?></td><td class="r bold">Rs. <?php echo number_format($row['total']);?></td></tr>
<?php endwhile; ?>
</tbody>
</table>
<?php else: ?><p style="color:#888;text-align:center">No data</p><?php endif; ?>
<h3>💸 Expense Breakdown</h3>
<?php if($eCatRes->num_rows > 0): ?>
<table>
<thead><tr><th>Category</th><th class="r">Amount</th></tr></thead>
<tbody>
<?php while($row = $eCatRes->fetch_assoc()): ?>
<tr><td><strong><?php echo h($row['category']);?></strong></td><td class="r bold">Rs. <?php echo number_format($row['total']);?></td></tr>
<?php endwhile; ?>
</tbody>
</table>
<?php else: ?><p style="color:#888;text-align:center">No expenses</p><?php endif; ?>
<h3>📦 All Active Products</h3>
<?php if($allProducts->num_rows > 0): ?>
<table>
<thead><tr><th>SKU</th><th>Product</th><th>Category</th><th class="r">Stock</th><th class="r">Price</th></tr></thead>
<tbody>
<?php while($p = $allProducts->fetch_assoc()): $isLow = $p['stock'] <= $p['low_stock_limit']; ?>
<tr>
    <td style="font-family:monospace;font-size:10px"><?php echo h($p['sku']);?></td>
    <td><?php echo h($p['name']);?></td>
    <td><?php echo h($p['category']??'-');?></td>
    <td class="r <?php echo $isLow?'red bold':'';?>"><?php echo number_format($p['stock'],2);?></td>
    <td class="r">Rs. <?php echo number_format($p['selling_price']);?></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
<?php else: ?><p style="color:#888;text-align:center">No products</p><?php endif; ?>
<div class="footer">Generated by AM BIKE PARTS POS | <?php echo date('d-M-Y h:i A'); ?> | This is an auto-generated report</div>
<script>
window.onload = function() {
    // Auto-print prompt after 1 second
    setTimeout(function() {
        if(confirm("Print this report? Click OK to print or Cancel to view.")) {
            window.print();
        }
    }, 500);
};
</script>
</body>
</html>