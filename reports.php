<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();
requireRole(['admin']);

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

$sStmt = $conn->prepare("SELECT COUNT(*) as bc, IFNULL(SUM(grand_total),0) as ts, IFNULL(SUM(total_cost),0) as tc, IFNULL(SUM(grand_total - total_cost),0) as prof FROM sales WHERE DATE(CONVERT_TZ(created_at,'+00:00','+05:00')) BETWEEN ? AND ?");
$sStmt->bind_param("ss", $from, $to); $sStmt->execute(); $sData = $sStmt->get_result()->fetch_assoc();

$todaySales = $conn->query("SELECT IFNULL(SUM(grand_total),0) as ts, COUNT(*) as bc FROM sales WHERE DATE(CONVERT_TZ(created_at,'+00:00','+05:00')) = CURDATE()")->fetch_assoc();

$topStmt = $conn->prepare("SELECT p.name, p.sku, p.category, p.unit, SUM(si.quantity) as sq, SUM(si.total) as rev FROM sale_items si JOIN products p ON si.product_id=p.id JOIN sales s ON si.sale_id=s.id WHERE DATE(CONVERT_TZ(s.created_at,'+00:00','+05:00')) BETWEEN ? AND ? GROUP BY si.product_id ORDER BY sq DESC LIMIT 10");
$topStmt->bind_param("ss", $from, $to); $topStmt->execute(); $topRes = $topStmt->get_result();

$pStmt = $conn->prepare("SELECT COUNT(*) as pc, IFNULL(SUM(b.quantity_total * b.purchase_price),0) as tp FROM batches b WHERE b.purchase_date BETWEEN ? AND ?");
$pStmt->bind_param("ss", $from, $to); $pStmt->execute(); $pData = $pStmt->get_result()->fetch_assoc();

$dStmt = $conn->prepare("SELECT COUNT(*) as dc, IFNULL(SUM(d.quantity * d.purchase_price),0) as tl FROM damage_items d WHERE DATE(CONVERT_TZ(d.created_at,'+00:00','+05:00')) BETWEEN ? AND ?");
$dStmt->bind_param("ss", $from, $to); $dStmt->execute(); $dData = $dStmt->get_result()->fetch_assoc();

$eStmt = $conn->prepare("SELECT COUNT(*) as ec, IFNULL(SUM(amount),0) as te FROM expenses WHERE expense_date BETWEEN ? AND ?");
$eStmt->bind_param("ss", $from, $to); $eStmt->execute(); $eData = $eStmt->get_result()->fetch_assoc();

$invVal = $conn->query("SELECT IFNULL(SUM(b.quantity_remaining * b.purchase_price), 0) as total, COUNT(DISTINCT b.product_id) as unique_products FROM batches b WHERE b.quantity_remaining > 0")->fetch_assoc();

$ppOut = $conn->query("SELECT IFNULL(SUM(total_amount - paid_amount), 0) as outstanding, COUNT(*) as cnt FROM purchases WHERE payment_status != 'paid'")->fetch_assoc();

$totalProds = $conn->query("SELECT COUNT(*) as c FROM products WHERE status='active'")->fetch_assoc()['c'];

$catSalesStmt = $conn->prepare("SELECT p.category, IFNULL(SUM(si.total),0) as total, SUM(si.quantity) as qty FROM sale_items si JOIN products p ON si.product_id=p.id JOIN sales s ON si.sale_id=s.id WHERE DATE(CONVERT_TZ(s.created_at,'+00:00','+05:00')) BETWEEN ? AND ? AND p.category IS NOT NULL AND p.category != '' GROUP BY p.category ORDER BY total DESC");
$catSalesStmt->bind_param("ss", $from, $to); $catSalesStmt->execute(); $catSalesRes = $catSalesStmt->get_result();

$grossProfit = $sData['prof'] ?? 0;
$damageLoss = $dData['tl'] ?? 0;
$totalExpenses = $eData['te'] ?? 0;
$netProfit = $grossProfit - $damageLoss - $totalExpenses;

