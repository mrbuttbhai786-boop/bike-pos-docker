<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();
requireRole(['admin', 'storekeeper']);

$success = ""; $error = "";

if (isset($_POST['record_damage'])) {
    $batch_id = intval($_POST['batch_id']); $qty = intval($_POST['qty']);
    $damage_type = trim($_POST['damage_type'] ?? ''); $notes = trim($_POST['notes'] ?? '');
    if ($batch_id <= 0 || $qty <= 0) { $error = "Select batch & valid quantity!"; }
    else {
        $stmt = $conn->prepare("SELECT * FROM batches WHERE id = ?"); $stmt->bind_param("i", $batch_id); $stmt->execute();
        $batch = $stmt->get_result()->fetch_assoc();
        if ($batch && $qty <= $batch['quantity_remaining']) {
            $conn->begin_transaction();
            try {
                $conn->query("UPDATE batches SET quantity_remaining = quantity_remaining - $qty WHERE id = $batch_id");
                $conn->query("INSERT INTO damage_items (product_id, batch_id, quantity, purchase_price, damage_type, notes) VALUES ({$batch['product_id']}, $batch_id, $qty, {$batch['purchase_price']}, '" . $conn->real_escape_string($damage_type) . "', '" . $conn->real_escape_string($notes) . "')");
                $conn->commit(); $success = "Damage recorded ✅";
            } catch (Exception $e) { $conn->rollback(); $error = "Failed: " . $e->getMessage(); }
        } else { $error = "Not enough stock!"; }
    }
}
$search = trim($_GET['search'] ?? '');
if ($search) {
    $stmt = $conn->prepare("SELECT b.*, p.name as product_name, p.sku FROM batches b JOIN products p ON b.product_id=p.id WHERE b.quantity_remaining>0 AND (p.sku LIKE ? OR p.name LIKE ?) ORDER BY b.purchase_date DESC LIMIT 200");
    $like = "%{$search}%"; $stmt->bind_param("ss", $like, $like); $stmt->execute(); $batches = $stmt->get_result();
} else { $batches = $conn->query("SELECT b.*, p.name as product_name, p.sku FROM batches b JOIN products p ON b.product_id=p.id WHERE b.quantity_remaining>0 ORDER BY b.purchase_date DESC LIMIT 200"); }
$damages = $conn->query("SELECT d.*, p.name as product_name, p.sku FROM damage_items d JOIN products p ON d.product_id=p.id ORDER BY d.created_at DESC LIMIT 50");
?>
<!DOCTYPE html>
<html>
<head>
<title>Damage Entry - AM BIKE PARTS</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body{margin:0;font-family:'Segoe UI',Arial;background:#f4f6f9}
.topbar{background:#1f2937;color:white;padding:14px 25px;display:flex;justify-content:space-between;align-items:center}
.topbar .logo{display:flex;align-items:center;gap:10px;font-size:18px;font-weight:700}.topbar .logo i{color:#f59e0b;font-size:22px}
.container{padding:25px;max-width:1300px;margin:0 auto;display:grid;grid-template-columns:1fr 1fr;gap:20px}
@media(max-width:900px){.container{grid-template-columns:1fr}}
.card{background:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08)}.card h3{margin:0 0 15px;color:#1f2937}
input,select,textarea{width:100%;padding:10px;border:2px solid #e5e7eb;border-radius:6px;font-size:14px;box-sizing:border-box;margin:4px 0 10px}
input:focus,select:focus,textarea:focus{outline:none;border-color:#f59e0b}
.btn-danger{background:#dc2626;color:white;padding:10px 18px;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:13px}
.btn-search{background:#3b82f6;color:white;padding:10px 18px;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.success{background:#dcfce7;color:#16a34a;padding:12px 16px;border-radius:6px;margin-bottom:15px}
.error{background:#fef2f2;color:#dc2626;padding:12px 16px;border-radius:6px;margin-bottom:15px}
table{width:100%;border-collapse:collapse}th{background:#f9fafb;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#6b7280;border-bottom:2px solid #e5e7eb;text-align:left}
td{padding:10px 12px;border-bottom:1px solid #f3f4f6;font-size:13px}
.search-row{display:flex;gap:8px;margin-bottom:12px}.search-row input{flex:1;margin:0}
.badge{display:inline-block;padding:3px 8px;border-radius:12px;font-size:11px;font-weight:600;margin-bottom:10px}.badge-info{background:#dbeafe;color:#1d4ed8}
.lbl{font-size:11px;color:#6b7280;text-transform:uppercase;font-weight:600;display:block;margin-bottom:3px}
</style>
</head>
<body>
<div class="topbar"><div class="logo"><i class="fa-solid fa-motorcycle"></i> AM BIKE PARTS</div><div><a href="dashboard.php" style="color:#f59e0b;margin-right:15px;text-decoration:none">Dashboard</a><?php echo h($_SESSION['username']??'');?> | <a style="color:white" href="logout.php">Logout</a></div></div>
<div class="container">
<?php if($success||$error):?><div style="grid-column:1/-1"><?php if($success):?><div class="success"><?php echo h($success);?></div><?php endif;?><?php if($error):?><div class="error"><?php echo h($error);?></div><?php endif;?></div><?php endif;?>
<div class="card"><h3><i class="fa fa-triangle-exclamation" style="color:#e74c3c"></i> Record Damage</h3>
<span class="lbl">Search Batch (SKU / Product Name)</span>
<form class="search-row"><input type="text" name="search" placeholder="Type SKU or product name..." value="<?php echo h($search);?>" autofocus><button type="submit" class="btn-search"><i class="fa fa-search"></i> Find</button><?php if($search):?><a href="damage_entry.php" class="btn-search" style="background:#6b7280">Clear</a><?php endif;?></form>
<?php if($search):?><span class="badge badge-info">Filtered: "<?php echo h($search);?>" (<?php echo $batches->num_rows;?>)</span><?php endif;?>
<form method="POST"><span class="lbl">Select Batch *</span><select name="batch_id" required><option value="">-- Select batch --</option>
<?php $batches->data_seek(0);while($row=$batches->fetch_assoc()):$loss=$row['quantity_remaining']*$row['purchase_price'];?>
<option value="<?php echo $row['id'];?>"><?php echo h($row['product_name']);?> (<?php echo h($row['sku']);?>) | Rem: <?php echo number_format($row['quantity_remaining'],2);?> | Cost: Rs.<?php echo number_format($loss,2);?></option>
<?php endwhile;?></select>
<span class="lbl">Quantity Damaged *</span><input type="number" name="qty" min="1" required>
<span class="lbl">Damage Type</span><select name="damage_type"><option value="Broken">Broken</option><option value="Water Damage">Water Damage</option><option value="Expired">Expired</option><option value="Manufacturing Defect">Manufacturing Defect</option><option value="Transport Damage">Transport Damage</option><option value="Other">Other</option></select>
<span class="lbl">Notes</span><textarea name="notes" rows="2"></textarea>
<div style="margin-top:12px"><button type="submit" name="record_damage" class="btn-danger"><i class="fa fa-exclamation-triangle"></i> Record Damage</button></div></form></div>
<div class="card"><h3>Damage History</h3>
<?php if($damages->num_rows>0):?>
<table><thead><tr><th>Product</th><th>Qty</th><th>Type</th><th>Loss</th><th>Date</th></tr></thead><tbody>
<?php while($d=$damages->fetch_assoc()):?>
<tr><td><?php echo h($d['product_name']);?> <small>(<?php echo h($d['sku']);?>)</small></td><td><?php echo $d['quantity'];?></td><td><?php echo h($d['damage_type']??'-');?></td><td style="color:#dc2626;font-weight:600">Rs. <?php echo number_format($d['purchase_price']*$d['quantity'],2);?></td><td><?php echo date('d-M-Y',strtotime($d['created_at']));?></td></tr>
<?php endwhile;?></tbody></table>
<?php else:?><p style="text-align:center;color:#9ca3af;padding:20px">No damage records</p><?php endif;?>
</div></div></body></html>