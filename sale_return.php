<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();
requireRole(['admin', 'cashier']);

$success = ""; $error = "";

if (isset($_POST['return_sale'])) {
    $sale_id = intval($_POST['sale_id']); $return_items = $_POST['return_qty'] ?? [];
    if (empty($return_items)) { $error = "Select at least one item!"; }
    else {
        $conn->begin_transaction();
        try {
            foreach ($return_items as $item_id => $ret_qty) {
                $ret_qty = floatval($ret_qty); if ($ret_qty <= 0) continue;
                $stmt = $conn->prepare("SELECT * FROM sale_items WHERE id = ?"); $stmt->bind_param("i", $item_id); $stmt->execute();
                $item = $stmt->get_result()->fetch_assoc();
                if ($item && $ret_qty <= $item['quantity']) {
                    $conn->query("UPDATE batches SET quantity_remaining = quantity_remaining + $ret_qty WHERE id = {$item['batch_id']}");
                    $reason = trim($_POST['reason'] ?? '');
                    $conn->query("INSERT INTO sale_returns (sale_id, product_id, quantity, reason) VALUES ($sale_id, {$item['product_id']}, $ret_qty, '" . $conn->real_escape_string($reason) . "')");
                }
            }
            $conn->commit(); $success = "Return processed ✅ — Stock restored";
        } catch (Exception $e) { $conn->rollback(); $error = "Failed: " . $e->getMessage(); }
    }
}

