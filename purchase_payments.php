<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();
requireRole(['admin']);

$success = ""; $error = "";

// ========== ADD PAYMENT ==========
if (isset($_POST['add_payment'])) {
    $purchase_id = intval($_POST['purchase_id']);
    $amount = floatval($_POST['amount']);
    $method = $_POST['payment_method'] ?? 'Cash';
    $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
    $notes = trim($_POST['notes'] ?? '');

    if ($purchase_id <= 0 || $amount <= 0) {
        $error = "Select purchase & valid amount!";
    } else {
        $p = $conn->query("SELECT * FROM purchases WHERE id = $purchase_id")->fetch_assoc();
        if ($p) {
            $newPaid = $p['paid_amount'] + $amount;
            $total = $p['total_amount'];
            $newStatus = ($newPaid >= $total) ? 'paid' : 'partial';

            $conn->begin_transaction();
            try {
                $conn->query("INSERT INTO purchase_payments (purchase_id, amount, payment_method, payment_date, notes) VALUES ($purchase_id, $amount, '$method', '$payment_date', '" . $conn->real_escape_string($notes) . "')");
                $conn->query("UPDATE purchases SET paid_amount = $newPaid, payment_status = '$newStatus' WHERE id = $purchase_id");
                $conn->commit();
                $success = "Payment of Rs. " . number_format($amount) . " recorded ✅ | Remaining: Rs. " . number_format(max(0, $total - $newPaid));
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Failed: " . $e->getMessage();
            }
        }
    }
}

// ========== DELETE PAYMENT ==========
if (isset($_GET['delete_payment'])) {
    $pid = intval($_GET['delete_payment']);
    $pay = $conn->query("SELECT * FROM purchase_payments WHERE id = $pid")->fetch_assoc();
    if ($pay) {
        $conn->begin_transaction();
        try {
            $conn->query("UPDATE purchases SET paid_amount = paid_amount - {$pay['amount']} WHERE id = {$pay['purchase_id']}");
            // Update status
            $p = $conn->query("SELECT * FROM purchases WHERE id = {$pay['purchase_id']}")->fetch_assoc();
            $newStatus = ($p['paid_amount'] <= 0) ? 'unpaid' : (($p['paid_amount'] >= $p['total_amount']) ? 'paid' : 'partial');
            $conn->query("UPDATE purchases SET payment_status = '$newStatus' WHERE id = {$pay['purchase_id']}");
            $conn->query("DELETE FROM purchase_payments WHERE id = $pid");
            $conn->commit();
            $success = "Payment deleted ✅";
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Failed: " . $e->getMessage();
        }
    }
}

// ========== LISTS ==========
$filter = $_GET['filter'] ?? 'unpaid';
$where = ['unpaid' => "(p.payment_status='unpaid' OR p.payment_status='partial')", 'paid' => "p.payment_status='paid'", 'all' => "1=1"][$filter] ?? "1=1";

