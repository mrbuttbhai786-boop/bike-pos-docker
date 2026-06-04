<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();
requireRole(['admin', 'cashier']);

$success = ""; $error = "";

// Convert to bill
if (isset($_POST['convert_to_bill'])) {
    $quote_id = intval($_POST['quotation_id']);
    $quote = $conn->query("SELECT * FROM quotations WHERE id = $quote_id")->fetch_assoc();
    if ($quote && $quote['status'] === 'pending') {
        $bill_no = "INV-" . time(); $total_cost = 0;
        $items = $conn->query("SELECT * FROM quotation_items WHERE quotation_id = $quote_id");
        $stockOk = true;
        while ($it = $items->fetch_assoc()) {
            $stock = $conn->query("SELECT IFNULL(SUM(quantity_remaining),0) as s FROM batches WHERE product_id = {$it['product_id']}")->fetch_assoc()['s'];
            if ($stock < $it['quantity']) { $stockOk = false; $error = "Not enough stock: " . h($it['product_name']); break; }
        }
        if ($stockOk) {
            $items->data_seek(0);
            $conn->begin_transaction();
            try {
                $stmt = $conn->prepare("INSERT INTO sales (bill_no, customer_name, customer_phone, sub_total, discount, grand_total, total_cost, created_by) VALUES (?, ?, ?, ?, ?, ?, 0, ?)");
                $stmt->bind_param("sssdddi", $bill_no, $quote['customer_name'], $quote['customer_phone'], $quote['sub_total'], $quote['discount'], $quote['grand_total'], $_SESSION['user_id']);
                $stmt->execute(); $sale_id = $stmt->insert_id;
                while ($it = $items->fetch_assoc()) {
                    $qty = $it['quantity']; $remaining = $qty;
                    $batches = $conn->query("SELECT * FROM batches WHERE product_id = {$it['product_id']} AND quantity_remaining > 0 ORDER BY purchase_date ASC");
                    while ($batch = $batches->fetch_assoc()) {
                        if ($remaining <= 0) break;
                        $deduct = min($remaining, $batch['quantity_remaining']);
                        $conn->query("UPDATE batches SET quantity_remaining = quantity_remaining - $deduct WHERE id = {$batch['id']}");
                        $conn->query("INSERT INTO sale_items (sale_id, product_id, batch_id, quantity, sale_price, purchase_price, total) VALUES ($sale_id, {$it['product_id']}, {$batch['id']}, $deduct, {$it['sale_price']}, {$batch['purchase_price']}, " . ($deduct * $it['sale_price']) . ")");
                        $total_cost += $deduct * $batch['purchase_price']; $remaining -= $deduct;
                    }
                }
                $conn->query("UPDATE sales SET total_cost = $total_cost WHERE id = $sale_id");
                $conn->query("UPDATE quotations SET status = 'converted' WHERE id = $quote_id");
                $conn->commit();
                $success = "Converted to Bill #" . h($bill_no) . " ✅";
            } catch (Exception $e) { $conn->rollback(); $error = "Failed: " . $e->getMessage(); }
        }
    }
}

if (isset($_GET['cancel'])) { $conn->query("UPDATE quotations SET status = 'cancelled' WHERE id = " . intval($_GET['cancel'])); $success = "Cancelled ✅"; }
if (isset($_GET['delete'])) { $conn->query("DELETE FROM quotations WHERE id = " . intval($_GET['delete'])); $success = "Deleted ✅"; }

$filter = $_GET['filter'] ?? 'pending';
if ($filter === 'cancelled') {
    $quotes = $conn->query("SELECT * FROM quotations WHERE status = 'cancelled' ORDER BY created_at DESC LIMIT 50");
} else {
    $quotes = $conn->query("SELECT * FROM quotations WHERE status = 'pending' ORDER BY created_at DESC");
}
$pendingCount = $conn->query("SELECT COUNT(*) as c FROM quotations WHERE status='pending'")->fetch_assoc()['c'];
$cancelledCount = $conn->query("SELECT COUNT(*) as c FROM quotations WHERE status='cancelled'")->fetch_assoc()['c'];

