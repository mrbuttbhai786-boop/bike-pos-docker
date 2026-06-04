<?php
include("includes/config.php");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$today = date("Y-m-d");

$bills = $conn->query("SELECT COUNT(*) as total FROM sales WHERE DATE(CONVERT_TZ(created_at,'+00:00','+05:00'))='$today'")->fetch_assoc()['total'];

$top_query = $conn->query("
    SELECT products.name, SUM(sale_items.quantity) as total_qty 
    FROM sale_items 
    JOIN products ON products.id = sale_items.product_id
    WHERE products.unit != 'ml'
    GROUP BY sale_items.product_id 
    ORDER BY total_qty DESC 
    LIMIT 1
");

$top_product = "No Sales Yet";
if ($top_query->num_rows > 0) {
    $row = $top_query->fetch_assoc();
    $top_product = $row['name'];
}

$low_stock_query = $conn->query("
    SELECT p.name, IFNULL(SUM(b.quantity_remaining), 0) as total_stock, p.low_stock_limit
    FROM products p
    LEFT JOIN batches b ON p.id = b.product_id
    WHERE p.status = 'active'
    GROUP BY p.id
    HAVING total_stock <= p.low_stock_limit
");
$low_stock_count = $low_stock_query->num_rows;

$dk_outstanding = $conn->query("
    SELECT IFNULL(SUM(s.grand_total), 0) as total, COUNT(s.id) as bill_count, COUNT(DISTINCT s.shopkeeper_id) as dk_count
    FROM sales s
    WHERE s.shopkeeper_id IS NOT NULL AND s.shopkeeper_settled = 0
")->fetch_assoc();
$dk_total = $dk_outstanding['total'] ?? 0;
$dk_bills = $dk_outstanding['bill_count'] ?? 0;
$dk_count = $dk_outstanding['dk_count'] ?? 0;
?>
<!DOCTYPE html>
<html>
<head>
<title>AM BIKE PARTS</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body{margin:0;font-family:Segoe UI;background:#f5f7fa}
.topbar{background:#223a4a;color:white;padding:15px 20px;display:flex;justify-content:space-between;align-items:center}
.bike-logo i{font-size:22px;color:#ff0000;text-shadow:0 1px 0 #cc0000,0 2px 0 #990000,0 3px 6px rgba(0,0,0,0.5);animation:bikeFloat 3s ease-in-out infinite}
@keyframes bikeFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-4px)}}
.sidebar{width:220px;background:#1f3342;height:100vh;position:fixed;padding-top:20px;overflow-y:auto}
.sidebar a{display:block;color:white;padding:12px 20px;text-decoration:none}
.sidebar a:hover{background:#2d4b5f}.sidebar i{margin-right:10px}
.content{margin-left:220px;padding:25px}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px}
.card{background:white;padding:20px;border-radius:6px;box-shadow:0 4px 10px rgba(0,0,0,0.08)}
.border-orange{border-left:4px solid #f39c12}.border-purple{border-left:4px solid #9b59b6}.border-red{border-left:4px solid #e74c3c}.border-amber{border-left:4px solid #f59e0b}
.btn-row{margin-top:25px;display:flex;gap:15px}
.btn{flex:1;text-align:center;padding:12px;color:white;border-radius:6px;text-decoration:none;font-weight:500}
.btn-green{background:#2ecc71}.btn-blue{background:#3498db}.btn-orange{background:#f39c12}
.low-list{margin-top:20px;background:white;padding:15px;border-radius:6px;box-shadow:0 4px 10px rgba(0,0,0,0.08)}
</style>
</head>
<body>
<div class="topbar"><div class="bike-logo"><i class="fa-solid fa-motorcycle"></i> AM BIKE PARTS</div><div><?php echo $_SESSION['username']; ?> | <a style="color:white" href="logout.php">Logout</a></div></div>
<div class="sidebar">
<a href="dashboard.php"><i class="fa fa-chart-line" style="color:#3498db;"></i> Dashboard</a>
<a href="billing.php"><i class="fa fa-cash-register" style="color:#2ecc71;"></i> Billing</a>
<a href="bills_list.php"><i class="fa fa-list" style="color:#3b82f6;"></i> All Bills</a>
<a href="quotations.php"><i class="fa fa-file-alt" style="color:#f59e0b;"></i> Quotations</a>
<a href="products.php"><i class="fa fa-box" style="color:#f39c12;"></i> Products</a>
<a href="stock_add.php"><i class="fa fa-plus-circle" style="color:#9b59b6;"></i> Add Stock</a>
<a href="purchase_payments.php"><i class="fa fa-truck" style="color:#f59e0b;"></i> Purchase Payments</a>
<a href="sale_return.php"><i class="fa fa-undo" style="color:#16a085;"></i> Sale Return</a>
<a href="purchase_return.php"><i class="fa fa-rotate-left" style="color:#8e44ad;"></i> Purchase Return</a>
<a href="damage_entry.php"><i class="fa fa-triangle-exclamation" style="color:#e74c3c;"></i> Damage Entry</a>
<a href="dukandars.php"><i class="fa fa-store" style="color:#f59e0b;"></i> Dukandars</a>
<a href="settlement.php"><i class="fa fa-handshake" style="color:#16a34a;"></i> Settlement</a>
<a href="employees.php"><i class="fa fa-users" style="color:#06b6d4;"></i> Employees</a>
<a href="expenses.php"><i class="fa fa-money-bill-wave" style="color:#06b6d4;"></i> Expenses</a>
<a href="reports.php"><i class="fa fa-file-lines" style="color:#00bcd4;"></i> Reports</a>
<a href="settings.php"><i class="fa fa-cog" style="color:#f1c40f;"></i> Settings</a>
</div>
<div class="content">
<div class="cards">
<div class="card border-orange"><h4>Today's Bills</h4><h2><?php echo $bills; ?></h2></div>
<div class="card border-purple"><h4>Top Selling Product</h4><h2><?php echo $top_product; ?></h2><small style="color:#9ca3af">all units except ml</small></div>
<div class="card border-red"><h4>Low Stock Items</h4><h2><?php echo $low_stock_count; ?></h2></div>
<div class="card border-amber" style="background:#fffbeb;"><h4>🏪 Dukandar Outstanding</h4><h2>Rs. <?php echo number_format($dk_total); ?></h2><small style="color:#92400e;"><?php echo $dk_count; ?> dukandars | <?php echo $dk_bills; ?> unpaid</small></div>
</div>
<div class="btn-row">
<a href="billing.php" class="btn btn-green">+ Start New Bill</a>
<a href="products.php" class="btn btn-blue">Add Product</a>
<a href="stock_add.php" class="btn btn-orange">Add Stock</a>
</div>
<div class="low-list"><h4>Low Stock Product List</h4><ul>
<?php if($low_stock_count > 0){ while($row = $low_stock_query->fetch_assoc()){ echo "<li>".$row['name']." (Stock: ".$row['total_stock']." | Limit: ".$row['low_stock_limit'].")</li>"; } } else { echo "<li>No low stock items ✅</li>"; } ?>
</ul></div>
</div>
</body>
</html>