$eCatStmt = $conn->prepare("SELECT category, IFNULL(SUM(amount),0) as total FROM expenses WHERE expense_date BETWEEN ? AND ? GROUP BY category ORDER BY total DESC");
$eCatStmt->bind_param("ss", $from, $to); $eCatStmt->execute(); $eCatRes = $eCatStmt->get_result();

$today = date('Y-m-d');
$thisMonthStart = date('Y-m-01');
$lastMonthStart = date('Y-m-01', strtotime('-1 month'));
$lastMonthEnd = date('Y-m-t', strtotime('-1 month'));

$weekly_sales = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $dayName = date('D', strtotime("-$i days"));
    $stmt2 = $conn->prepare("SELECT IFNULL(SUM(grand_total),0) as total FROM sales WHERE DATE(CONVERT_TZ(created_at,'+00:00','+05:00')) = ?");
    $stmt2->bind_param("s", $day); $stmt2->execute();
    $val = $stmt2->get_result()->fetch_assoc()['total'] ?? 0;
    $weekly_sales[] = ['label' => $dayName, 'value' => (float)$val];
}
$chart_labels = json_encode(array_column($weekly_sales, 'label'));
$chart_data = json_encode(array_column($weekly_sales, 'value'));
?>
<!DOCTYPE html>
<html>
<head>
<title>Reports - AM BIKE PARTS</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<style>
body{margin:0;font-family:'Segoe UI',Arial;background:#f4f6f9}
.topbar{background:#1f2937;color:white;padding:14px 25px;display:flex;justify-content:space-between;align-items:center}
.topbar .logo{display:flex;align-items:center;gap:10px;font-size:18px;font-weight:700}.topbar .logo i{color:#f59e0b;font-size:22px}
.container{padding:25px;max-width:1300px;margin:0 auto}
.card{background:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08);margin-bottom:20px}.card h3{margin:0 0 15px;color:#1f2937}
input{padding:10px;border:2px solid #e5e7eb;border-radius:6px;font-size:14px}input:focus{outline:none;border-color:#f59e0b}
.btn{padding:10px 18px;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.btn-apply{background:#f59e0b;color:#1f2937}.btn-quick{padding:6px 14px;border-radius:20px;font-size:11px;font-weight:600;text-decoration:none;background:#e5e7eb;color:#4b5563;white-space:nowrap}
.btn-quick.active{background:#f59e0b;color:#1f2937}
.btn-print{background:#16a34a;color:white;padding:10px 18px;border-radius:8px;font-size:14px;font-weight:700;text-decoration:none;display:inline-flex;align-items:center;gap:6px;margin-bottom:15px}
.btn-print:hover{background:#15803d}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:15px;margin-bottom:20px}
.stat-card{padding:18px;border-radius:8px;border-left:4px solid}.stat-card .label{font-size:12px;color:#6b7280;margin:0}.stat-card .value{font-size:22px;font-weight:700;margin:5px 0 0}
.stat-green{background:#f0fdf4;border-color:#16a34a}.stat-green .value{color:#16a34a}
.stat-blue{background:#eff6ff;border-color:#3b82f6}.stat-blue .value{color:#3b82f6}
.stat-purple{background:#faf5ff;border-color:#8b5cf6}.stat-purple .value{color:#8b5cf6}
.stat-red{background:#fef2f2;border-color:#dc2626}.stat-red .value{color:#dc2626}
.stat-amber{background:#fffbeb;border-color:#f59e0b}.stat-amber .value{color:#d97706}
.stat-cyan{background:#ecfeff;border-color:#06b6d4}.stat-cyan .value{color:#0891b2}
.stat-teal{background:#f0fdfa;border-color:#14b8a6}.stat-teal .value{color:#0f766e}
.stat-orange{background:#fff7ed;border-color:#f97316}.stat-orange .value{color:#c2410c}
table{width:100%;border-collapse:collapse}th{background:#f9fafb;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#6b7280;border-bottom:2px solid #e5e7eb;text-align:left}
td{padding:10px 12px;border-bottom:1px solid #f3f4f6;font-size:13px}
.filter-bar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:12px}
.quick-bar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:15px}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:20px}@media(max-width:800px){.grid-2{grid-template-columns:1fr}}
.chart-box{background:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08);margin-bottom:20px}
.chart-box h3{margin:0 0 15px;color:#1f2937}
.chart-box canvas{width:100% !important;height:250px !important}
</style>
</head>
<body>
<div class="topbar"><div class="logo"><i class="fa-solid fa-motorcycle"></i> AM BIKE PARTS</div><div><a href="dashboard.php" style="color:#f59e0b;margin-right:15px;text-decoration:none">Dashboard</a><?php echo h($_SESSION['username']??'');?> | <a style="color:white" href="logout.php">Logout</a></div></div>
<div class="container">
<h2><i class="fa fa-file-lines" style="color:#00bcd4"></i> Reports</h2>

<a href="report_print.php" target="_blank" class="btn-print"><i class="fa fa-print"></i> Print / Save as PDF</a>

<div class="quick-bar">
    <a href="?from=<?php echo $today;?>&to=<?php echo $today;?>" class="btn-quick <?php echo ($from==$today&&$to==$today)?'active':'';?>">Today</a>
    <a href="?from=<?php echo date('Y-m-d',strtotime('-7 days'));?>&to=<?php echo $today;?>" class="btn-quick <?php echo ($from==date('Y-m-d',strtotime('-7 days'))&&$to==$today)?'active':'';?>">This Week</a>
    <a href="?from=<?php echo $thisMonthStart;?>&to=<?php echo $today;?>" class="btn-quick <?php echo ($from==$thisMonthStart)?'active':'';?>">This Month</a>
    <a href="?from=<?php echo $lastMonthStart;?>&to=<?php echo $lastMonthEnd;?>" class="btn-quick <?php echo ($from==$lastMonthStart)?'active':'';?>">Last Month</a>
</div>

<form class="filter-bar">
<label style="font-size:13px;font-weight:600">From:</label><input type="date" name="from" value="<?php echo h($from);?>">
<label style="font-size:13px;font-weight:600">To:</label><input type="date" name="to" value="<?php echo h($to);?>">
<button type="submit" class="btn btn-apply"><i class="fa fa-filter"></i> Apply</button>
</form>

<div class="stats">
<div class="stat-card stat-orange"><p class="label"><i class="fa fa-boxes"></i> Total Products</p><p class="value"><?php echo $totalProds; ?></p><small>active products</small></div>
<div class="stat-card stat-cyan"><p class="label"><i class="fa fa-calendar-day"></i> Today's Sales</p><p class="value">Rs. <?php echo number_format($todaySales['ts']??0);?></p><small><?php echo $todaySales['bc']??0;?> bills</small></div>
<div class="stat-card stat-green"><p class="label"><i class="fa fa-chart-line"></i> Total Sales</p><p class="value">Rs. <?php echo number_format($sData['ts']??0);?></p><small><?php echo $sData['bc']??0;?> bills</small></div>
<div class="stat-card stat-blue"><p class="label"><i class="fa fa-coins"></i> Gross Profit</p><p class="value">Rs. <?php echo number_format($grossProfit);?></p><small>Sales - Purchase Cost</small></div>
<div class="stat-card stat-red"><p class="label"><i class="fa fa-exclamation-triangle"></i> Damage Loss</p><p class="value">Rs. <?php echo number_format($damageLoss);?></p><small><?php echo $dData['dc']??0;?> items</small></div>
<div class="stat-card stat-purple"><p class="label"><i class="fa fa-receipt"></i> Expenses</p><p class="value">Rs. <?php echo number_format($totalExpenses);?></p><small><?php echo $eData['ec']??0;?> entries</small></div>
<div class="stat-card stat-amber"><p class="label"><i class="fa fa-trophy"></i> NET PROFIT</p><p class="value">Rs. <?php echo number_format($netProfit);?></p><small>Gross - Damage - Expenses</small></div>
<div class="stat-card stat-teal"><p class="label"><i class="fa fa-boxes"></i> Inventory Value</p><p class="value">Rs. <?php echo number_format($invVal['total']??0);?></p><small><?php echo $invVal['unique_products']??0;?> products in stock</small></div>
<div class="stat-card stat-purple"><p class="label"><i class="fa fa-truck"></i> Purchases</p><p class="value">Rs. <?php echo number_format($pData['tp']??0);?></p><small><?php echo $pData['pc']??0;?> purchases</small></div>
<div class="stat-card stat-red"><p class="label"><i class="fa fa-hand-holding-usd"></i> Purchase Payable</p><p class="value">Rs. <?php echo number_format($ppOut['outstanding']??0);?></p><small><?php echo $ppOut['cnt']??0;?> pending</small></div>
</div>

<div class="chart-box"><h3>Weekly Sales Overview</h3><canvas id="salesChart"></canvas></div>

<div class="grid-2">
<div class="card"><h3>Category-Wise Sales</h3>
<?php if($catSalesRes->num_rows>0):?>
<table><thead><tr><th>Category</th><th>Qty Sold</th><th>Revenue</th></tr></thead><tbody>
<?php while($row=$catSalesRes->fetch_assoc()):?>
<tr><td><strong><?php echo h($row['category']);?></strong></td><td><?php echo number_format($row['qty'],2);?></td><td><strong>Rs. <?php echo number_format($row['total']);?></strong></td></tr>
<?php endwhile;?></tbody></table>
<?php else:?><p style="color:#9ca3af;text-align:center;padding:20px">No sales data</p><?php endif;?>
</div>
<div class="card"><h3>Top Selling Products</h3>
<?php if($topRes->num_rows>0):?>
<table><thead><tr><th>#</th><th>Product</th><th>Category</th><th>Sold</th><th>Revenue</th></tr></thead><tbody>
<?php $rank=1;while($row=$topRes->fetch_assoc()):?>
<tr><td><?php echo $rank++;?></td><td><strong><?php echo h($row['name']);?></strong></td><td><?php echo h($row['category']??'-');?></td><td><?php echo number_format($row['sq'],2);?></td><td><strong>Rs. <?php echo number_format($row['rev']);?></strong></td></tr>
<?php endwhile;?></tbody></table>
<?php else:?><p style="color:#9ca3af;text-align:center;padding:20px">No sales data</p><?php endif;?>
</div>
</div>

<div class="card"><h3>Expense Breakdown</h3>
<?php if($eCatRes->num_rows>0):?><table><thead><tr><th>Category</th><th>Amount</th></tr></thead><tbody>
<?php while($row=$eCatRes->fetch_assoc()):?><tr><td><strong><?php echo h($row['category']);?></strong></td><td><strong>Rs. <?php echo number_format($row['total']);?></strong></td></tr><?php endwhile;?></tbody></table>
<?php else:?><p style="color:#9ca3af;text-align:center;padding:20px">No expenses</p><?php endif;?>
</div>
</div>

<script>
new Chart(document.getElementById('salesChart'), {
    type: 'line',
    data: {
        labels: <?php echo $chart_labels; ?>,
        datasets: [{
            label: 'Sales (Rs.)',
            data: <?php echo $chart_data; ?>,
            borderColor: '#f59e0b',
            backgroundColor: 'rgba(245,158,11,0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointRadius: 5,
            pointBackgroundColor: '#f59e0b',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointHoverRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { callback: function(v) { return 'Rs. ' + v.toLocaleString(); } } } }
    }
});
</script>
</body>
</html>