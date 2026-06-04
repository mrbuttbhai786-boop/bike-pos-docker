<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();
requireRole(['admin', 'cashier']);

$success = ""; $error = "";

// ========== SETTLE BILLS ==========
if (isset($_POST['settle_bills'])) {
    $dk_id = intval($_POST['shopkeeper_id']);
    $received = floatval($_POST['received']);
    if ($dk_id <= 0) { $error = "Select a dukandar!"; }
    else {
        $conn->begin_transaction();
        try {
            $bills = $conn->query("SELECT id, grand_total FROM sales WHERE shopkeeper_id = $dk_id AND shopkeeper_settled = 0");
            $total = 0; $bill_ids = [];
            while ($b = $bills->fetch_assoc()) { $total += $b['grand_total']; $bill_ids[] = $b['id']; }
            if (empty($bill_ids)) { $error = "No unpaid bills!"; }
            else {
                if ($received > 0 && $received < $total) {
                    $error = "Amount (Rs. " . number_format($received) . ") is less than total (Rs. " . number_format($total) . ")!";
                } else {
                    $conn->query("UPDATE sales SET shopkeeper_settled = 1 WHERE id IN (" . implode(',', $bill_ids) . ")");
                    $conn->commit();
                    $change = max(0, $received - $total);
                    $_SESSION['settlement_print'] = ['dk_id' => $dk_id, 'bill_ids' => $bill_ids, 'total' => $total, 'received' => $received, 'change' => $change, 'date' => date('d-M-Y h:i A')];
                    $success = "Settlement complete! Total: Rs. " . number_format($total) . ($change > 0 ? " | Change: Rs. " . number_format($change) : "");
                }
            }
        } catch (Exception $e) { $conn->rollback(); $error = "Failed: " . $e->getMessage(); }
    }
}

// ========== UNSETTLED PRINT ==========
$print_settle = null;
if (isset($_GET['print_all']) && isset($_GET['dk_id'])) {
    $dk_id = intval($_GET['dk_id']);
    $dk = $conn->query("SELECT * FROM shopkeepers WHERE id = $dk_id")->fetch_assoc();
    $bills = $conn->query("SELECT * FROM sales WHERE shopkeeper_id = $dk_id AND shopkeeper_settled = 0 ORDER BY created_at ASC, id ASC");
    $total = 0; $bill_details = [];
    while ($b = $bills->fetch_assoc()) {
        $items = $conn->query("SELECT si.*, p.name as product_name, p.sku, p.unit FROM sale_items si JOIN products p ON si.product_id = p.id WHERE si.sale_id = {$b['id']}");
        $itms = []; while ($i = $items->fetch_assoc()) { $itms[] = $i; }
        $bill_details[] = ['bill' => $b, 'items' => $itms];
        $total += $b['grand_total'];
    }
    $print_settle = ['dk' => $dk, 'bill_details' => $bill_details, 'total' => $total, 'date' => date('d-M-Y h:i A')];
}

// ========== SETTLED PRINT ==========
$print_data = null;
if (isset($_GET['print_done']) && isset($_SESSION['settlement_print'])) {
    $sp = $_SESSION['settlement_print'];
    $dk = $conn->query("SELECT * FROM shopkeepers WHERE id = {$sp['dk_id']}")->fetch_assoc();
    $bills = $conn->query("SELECT * FROM sales WHERE id IN (" . implode(',', $sp['bill_ids']) . ") ORDER BY created_at ASC, id ASC");
    $total = 0; $bill_details = [];
    while ($b = $bills->fetch_assoc()) {
        $items = $conn->query("SELECT si.*, p.name as product_name, p.sku, p.unit FROM sale_items si JOIN products p ON si.product_id = p.id WHERE si.sale_id = {$b['id']}");
        $itms = []; while ($i = $items->fetch_assoc()) { $itms[] = $i; }
        $bill_details[] = ['bill' => $b, 'items' => $itms];
        $total += $b['grand_total'];
    }
    $print_data = ['dk' => $dk, 'bill_details' => $bill_details, 'total' => $total, 'received' => $sp['received'], 'change' => $sp['change'], 'date' => $sp['date']];
}