$sale = null; $sale_items = []; $searchType = $_GET['type'] ?? 'bill';
if ($searchType === 'bill' && !empty($_GET['bill_no'])) {
    $stmt = $conn->prepare("SELECT * FROM sales WHERE bill_no = ?"); $stmt->bind_param("s", $_GET['bill_no']); $stmt->execute(); $sale = $stmt->get_result()->fetch_assoc();
} elseif ($searchType === 'phone' && !empty($_GET['phone'])) {
    $stmt = $conn->prepare("SELECT * FROM sales WHERE customer_phone LIKE ? ORDER BY created_at DESC LIMIT 20");
    $like = "%" . $_GET['phone'] . "%"; $stmt->bind_param("s", $like); $stmt->execute(); $phoneResults = $stmt->get_result();
} elseif ($searchType === 'name' && !empty($_GET['customer_name'])) {
    $stmt = $conn->prepare("SELECT * FROM sales WHERE customer_name LIKE ? ORDER BY created_at DESC LIMIT 20");
    $like = "%" . $_GET['customer_name'] . "%"; $stmt->bind_param("s", $like); $stmt->execute(); $phoneResults = $stmt->get_result();
} elseif ($searchType === 'recent') {
    $phoneResults = $conn->query("SELECT * FROM sales ORDER BY created_at DESC LIMIT 30");
}
if ($sale) { $stmt2 = $conn->prepare("SELECT si.*, p.name as product_name, p.sku FROM sale_items si JOIN products p ON si.product_id = p.id WHERE si.sale_id = ?"); $stmt2->bind_param("i", $sale['id']); $stmt2->execute(); $sale_items = $stmt2->get_result(); }
?>
<!DOCTYPE html>
<html>
<head>
<title>Sale Return - AM BIKE PARTS</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body{margin:0;font-family:'Segoe UI',Arial;background:#f4f6f9}
.topbar{background:#1f2937;color:white;padding:14px 25px;display:flex;justify-content:space-between;align-items:center}
.topbar .logo{display:flex;align-items:center;gap:10px;font-size:18px;font-weight:700}.topbar .logo i{color:#f59e0b;font-size:22px}
.container{padding:25px;max-width:1100px;margin:0 auto}
.card{background:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08);margin-bottom:20px}.card h3{margin:0 0 15px;color:#1f2937}
input,textarea,select{width:100%;padding:10px;border:2px solid #e5e7eb;border-radius:6px;font-size:14px;box-sizing:border-box;margin:4px 0 10px}
input:focus,textarea:focus,select:focus{outline:none;border-color:#f59e0b}
.btn{padding:10px 18px;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.btn-save{background:#f59e0b;color:#1f2937}.btn-search{background:#3b82f6;color:white}
.success{background:#dcfce7;color:#16a34a;padding:12px 16px;border-radius:6px;margin-bottom:15px}
.error{background:#fef2f2;color:#dc2626;padding:12px 16px;border-radius:6px;margin-bottom:15px}
table{width:100%;border-collapse:collapse}th{background:#f9fafb;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#6b7280;border-bottom:2px solid #e5e7eb;text-align:left}
td{padding:10px 12px;border-bottom:1px solid #f3f4f6;font-size:13px}
.search-row{display:flex;gap:8px}.search-row input{flex:1;margin:0}
.tabs{display:flex;gap:5px;margin-bottom:15px;flex-wrap:wrap}
.tab{padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-decoration:none;background:#e5e7eb;color:#4b5563}
.tab.active{background:#3b82f6;color:white}
.sale-row{cursor:pointer}.sale-row:hover{background:#eff6ff}
</style>
</head>
<body>
<div class="topbar"><div class="logo"><i class="fa-solid fa-motorcycle"></i> AM BIKE PARTS</div><div><a href="dashboard.php" style="color:#f59e0b;margin-right:15px;text-decoration:none">Dashboard</a><?php echo h($_SESSION['username']??'');?> | <a style="color:white" href="logout.php">Logout</a></div></div>
<div class="container">
<h2><i class="fa fa-undo" style="color:#16a085"></i> Sale Return</h2>
<?php if($success):?><div class="success"><?php echo h($success);?></div><?php endif;?>
<?php if($error):?><div class="error"><?php echo h($error);?></div><?php endif;?>
<div class="card"><h3>Search Sale</h3>
<div class="tabs"><a href="?type=bill" class="tab <?php echo $searchType==='bill'?'active':'';?>"><i class="fa fa-receipt"></i> Bill No</a><a href="?type=name" class="tab <?php echo $searchType==='name'?'active':'';?>"><i class="fa fa-user"></i> Customer Name</a><a href="?type=phone" class="tab <?php echo $searchType==='phone'?'active':'';?>"><i class="fa fa-phone"></i> Phone</a><a href="?type=recent" class="tab <?php echo $searchType==='recent'?'active':'';?>"><i class="fa fa-clock"></i> Recent Sales</a></div>
<?php if($searchType==='bill'):?><form class="search-row" method="GET"><input type="hidden" name="type" value="bill"><input type="text" name="bill_no" placeholder="Bill No (INV-...)" value="<?php echo h($_GET['bill_no']??'');?>" required><button type="submit" class="btn btn-search"><i class="fa fa-search"></i> Find</button></form>
<?php elseif($searchType==='name'):?><form class="search-row" method="GET"><input type="hidden" name="type" value="name"><input type="text" name="customer_name" placeholder="Customer name..." value="<?php echo h($_GET['customer_name']??'');?>" required><button type="submit" class="btn btn-search"><i class="fa fa-search"></i> Search</button></form>
<?php elseif($searchType==='phone'):?><form class="search-row" method="GET"><input type="hidden" name="type" value="phone"><input type="text" name="phone" placeholder="Phone number..." value="<?php echo h($_GET['phone']??'');?>" required><button type="submit" class="btn btn-search"><i class="fa fa-search"></i> Search</button></form>
<?php else:?><p style="font-size:13px;color:#6b7280">Recent 30 sales loaded below</p><?php endif;?></div>

<?php if(isset($phoneResults) && $phoneResults->num_rows>0):?>
<div class="card"><h3>Found Sales (<?php echo $phoneResults->num_rows;?>)</h3>
<table><thead><tr><th>Bill No</th><th>Date</th><th>Customer</th><th>Phone</th><th>Total</th><th></th></tr></thead><tbody>
<?php while($row=$phoneResults->fetch_assoc()):?>
<tr class="sale-row"><td style="font-family:monospace;font-size:12px"><strong><?php echo h($row['bill_no']);?></strong></td><td><?php echo date('d-M-Y',strtotime($row['created_at']));?></td><td><?php echo h($row['customer_name']?:'-');?></td><td><?php echo h($row['customer_phone']?:'-');?></td><td>Rs. <?php echo number_format($row['grand_total']);?></td><td><a href="?type=bill&bill_no=<?php echo urlencode($row['bill_no']);?>" class="btn" style="padding:6px 12px;font-size:11px;background:#f59e0b;color:#1f2937">Select</a></td></tr>
<?php endwhile;?></tbody></table></div>
<?php endif;?>

<?php if($sale):?>
<div class="card"><h3>Bill: <?php echo h($sale['bill_no']);?> | <?php echo date('d-M-Y',strtotime($sale['created_at']));?></h3>
<p>Customer: <strong><?php echo h($sale['customer_name']?:'N/A');?></strong> | Phone: <?php echo h($sale['customer_phone']?:'N/A');?></p>
<?php if($sale_items && $sale_items->num_rows>0):?>
<form method="POST"><input type="hidden" name="sale_id" value="<?php echo $sale['id'];?>">
<table><thead><tr><th>Product</th><th>SKU</th><th>Sold Qty</th><th>Price</th><th>Total</th><th>Return Qty</th></tr></thead><tbody>
<?php while($item=$sale_items->fetch_assoc()):?>
<tr><td><strong><?php echo h($item['product_name']);?></strong></td><td style="font-family:monospace;font-size:12px"><?php echo h($item['sku']);?></td><td><?php echo $item['quantity'];?></td><td>Rs. <?php echo number_format($item['sale_price']);?></td><td>Rs. <?php echo number_format($item['total']);?></td><td><input type="number" name="return_qty[<?php echo $item['id'];?>]" value="0" min="0" max="<?php echo $item['quantity'];?>" step="0.01" style="width:100px"></td></tr>
<?php endwhile;?></tbody></table>
<div style="margin-top:12px"><textarea name="reason" rows="2" placeholder="Return reason..."></textarea></div>
<div style="margin-top:12px"><button type="submit" name="return_sale" class="btn btn-save"><i class="fa fa-undo"></i> Process Return</button></div></form>
<?php endif;?></div>
<?php endif;?>
</div></body></html>