$purchases = $conn->query("
    SELECT p.*, IFNULL(SUM(b.quantity_total * b.purchase_price), 0) as calc_total
    FROM purchases p
    JOIN batches b ON p.id = b.purchase_id
    WHERE $where
    GROUP BY p.id
    ORDER BY p.purchase_date DESC
");

// Totals
$totals = $conn->query("
    SELECT
        IFNULL(SUM(CASE WHEN p.payment_status IN ('unpaid','partial') THEN p.total_amount - p.paid_amount ELSE 0 END), 0) as outstanding,
        IFNULL(SUM(p.total_amount), 0) as total_all,
        IFNULL(SUM(p.paid_amount), 0) as paid_all
    FROM purchases p
")->fetch_assoc();

// View single purchase payments
$view_purchase = null; $view_payments = [];
if (isset($_GET['view'])) {
    $vid = intval($_GET['view']);
    $view_purchase = $conn->query("SELECT p.*, IFNULL(SUM(b.quantity_total * b.purchase_price), 0) as calc_total FROM purchases p JOIN batches b ON p.id = b.purchase_id WHERE p.id = $vid GROUP BY p.id")->fetch_assoc();
    if ($view_purchase) {
        $view_payments = $conn->query("SELECT * FROM purchase_payments WHERE purchase_id = $vid ORDER BY payment_date DESC, id DESC");
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Purchase Payments - AM BIKE PARTS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body{margin:0;font-family:'Segoe UI',Arial;background:#f4f6f9}
        .topbar{background:#1f2937;color:white;padding:14px 25px;display:flex;justify-content:space-between;align-items:center}
        .topbar .logo{display:flex;align-items:center;gap:10px;font-size:18px;font-weight:700}.topbar .logo i{color:#f59e0b;font-size:22px}
        .container{padding:25px;max-width:1300px;margin:0 auto}
        .card{background:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08);margin-bottom:20px}.card h3{margin:0 0 15px;color:#1f2937}
        input,select,textarea{width:100%;padding:10px 12px;border:2px solid #e5e7eb;border-radius:6px;font-size:14px;box-sizing:border-box;margin:4px 0 10px}
        input:focus,select:focus,textarea:focus{outline:none;border-color:#f59e0b}
        .btn{padding:10px 18px;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
        .btn-save{background:#16a34a;color:white}.btn-pay{background:#f59e0b;color:#1f2937}.btn-view{background:#3b82f6;color:white}.btn-del{background:#ef4444;color:white}
        .success{background:#dcfce7;color:#16a34a;padding:12px 16px;border-radius:6px;margin-bottom:15px}
        .error{background:#fef2f2;color:#dc2626;padding:12px 16px;border-radius:6px;margin-bottom:15px}
        table{width:100%;border-collapse:collapse}th{background:#f9fafb;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#6b7280;border-bottom:2px solid #e5e7eb;text-align:left}
        td{padding:10px 12px;border-bottom:1px solid #f3f4f6;font-size:13px}
        .filter-row{display:flex;gap:10px;margin-bottom:15px}
        .filter-row a{padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-decoration:none;background:#e5e7eb;color:#4b5563}
        .filter-row a.active{background:#f59e0b;color:#1f2937}
        .summary-box{background:#fef3c7;padding:20px;border-radius:12px;text-align:center;margin-bottom:20px}
        .summary-box .amount{font-size:32px;font-weight:800;color:#92400e}
        .stats-row{display:grid;grid-template-columns:repeat(3,1fr);gap:15px;margin-bottom:20px}
        .stat-card{padding:15px;border-radius:8px;text-align:center}.stat-card .val{font-size:24px;font-weight:700}.stat-card .lbl{font-size:11px;color:#6b7280}
        .stat-red{background:#fef2f2}.stat-red .val{color:#dc2626}
        .stat-green{background:#f0fdf4}.stat-green .val{color:#16a34a}
        .stat-blue{background:#eff6ff}.stat-blue .val{color:#3b82f6}
        .status-unpaid{color:#dc2626;font-weight:600}.status-partial{color:#f59e0b;font-weight:600}.status-paid{color:#16a34a;font-weight:600}
        .modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:999;align-items:center;justify-content:center}
        .modal-content{background:white;padding:25px;border-radius:12px;width:90%;max-width:450px}
        .lbl{font-size:11px;color:#6b7280;text-transform:uppercase;font-weight:600;display:block;margin-bottom:3px}
    </style>
</head>
<body>
<div class="topbar"><div class="logo"><i class="fa-solid fa-motorcycle"></i> AM BIKE PARTS</div><div><a href="dashboard.php" style="color:#f59e0b;margin-right:15px;text-decoration:none">Dashboard</a><?php echo h($_SESSION['username']??'');?> | <a style="color:white" href="logout.php">Logout</a></div></div>
<div class="container">
<h2><i class="fa fa-truck" style="color:#f59e0b"></i> Purchase Payments</h2>
<?php if($success):?><div class="success"><?php echo h($success);?></div><?php endif;?>
<?php if($error):?><div class="error"><?php echo h($error);?></div><?php endif;?>

<!-- SUMMARY -->
<div class="stats-row">
    <div class="stat-card stat-red"><div class="val">Rs. <?php echo number_format($totals['outstanding']);?></div><div class="lbl">Outstanding</div></div>
    <div class="stat-card stat-green"><div class="val">Rs. <?php echo number_format($totals['paid_all']);?></div><div class="lbl">Total Paid</div></div>
    <div class="stat-card stat-blue"><div class="val">Rs. <?php echo number_format($totals['total_all']);?></div><div class="lbl">Total Purchases</div></div>
</div>

<!-- PURCHASES LIST -->
<div class="card">
<div class="filter-row">
    <a href="?filter=unpaid" class="<?php echo $filter==='unpaid'?'active':'';?>"><i class="fa fa-clock"></i> Pending</a>
    <a href="?filter=paid" class="<?php echo $filter==='paid'?'active':'';?>"><i class="fa fa-check-circle"></i> Paid</a>
    <a href="?filter=all" class="<?php echo $filter==='all'?'active':'';?>"><i class="fa fa-list"></i> All</a>
</div>

<table><thead><tr><th>ID</th><th>Supplier</th><th>Date</th><th>Total</th><th>Paid</th><th>Remaining</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php while($p = $purchases->fetch_assoc()): $remaining = max(0, $p['total_amount'] - $p['paid_amount']);?>
<tr>
    <td>#<?php echo $p['id'];?></td>
    <td><strong><?php echo h($p['supplier_name']??'Unknown');?></strong></td>
    <td><?php echo $p['purchase_date'];?></td>
    <td>Rs. <?php echo number_format($p['total_amount']);?></td>
    <td>Rs. <?php echo number_format($p['paid_amount']);?></td>
    <td style="color:<?php echo $remaining>0?'#dc2626':'#16a34a';?>;font-weight:700">Rs. <?php echo number_format($remaining);?></td>
    <td class="status-<?php echo $p['payment_status'];?>"><?php echo strtoupper($p['payment_status']);?></td>
    <td>
        <a href="?view=<?php echo $p['id'];?>" class="btn btn-view" style="padding:6px 10px;font-size:11px"><i class="fa fa-eye"></i> History</a>
        <?php if($remaining > 0):?>
        <button onclick="openPayModal(<?php echo $p['id'];?>, <?php echo $remaining;?>)" class="btn btn-pay" style="padding:6px 10px;font-size:11px"><i class="fa fa-money-bill"></i> Pay</button>
        <?php endif;?>
    </td>
</tr>
<?php endwhile;?>
<?php if($purchases->num_rows===0):?><tr><td colspan="8" style="text-align:center;color:#9ca3af;padding:30px">No purchases found</td></tr><?php endif;?>
</tbody></table></div>

<!-- VIEW PAYMENT HISTORY -->
<?php if($view_purchase): $vRemain = max(0, $view_purchase['total_amount'] - $view_purchase['paid_amount']);?>
<div class="card"><h3>Purchase #<?php echo $view_purchase['id'];?> — <?php echo h($view_purchase['supplier_name']??'Unknown');?> (<?php echo $view_purchase['purchase_date'];?>)</h3>
<div class="stats-row" style="margin-bottom:15px">
    <div class="stat-card stat-blue"><div class="val">Rs. <?php echo number_format($view_purchase['total_amount']);?></div><div class="lbl">Total</div></div>
    <div class="stat-card stat-green"><div class="val">Rs. <?php echo number_format($view_purchase['paid_amount']);?></div><div class="lbl">Paid</div></div>
    <div class="stat-card stat-red"><div class="val">Rs. <?php echo number_format($vRemain);?></div><div class="lbl">Remaining</div></div>
</div>

<h4 style="margin:10px 0">Payment History (<?php echo $view_payments->num_rows;?>)</h4>
<?php if($view_payments->num_rows > 0):?>
<table><thead><tr><th>#</th><th>Amount</th><th>Method</th><th>Date</th><th>Notes</th><th></th></tr></thead><tbody>
<?php $n=1; while($vp = $view_payments->fetch_assoc()):?>
<tr><td><?php echo $n++;?></td><td><strong>Rs. <?php echo number_format($vp['amount']);?></strong></td><td><?php echo h($vp['payment_method']);?></td><td><?php echo $vp['payment_date'];?></td><td><?php echo h($vp['notes']??'-');?></td><td><a href="?delete_payment=<?php echo $vp['id'];?>&view=<?php echo $view_purchase['id'];?>" class="btn btn-del" style="padding:4px 8px;font-size:10px" onclick="return confirm('Delete this payment?')"><i class="fa fa-trash"></i></a></td></tr>
<?php endwhile;?></tbody></table>
<?php else:?><p style="color:#9ca3af;text-align:center">No payments yet</p><?php endif;?>

<?php if($vRemain > 0):?>
<div style="margin-top:15px"><button onclick="openPayModal(<?php echo $view_purchase['id'];?>, <?php echo $vRemain;?>)" class="btn btn-pay"><i class="fa fa-plus"></i> Add Payment</button></div>
<?php endif;?>
</div>
<?php endif;?>
</div>

<!-- PAY MODAL -->
<div class="modal" id="payModal">
    <div class="modal-content">
        <h3 style="margin:0 0 15px"><i class="fa fa-money-bill"></i> Record Payment</h3>
        <form method="POST">
            <input type="hidden" name="purchase_id" id="pay_purchase_id">
            <span class="lbl">Remaining: <strong style="color:#dc2626" id="pay_remain_label">Rs. 0</strong></span>
            <span class="lbl">Amount *</span>
            <input type="number" step="0.01" name="amount" id="pay_amount" required>
            <span class="lbl">Payment Method</span>
            <select name="payment_method">
                <option value="Cash">Cash</option>
                <option value="Bank Transfer">Bank Transfer</option>
                <option value="Other">Other</option>
            </select>
            <span class="lbl">Payment Date</span>
            <input type="date" name="payment_date" value="<?php echo date('Y-m-d');?>">
            <span class="lbl">Notes</span>
            <input type="text" name="notes" placeholder="Optional">
            <div style="margin-top:15px;display:flex;gap:10px">
                <button type="submit" name="add_payment" class="btn btn-save" style="flex:1"><i class="fa fa-check"></i> Save Payment</button>
                <button type="button" onclick="document.getElementById('payModal').style.display='none'" class="btn btn-del">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openPayModal(id, remaining) {
    document.getElementById('payModal').style.display = 'flex';
    document.getElementById('pay_purchase_id').value = id;
    document.getElementById('pay_remain_label').textContent = 'Rs. ' + remaining.toLocaleString('en',{minimumFractionDigits:2});
    document.getElementById('pay_amount').value = remaining;
    document.getElementById('pay_amount').max = remaining;
}
document.getElementById('payModal').addEventListener('click', function(e){ if(e.target === this) this.style.display = 'none'; });
</script>
</body>
</html>