$view_quote = null; $view_items = [];
if (isset($_GET['view']) && !isset($_GET['print'])) {
    $vid = intval($_GET['view']);
    $view_quote = $conn->query("SELECT * FROM quotations WHERE id = $vid")->fetch_assoc();
    if ($view_quote) { $view_items = $conn->query("SELECT * FROM quotation_items WHERE quotation_id = $vid"); }
}

$print_quote = null; $print_items = [];
if (isset($_GET['print']) && isset($_GET['view'])) {
    $pid = intval($_GET['view']);
    $print_quote = $conn->query("SELECT * FROM quotations WHERE id = $pid")->fetch_assoc();
    if ($print_quote) { $print_items = $conn->query("SELECT * FROM quotation_items WHERE quotation_id = $pid"); }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Quotations - AM BIKE PARTS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body{margin:0;font-family:'Segoe UI',Arial;background:#f4f6f9}
        .topbar{background:#1f2937;color:white;padding:14px 25px;display:flex;justify-content:space-between;align-items:center}
        .topbar .logo{display:flex;align-items:center;gap:10px;font-size:18px;font-weight:700}.topbar .logo i{color:#f59e0b;font-size:22px}
        .container{padding:25px;max-width:1200px;margin:0 auto}
        .card{background:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08);margin-bottom:20px}.card h3{margin:0 0 15px;color:#1f2937}
        .btn{padding:10px 18px;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
        .btn-convert{background:#16a34a;color:white}.btn-cancel{background:#f59e0b;color:#1f2937}.btn-del{background:#ef4444;color:white}.btn-view{background:#3b82f6;color:white}.btn-print{background:#8b5cf6;color:white}
        .success{background:#dcfce7;color:#16a34a;padding:12px 16px;border-radius:6px;margin-bottom:15px}
        .error{background:#fef2f2;color:#dc2626;padding:12px 16px;border-radius:6px;margin-bottom:15px}
        table{width:100%;border-collapse:collapse}th{background:#f9fafb;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#6b7280;border-bottom:2px solid #e5e7eb;text-align:left}
        td{padding:10px 12px;border-bottom:1px solid #f3f4f6;font-size:13px}
        .filter-row{display:flex;gap:10px;margin-bottom:15px}.filter-row a{padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-decoration:none;background:#e5e7eb;color:#4b5563}
        .filter-row a.active{background:#f59e0b;color:#1f2937}

        /* PRINT — BARA BOLD */
        @media print {
            @page { size: 80mm auto; margin: 0; }
            body * { visibility: hidden; }
            .print-quote, .print-quote * { visibility: visible; }
            .print-quote {
                position: absolute; left: 0; top: 0; width: 80mm; padding: 3mm;
                font-family: Arial, sans-serif; color: #000;
            }
            .print-quote .p-center { text-align: center; }
            .print-quote .p-logo { max-width: 32mm; height: auto; margin: 0 auto 3mm; display: block; }
            .print-quote .p-shop { font-size: 22px; font-weight: 900; text-align: center; margin: 3mm 0 2mm; letter-spacing: 1px; }
            .print-quote .p-addr { font-size: 12px; text-align: center; margin: 1mm 0; line-height: 1.5; font-weight: 700; }
            .print-quote .p-divider { border: none; border-top: 2px dashed #000; margin: 4mm 0; }
            .print-quote .p-watermark {
                border: 3px solid #000; text-align: center; padding: 6mm 3mm; margin: 5mm 0;
                font-size: 18px; font-weight: 900; letter-spacing: 2px;
            }
            .print-quote .p-info { font-size: 13px; margin: 2mm 0; line-height: 1.8; font-weight: 700; }
            .print-quote .p-info b { font-size: 14px; }
            .print-quote .p-table { width: 100%; border-collapse: collapse; margin: 4mm 0; }
            .print-quote .p-table th { font-size: 12px; font-weight: 900; border-bottom: 2px solid #000; padding: 3mm 2mm; text-align: left; }
            .print-quote .p-table th.r { text-align: right; }
            .print-quote .p-table td { font-size: 12px; font-weight: 700; padding: 3mm 2mm; border-bottom: 1px solid #999; vertical-align: top; word-break: break-word; }
            .print-quote .p-table td.r { text-align: right; white-space: nowrap; }
            .print-quote .p-total { font-size: 20px; font-weight: 900; text-align: right; padding: 5mm 0; margin-top: 3mm; border-top: 3px solid #000; border-bottom: 3px solid #000; }
        }
    </style>
</head>
<body>
<div class="topbar"><div class="logo"><i class="fa-solid fa-motorcycle"></i> AM BIKE PARTS</div><div><a href="dashboard.php" style="color:#f59e0b;margin-right:15px;text-decoration:none">Dashboard</a><?php echo h($_SESSION['username']??'');?> | <a style="color:white" href="logout.php">Logout</a></div></div>
<div class="container">
<h2><i class="fa fa-file-alt" style="color:#f59e0b"></i> Quotations</h2>
<?php if($success):?><div class="success"><?php echo h($success);?></div><?php endif;?>
<?php if($error):?><div class="error"><?php echo h($error);?></div><?php endif;?>

<div class="card">
<div class="filter-row">
<a href="?filter=pending" class="<?php echo $filter==='pending'?'active':'';?>"><i class="fa fa-clock"></i> Pending (<?php echo $pendingCount;?>)</a>
<a href="?filter=cancelled" class="<?php echo $filter==='cancelled'?'active':'';?>"><i class="fa fa-times-circle"></i> Cancelled (<?php echo $cancelledCount;?>)</a>
</div>

<table><thead><tr><th>Quote No</th><th>Date</th><th>Customer</th><th>Amount</th><th>Actions</th></tr></thead><tbody>
<?php while($q = $quotes->fetch_assoc()): $c = $conn->query("SELECT COUNT(*) as c FROM quotation_items WHERE quotation_id = {$q['id']}")->fetch_assoc()['c'];?>
<tr>
<td style="font-family:monospace;font-size:12px"><strong><?php echo h($q['quote_no']);?></strong></td>
<td><?php echo date('d-M h:i A',strtotime($q['created_at']));?></td>
<td><?php echo h($q['customer_name']?:'-');?></td>
<td><strong>Rs. <?php echo number_format($q['grand_total']);?></strong> <small>(<?php echo $c;?> items)</small></td>
<td>
<a href="?view=<?php echo $q['id'];?>" class="btn btn-view" style="padding:6px 10px;font-size:11px"><i class="fa fa-eye"></i></a>
<a href="?view=<?php echo $q['id'];?>&print=1" target="_blank" class="btn btn-print" style="padding:6px 10px;font-size:11px"><i class="fa fa-print"></i></a>
<?php if($q['status']==='pending'):?>
<form method="POST" style="display:inline"><input type="hidden" name="quotation_id" value="<?php echo $q['id'];?>"><button type="submit" name="convert_to_bill" class="btn btn-convert" style="padding:6px 10px;font-size:11px" onclick="return confirm('Convert? Stock will deduct!')"><i class="fa fa-exchange-alt"></i></button></form>
<a href="?cancel=<?php echo $q['id'];?>" class="btn btn-cancel" style="padding:6px 10px;font-size:11px" onclick="return confirm('Cancel?')">✕</a>
<?php endif;?>
<a href="?delete=<?php echo $q['id'];?>" class="btn btn-del" style="padding:6px 10px;font-size:11px" onclick="return confirm('Delete?')">🗑</a>
</td></tr>
<?php endwhile;?>
<?php if($quotes->num_rows===0):?><tr><td colspan="5" style="text-align:center;color:#9ca3af;padding:30px">No <?php echo h($filter);?> quotations</td></tr><?php endif;?>
</tbody></table></div>

<?php if($view_quote):?>
<div class="card"><h3>Quote: <?php echo h($view_quote['quote_no']);?> | <?php echo h($view_quote['customer_name']?:'No Customer');?></h3>
<table><thead><tr><th>#</th><th>Product</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead><tbody>
<?php $i=1; while($item = $view_items->fetch_assoc()):?>
<tr><td><?php echo $i++;?></td><td><?php echo h($item['product_name']);?></td><td><?php echo number_format($item['quantity'],2);?></td><td>Rs. <?php echo number_format($item['sale_price']);?></td><td><strong>Rs. <?php echo number_format($item['total']);?></strong></td></tr>
<?php endwhile;?>
<tr style="background:#fef3c7;font-weight:700"><td colspan="4" style="text-align:right">Total</td><td>Rs. <?php echo number_format($view_quote['grand_total']);?></td></tr>
</tbody></table>
<?php if($view_quote['status']==='pending'):?>
<div style="margin-top:15px;display:flex;gap:10px">
<form method="POST"><input type="hidden" name="quotation_id" value="<?php echo $view_quote['id'];?>"><button type="submit" name="convert_to_bill" class="btn btn-convert" onclick="return confirm('Convert? Stock will deduct!')"><i class="fa fa-exchange-alt"></i> Convert to Bill</button></form>
<a href="?cancel=<?php echo $view_quote['id'];?>" class="btn btn-cancel"><i class="fa fa-times"></i> Cancel</a>
</div>
<?php endif;?>
</div>
<?php endif;?>
</div>

<!-- PRINT -->
<?php if($print_quote):?><script>window.onload=function(){window.print();}</script>
<div class="print-quote">
    <div class="p-center"><img src="uploads/logo.png" class="p-logo" alt="Logo" onerror="this.style.display='none'"></div>
    <div class="p-shop">AM BUTT AUTO</div>
    <div class="p-addr">FSD, Mansoorabad, Rozapark Main Road<br>📞 0328-9921616 | 0325-9921616</div>
    <div class="p-divider"></div>
    <div class="p-watermark">ESTIMATE ONLY<br>NOT PAID - NO PURCHASE</div>
    <div class="p-divider"></div>
    <div class="p-info">
        <b>Quote:</b> <?php echo h($print_quote['quote_no']);?><br>
        <b>Date:</b> <?php echo date('d-M-Y h:i A',strtotime($print_quote['created_at']));?>
        <?php if($print_quote['customer_name']):?><br><b>Customer:</b> <?php echo h($print_quote['customer_name']);?> | <?php echo h($print_quote['customer_phone']);?><?php endif;?>
    </div>
    <div class="p-divider"></div>
    <table class="p-table"><thead><tr><th>Item</th><th class="r">Qty</th><th class="r">Rate</th><th class="r">Total</th></tr></thead><tbody>
    <?php $i=1;while($it = $print_items->fetch_assoc()):?>
    <tr><td><?php echo $i++;?>. <?php echo h($it['product_name']);?></td><td class="r"><?php echo number_format($it['quantity'],2);?></td><td class="r">Rs. <?php echo number_format($it['sale_price']);?></td><td class="r">Rs. <?php echo number_format($it['total']);?></td></tr>
    <?php endwhile;?></tbody></table>
    <div class="p-total">TOTAL: Rs. <?php echo number_format($print_quote['grand_total']);?></div>
    <div class="p-divider"></div>
    <div style="text-align:center;font-size:11px;font-weight:700;line-height:2.0">
        یہ صرف تخمینہ ہے<br>کوئی خریداری نہیں ہوئی<br>
        This is an estimate only<br>No items purchased
    </div>
    <p style="text-align:center;font-size:14px;font-weight:900;margin-top:5mm">شکریہ</p>
</div>
<?php endif;?>
</body>
</html>