$dkList = $conn->query("SELECT sk.*, IFNULL(SUM(s.grand_total), 0) as outstanding, COUNT(s.id) as bill_count FROM shopkeepers sk LEFT JOIN sales s ON sk.id = s.shopkeeper_id AND s.shopkeeper_settled = 0 GROUP BY sk.id ORDER BY outstanding DESC");
$selected_dk = intval($_GET['dk_id'] ?? 0);
$unpaid_bills = []; $grand_total = 0; $dkData = null;
if ($selected_dk > 0) {
    $dkData = $conn->query("SELECT * FROM shopkeepers WHERE id = $selected_dk")->fetch_assoc();
    $ub = $conn->query("SELECT * FROM sales WHERE shopkeeper_id = $selected_dk AND shopkeeper_settled = 0 ORDER BY created_at ASC, id ASC");
    while ($b = $ub->fetch_assoc()) {
        $items = $conn->query("SELECT si.*, p.name as product_name, p.sku, p.unit FROM sale_items si JOIN products p ON si.product_id = p.id WHERE si.sale_id = {$b['id']}");
        $itms = []; while ($i = $items->fetch_assoc()) { $itms[] = $i; }
        $unpaid_bills[] = ['bill' => $b, 'items' => $itms];
        $grand_total += $b['grand_total'];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Settlement - AM BIKE PARTS</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body{margin:0;font-family:'Segoe UI',Arial;background:#f4f6f9}
.topbar{background:#1f2937;color:white;padding:14px 25px;display:flex;justify-content:space-between;align-items:center}
.topbar .logo{display:flex;align-items:center;gap:10px;font-size:18px;font-weight:700}.topbar .logo i{color:#f59e0b;font-size:22px}
.container{padding:25px;max-width:1200px;margin:0 auto}
.card{background:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08);margin-bottom:20px}.card h3{margin:0 0 15px;color:#1f2937}
input,select{width:100%;padding:10px 12px;border:2px solid #e5e7eb;border-radius:6px;font-size:14px;box-sizing:border-box;margin:4px 0 10px}
input:focus,select:focus{outline:none;border-color:#f59e0b}
.btn{padding:10px 18px;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.btn-save{background:#16a34a;color:white}.btn-view{background:#3b82f6;color:white}.btn-print{background:#f59e0b;color:#1f2937}
.success{background:#dcfce7;color:#16a34a;padding:12px 16px;border-radius:6px;margin-bottom:15px}
.error{background:#fef2f2;color:#dc2626;padding:12px 16px;border-radius:6px;margin-bottom:15px}
table{width:100%;border-collapse:collapse}th{background:#f9fafb;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#6b7280;border-bottom:2px solid #e5e7eb;text-align:left}
td{padding:10px 12px;border-bottom:1px solid #f3f4f6;font-size:13px}
.bill-card{background:#f9fafb;border-radius:8px;padding:15px;margin-bottom:12px;border-left:4px solid #f59e0b}
.bill-card .bill-header{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px}
.bill-card .worker-info{display:flex;align-items:center;gap:8px}
.bill-card .worker-info img{width:32px;height:32px;border-radius:50%;object-fit:cover;border:2px solid #f59e0b}
.bill-items{margin-top:10px;padding-top:10px;border-top:1px solid #e5e7eb}
.bill-items .item-row{display:flex;justify-content:space-between;padding:4px 0;font-size:13px}
.summary-box{background:#fef3c7;padding:20px;border-radius:12px;text-align:center;margin-bottom:20px}
.summary-box .amount{font-size:32px;font-weight:800;color:#92400e}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:20px}@media(max-width:800px){.grid-2{grid-template-columns:1fr}}

@media print{
@page { size: A4; margin: 10mm; }
body *{visibility:hidden}
.print-settlement,.print-settlement *{visibility:visible}
.print-settlement{position:absolute;left:0;top:0;width:100%;padding:0;font-family:Arial,sans-serif;font-size:14px;color:#000}
.print-settlement h1{font-size:26px;text-align:center;margin:0 0 3px 0;padding:0}
.print-settlement h2{font-size:16px;text-align:center;color:#444;margin:0 0 15px 0}
.print-settlement hr{border:none;border-top:2px dashed #999;margin:12px 0}
.print-settlement .shop-info{text-align:center;font-size:13px;margin-bottom:10px;line-height:1.5}
.print-settlement .bill-block{margin-bottom:14px;border-bottom:1px solid #ccc;padding-bottom:10px;page-break-inside:avoid}
.print-settlement .bill-block .worker-line{font-size:14px;font-weight:700;margin-bottom:3px}
.print-settlement .bill-block .bill-line{font-size:12px;color:#555;margin-bottom:5px}
.print-settlement .bill-block .prod-line{font-size:13px;padding:3px 0 3px 15px}
.print-settlement .bill-block .amount-line{text-align:right;font-size:14px;font-weight:700;margin-top:3px}
.print-settlement .total-block{border-top:3px double #000;padding-top:10px;margin-top:10px;display:flex;justify-content:space-between;font-size:20px;font-weight:700}
.print-settlement .sign-row{display:flex;justify-content:space-between;margin-top:40px;font-size:13px}
.print-settlement .sign-row .line{border-top:2px solid #000;width:180px;margin-top:40px;display:inline-block}
.print-settlement .footer-text{text-align:center;margin-top:20px;font-size:13px}
}
</style>
</head>
<body>
<div class="topbar"><div class="logo"><i class="fa-solid fa-motorcycle"></i> AM BIKE PARTS</div><div><a href="dashboard.php" style="color:#f59e0b;margin-right:15px;text-decoration:none">Dashboard</a><?php echo h($_SESSION['username']??'');?> | <a style="color:white" href="logout.php">Logout</a></div></div>

<div class="container">
<h2><i class="fa fa-handshake" style="color:#f59e0b"></i> Dukandar Settlement</h2>
<?php if($success):?><div class="success"><?php echo h($success);?></div><?php endif;?>
<?php if($error):?><div class="error"><?php echo h($error);?></div><?php endif;?>

<div class="card"><h3><i class="fa fa-store"></i> Select Dukandar</h3>
<table><thead><tr><th>Dukandar</th><th>Shop</th><th>Phone</th><th>Outstanding</th><th>Bills</th><th></th></tr></thead><tbody>
<?php $dkList->data_seek(0); while($d = $dkList->fetch_assoc()): $total = $d['outstanding'] ?? 0;?>
<tr style="<?php echo $total > 0 ? 'background:#fffbeb;' : '';?>">
<td><div style="display:flex;align-items:center;gap:8px"><?php if($d['photo']):?><img src="uploads/<?php echo h($d['photo']);?>" style="width:32px;height:32px;border-radius:50%;object-fit:cover"><?php endif;?><strong><?php echo h($d['name']);?></strong></div></td>
<td><?php echo h($d['shop_name']??'-');?></td><td><?php echo h($d['phone']??'-');?></td>
<td style="color:<?php echo $total > 0 ? '#dc2626' : '#16a34a';?>;font-weight:700">Rs. <?php echo number_format($total);?></td>
<td><?php echo $d['bill_count'] ?? 0;?></td>
<td><a href="?dk_id=<?php echo $d['id'];?>" class="btn btn-view" style="padding:6px 12px;font-size:11px"><i class="fa fa-eye"></i> View</a></td>
</tr>
<?php endwhile;?></tbody></table></div>

<?php if($selected_dk > 0 && $dkData):?>
<div class="card"><h3><div style="display:flex;align-items:center;gap:10px"><?php if($dkData['photo']):?><img src="uploads/<?php echo h($dkData['photo']);?>" style="width:40px;height:40px;border-radius:50%;object-fit:cover;border:2px solid #f59e0b"><?php endif;?><?php echo h($dkData['name']);?> — <?php echo h($dkData['shop_name']??'No Shop');?> | 📞 <?php echo h($dkData['phone']??'N/A');?></div></h3>
<?php if(count($unpaid_bills) > 0):?>
<?php foreach($unpaid_bills as $ub): $b = $ub['bill']; $items = $ub['items']; 
    $wPhoto = '';
    if($b['worker_name']) {
        $wp = $conn->query("SELECT photo FROM shopkeeper_boys WHERE shopkeeper_id = $selected_dk AND name = '".$conn->real_escape_string($b['worker_name'])."' LIMIT 1");
        if($wp->num_rows > 0) $wPhoto = $wp->fetch_assoc()['photo'];
    }
?>
<div class="bill-card">
<div class="bill-header">
<div class="worker-info">
<?php if($b['worker_name']):?><?php if($wPhoto):?><img src="uploads/<?php echo h($wPhoto);?>" alt=""><?php else:?><i class="fa fa-user" style="font-size:22px;color:#9ca3af"></i><?php endif;?><div><strong><?php echo h($b['worker_name']);?></strong><br><small style="color:#6b7280"><?php echo h($b['bill_no']);?> | <?php echo date('d-M h:i A',strtotime($b['created_at']));?></small></div>
<?php else:?><div><strong><?php echo h($b['bill_no']);?></strong><br><small style="color:#6b7280"><?php echo date('d-M h:i A',strtotime($b['created_at']));?></small></div><?php endif;?>
</div>
<strong style="font-size:16px;color:#1f2937">Rs. <?php echo number_format($b['grand_total']);?></strong>
</div>
<?php if(count($items) > 0):?><div class="bill-items"><?php foreach($items as $it): $lineTotal = $it['quantity'] * $it['sale_price']; ?><div class="item-row"><span><?php echo h($it['product_name']);?> <small style="color:#9ca3af">(<?php echo h($it['sku']);?>)</small></span><span><?php echo number_format($it['quantity'],2);?> <?php echo h($it['unit']??'');?> × Rs. <?php echo number_format($it['sale_price']);?> = <strong>Rs. <?php echo number_format($lineTotal, 2);?></strong></span></div><?php endforeach;?></div><?php endif;?>
</div>
<?php endforeach;?>

<div class="summary-box"><div class="label">Total Unpaid</div><div class="amount">Rs. <?php echo number_format($grand_total);?></div><div><?php echo count($unpaid_bills);?> unpaid bills</div></div>

<div class="grid-2">
<div class="card"><h3><i class="fa fa-money-bill"></i> Receive Payment</h3>
<form method="POST"><input type="hidden" name="shopkeeper_id" value="<?php echo $selected_dk;?>">
<label style="font-size:13px;font-weight:600">Total Due: <span style="color:#dc2626">Rs. <?php echo number_format($grand_total);?></span></label>
<label style="font-size:13px;font-weight:600;margin-top:8px;display:block">Amount Received *</label>
<input type="number" step="0.01" name="received" value="<?php echo $grand_total;?>" required>
<?php if($grand_total > 0):?><button type="submit" name="settle_bills" class="btn btn-save" onclick="return confirm('Settle ALL bills for Rs. <?php echo number_format($grand_total);?>?')"><i class="fa fa-check-circle"></i> Complete Settlement</button><?php endif;?></form></div>

<div class="card" style="text-align:center"><h3><i class="fa fa-print"></i> Print</h3>
<p style="font-size:13px;color:#6b7280">Print kabhi bhi — settlement se pehle ya baad!</p>
<div style="display:flex;flex-direction:column;gap:8px;align-items:center">
<a href="?dk_id=<?php echo $selected_dk;?>&print_all=1" target="_blank" class="btn btn-print" style="font-size:14px;padding:12px 24px"><i class="fa fa-print"></i> Print Unpaid Report</a>
<?php if(isset($_SESSION['settlement_print'])):?>
<a href="?print_done=1" target="_blank" class="btn" style="font-size:14px;padding:12px 24px;background:#16a34a;color:white"><i class="fa fa-check"></i> Print Settled Report</a>
<?php endif;?>
</div></div></div>

<?php else:?><p style="text-align:center;color:#9ca3af;padding:20px">No unpaid bills 🎉</p><?php endif;?>
</div>
<?php endif;?>
</div>

<!-- A4 PRINT — UNSETTLED -->
<?php if($print_settle):?><script>window.onload=function(){window.print();}</script>
<div class="print-settlement">
<h1>AM BUTT AUTO</h1>
<h2>DUKANDAR OUTSTANDING REPORT</h2>
<div class="shop-info">
<p>FSD, Mansoorabad, Rozapark Main Road, near Street #7</p>
<p>📞 Regular: 0328-9921616 | Fancy: 0325-9921616</p>
</div>
<hr>
<p style="font-size:14px"><strong>Dukandar:</strong> <?php echo h($print_settle['dk']['name']);?> | <strong>Shop:</strong> <?php echo h($print_settle['dk']['shop_name']??'N/A');?> | <strong>Phone:</strong> <?php echo h($print_settle['dk']['phone']??'N/A');?></p>
<p style="font-size:12px;color:#555">Date: <?php echo h($print_settle['date']);?></p>
<hr>

<?php $bn=1; foreach($print_settle['bill_details'] as $bd): $b=$bd['bill']; $itms=$bd['items']; ?>
<div class="bill-block">
<div class="worker-line">#<?php echo $bn++;?> | 👤 <strong><?php echo h($b['worker_name']??'No Worker');?></strong></div>
<div class="bill-line">📋 <?php echo h($b['bill_no']);?> | <?php echo date('d-M h:i A',strtotime($b['created_at']));?></div>
<?php foreach($itms as $it): $lineTotal = $it['quantity'] * $it['sale_price']; ?>
<div class="prod-line">• <?php echo h($it['product_name']);?> — <?php echo number_format($it['quantity'],2);?> <?php echo h($it['unit']??'pcs');?> × Rs. <?php echo number_format($it['sale_price']);?> = <strong>Rs. <?php echo number_format($lineTotal, 2);?></strong></div>
<?php endforeach;?>
<div class="amount-line">💰 Bill Total: Rs. <?php echo number_format($b['grand_total']);?></div>
</div>
<?php endforeach;?>

<div class="total-block"><span>GRAND TOTAL</span><span>Rs. <?php echo number_format($print_settle['total']);?></span></div>

<div class="sign-row">
<div>____________________<br>Dukandar Signature</div>
<div>____________________<br>AM BUTT AUTO</div>
</div>
<div class="footer-text">شکریہ</div>
</div>
<?php endif;?>

<!-- A4 PRINT — SETTLED -->
<?php if($print_data):?><script>window.onload=function(){window.print();}</script>
<div class="print-settlement">
<h1>AM BUTT AUTO</h1>
<h2>DUKANDAR SETTLEMENT — PAID ✅</h2>
<div class="shop-info">
<p>FSD, Mansoorabad, Rozapark Main Road, near Street #7</p>
<p>📞 Regular: 0328-9921616 | Fancy: 0325-9921616</p>
</div>
<hr>
<p style="font-size:14px"><strong>Dukandar:</strong> <?php echo h($print_data['dk']['name']);?> | <strong>Shop:</strong> <?php echo h($print_data['dk']['shop_name']??'N/A');?> | <strong>Phone:</strong> <?php echo h($print_data['dk']['phone']??'N/A');?></p>
<p style="font-size:12px;color:#555">Date: <?php echo h($print_data['date']);?></p>
<hr>

<?php $bn=1; foreach($print_data['bill_details'] as $bd): $b=$bd['bill']; $itms=$bd['items']; ?>
<div class="bill-block">
<div class="worker-line">#<?php echo $bn++;?> | 👤 <strong><?php echo h($b['worker_name']??'No Worker');?></strong></div>
<div class="bill-line">📋 <?php echo h($b['bill_no']);?> | <?php echo date('d-M h:i A',strtotime($b['created_at']));?></div>
<?php foreach($itms as $it): $lineTotal = $it['quantity'] * $it['sale_price']; ?>
<div class="prod-line">• <?php echo h($it['product_name']);?> — <?php echo number_format($it['quantity'],2);?> <?php echo h($it['unit']??'pcs');?> × Rs. <?php echo number_format($it['sale_price']);?> = <strong>Rs. <?php echo number_format($lineTotal, 2);?></strong></div>
<?php endforeach;?>
<div class="amount-line">💰 Bill Total: Rs. <?php echo number_format($b['grand_total']);?></div>
</div>
<?php endforeach;?>

<div class="total-block"><span>GRAND TOTAL</span><span>Rs. <?php echo number_format($print_data['total']);?></span></div>
<div style="display:flex;justify-content:space-between;margin-top:10px;font-size:14px">
<span>Amount Received:</span><span>Rs. <?php echo number_format($print_data['received']);?></span>
</div>
<?php if($print_data['change'] > 0):?>
<div style="display:flex;justify-content:space-between;font-size:14px;color:#16a34a">
<span>Change Returned:</span><span>Rs. <?php echo number_format($print_data['change']);?></span>
</div>
<?php endif;?>

<div class="sign-row">
<div>____________________<br>Dukandar Signature</div>
<div>____________________<br>AM BUTT AUTO</div>
</div>
<div class="footer-text">شکریہ — Thank You</div>
</div>
<?php endif;?>
</body>
</html>