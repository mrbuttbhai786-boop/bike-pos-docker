<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();
requireRole(['admin', 'storekeeper']);

$success = ""; $error = "";

if (isset($_POST['return_purchase'])) {
    $batch_id = intval($_POST['batch_id']); $qty = floatval($_POST['qty']); $reason = trim($_POST['reason'] ?? '');
    if ($batch_id <= 0 || $qty <= 0) { $error = "Select batch & valid quantity!"; }
    else {
        $stmt = $conn->prepare("SELECT b.*, p.name FROM batches b JOIN products p ON b.product_id=p.id WHERE b.id=?"); $stmt->bind_param("i", $batch_id); $stmt->execute();
        $batch = $stmt->get_result()->fetch_assoc();
        if ($batch && $qty <= $batch['quantity_remaining']) {
            $conn->begin_transaction();
            try {
                $conn->query("UPDATE batches SET quantity_remaining = quantity_remaining - $qty WHERE id = $batch_id");
                $conn->query("INSERT INTO purchase_returns (batch_id, product_id, quantity, reason) VALUES ($batch_id, {$batch['product_id']}, $qty, '" . $conn->real_escape_string($reason) . "')");
                $conn->commit(); $success = "Purchase return processed ✅";
            } catch (Exception $e) { $conn->rollback(); $error = "Failed: " . $e->getMessage(); }
        } else { $error = "Not enough stock!"; }
    }
}

$search = trim($_GET['search'] ?? '');
if ($search) {
    $stmt = $conn->prepare("SELECT b.*, p.name as product_name, p.sku FROM batches b JOIN products p ON b.product_id=p.id WHERE b.quantity_remaining>0 AND (p.sku LIKE ? OR p.name LIKE ?) ORDER BY b.purchase_date DESC LIMIT 200");
    $like = "%{$search}%"; $stmt->bind_param("ss", $like, $like); $stmt->execute(); $batches = $stmt->get_result();
} else { $batches = $conn->query("SELECT b.*, p.name as product_name, p.sku FROM batches b JOIN products p ON b.product_id=p.id WHERE b.quantity_remaining>0 ORDER BY b.purchase_date DESC LIMIT 100"); }
?>
<!DOCTYPE html>
<html>
<head>
<title>Purchase Return - AM BIKE PARTS</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body{margin:0;font-family:'Segoe UI',Arial;background:#f4f6f9}
.topbar{background:#1f2937;color:white;padding:14px 25px;display:flex;justify-content:space-between;align-items:center}
.topbar .logo{display:flex;align-items:center;gap:10px;font-size:18px;font-weight:700}.topbar .logo i{color:#f59e0b;font-size:22px}
.container{padding:25px;max-width:1100px;margin:0 auto}
.card{background:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08);margin-bottom:20px}.card h3{margin:0 0 15px;color:#1f2937}
input{width:100%;padding:10px;border:2px solid #e5e7eb;border-radius:6px;font-size:14px;box-sizing:border-box;margin:4px 0 10px}
input:focus{outline:none;border-color:#f59e0b}
.btn{padding:10px 18px;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;gap:6px;background:#f59e0b;color:#1f2937}
.btn-search{background:#3b82f6;color:white}.btn-danger{background:#dc2626;color:white}
.success{background:#dcfce7;color:#16a34a;padding:12px 16px;border-radius:6px;margin-bottom:15px}
.error{background:#fef2f2;color:#dc2626;padding:12px 16px;border-radius:6px;margin-bottom:15px}
table{width:100%;border-collapse:collapse}th{background:#f9fafb;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#6b7280;border-bottom:2px solid #e5e7eb;text-align:left}
td{padding:10px 12px;border-bottom:1px solid #f3f4f6;font-size:13px}
.search-row{display:flex;gap:8px;margin-bottom:15px}.search-row input{flex:1;margin:0}
.badge{display:inline-block;padding:3px 8px;border-radius:12px;font-size:11px;font-weight:600;margin-bottom:10px}.badge-info{background:#dbeafe;color:#1d4ed8}
</style>
</head>
<body>
<div class="topbar"><div class="logo"><i class="fa-solid fa-motorcycle"></i> AM BIKE PARTS</div><div><a href="dashboard.php" style="color:#f59e0b;margin-right:15px;text-decoration:none">Dashboard</a><?php echo h($_SESSION['username']??'');?> | <a style="color:white" href="logout.php">Logout</a></div></div>
<div class="container">
<h2><i class="fa fa-rotate-left" style="color:#8e44ad"></i> Purchase Return</h2>
<?php if($success):?><div class="success"><?php echo h($success);?></div><?php endif;?>
<?php if($error):?><div class="error"><?php echo h($error);?></div><?php endif;?>
<div class="card"><h3>Search Product</h3><form class="search-row"><input type="text" name="search" placeholder="SKU ya Product Name..." value="<?php echo h($search);?>" autofocus><button type="submit" class="btn btn-search"><i class="fa fa-search"></i> Search</button><?php if($search):?><a href="purchase_return.php" class="btn" style="background:#6b7280;color:white">Clear</a><?php endif;?></form><?php if($search):?><span class="badge badge-info"><i class="fa fa-filter"></i> Filtered: "<?php echo h($search);?>"</span><?php endif;?></div>
<div class="card"><h3>Available Batches (<?php echo $batches->num_rows;?>)</h3>
<?php if($batches->num_rows>0):?>
<table><thead><tr><th>Product</th><th>SKU</th><th>Batch Date</th><th>Price</th><th>Remaining</th><th>Action</th></tr></thead><tbody>
<?php while($row=$batches->fetch_assoc()):?>
<tr><td><strong><?php echo h($row['product_name']);?></strong></td><td style="font-family:monospace;font-size:12px"><?php echo h($row['sku']);?></td><td><?php echo $row['purchase_date'];?></td><td>Rs. <?php echo number_format($row['purchase_price']);?></td><td><strong><?php echo number_format($row['quantity_remaining'],2);?></strong></td><td><form method="POST" style="display:flex;gap:4px;align-items:center"><input type="hidden" name="batch_id" value="<?php echo $row['id'];?>"><input type="number" name="qty" step="0.01" min="0.01" max="<?php echo $row['quantity_remaining'];?>" placeholder="Qty" style="width:70px;margin:0" required><input type="text" name="reason" placeholder="Reason" style="width:100px;margin:0"><button type="submit" name="return_purchase" class="btn btn-danger" style="padding:6px 10px;font-size:11px">Return</button></form></td></tr>
<?php endwhile;?></tbody></table>
<?php else:?><p style="text-align:center;color:#9ca3af;padding:20px">No batches found</p><?php endif;?>
</div></div></body></html>