<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();
requireRole(['admin', 'cashier']);

$search = trim($_GET['search'] ?? '');
$page = max(1, intval($_GET['page'] ?? 1)); $perPage = 25; $offset = ($page - 1) * $perPage;
if ($search) {
    $countStmt = $conn->prepare("SELECT COUNT(*) as total FROM sales WHERE bill_no LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ?");
    $like = "%{$search}%"; $countStmt->bind_param("sss", $like, $like, $like); $countStmt->execute(); $total = $countStmt->get_result()->fetch_assoc()['total'];
} else { $total = $conn->query("SELECT COUNT(*) as total FROM sales")->fetch_assoc()['total']; }
$totalPages = ceil($total / $perPage);
if ($search) {
    $stmt = $conn->prepare("SELECT * FROM sales WHERE bill_no LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->bind_param("sssii", $like, $like, $like, $perPage, $offset); $stmt->execute(); $bills = $stmt->get_result();
} else {
    $stmt = $conn->prepare("SELECT * FROM sales ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->bind_param("ii", $perPage, $offset); $stmt->execute(); $bills = $stmt->get_result();
}
$reprint_bill = null;
if (isset($_GET['reprint'])) {
    $stmt2 = $conn->prepare("SELECT * FROM sales WHERE id = ?"); $stmt2->bind_param("i", intval($_GET['reprint'])); $stmt2->execute();
    $sale = $stmt2->get_result()->fetch_assoc();
    if ($sale) {
        $itemsStmt = $conn->prepare("SELECT si.*, p.name as product_name, p.sku, p.unit FROM sale_items si JOIN products p ON si.product_id=p.id WHERE si.sale_id=?");
        $itemsStmt->bind_param("i", $sale['id']); $itemsStmt->execute(); $items = $itemsStmt->get_result();
        $ritems = []; while($r = $items->fetch_assoc()) { $ritems[]=['name'=>$r['product_name'],'sku'=>$r['sku'],'unit'=>$r['unit'],'qty'=>$r['quantity'],'price'=>$r['sale_price']]; }
        $reprint_bill = ['bill_no'=>$sale['bill_no'],'customer_name'=>$sale['customer_name'],'customer_phone'=>$sale['customer_phone'],'items'=>$ritems,'sub_total'=>$sale['sub_total'],'discount'=>$sale['discount'],'grand_total'=>$sale['grand_total'],'date'=>date('d-M-Y h:i A',strtotime($sale['created_at']))];
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<title>All Bills - AM BIKE PARTS</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body{margin:0;font-family:'Segoe UI',Arial;background:#f4f6f9}
.topbar{background:#1f2937;color:white;padding:14px 25px;display:flex;justify-content:space-between;align-items:center}
.topbar .logo{display:flex;align-items:center;gap:10px;font-size:18px;font-weight:700}.topbar .logo i{color:#f59e0b;font-size:22px}
.container{padding:25px;max-width:1400px;margin:0 auto}
.card{background:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08);margin-bottom:20px}.card h3{margin:0 0 15px;color:#1f2937}
input{padding:10px;border:2px solid #e5e7eb;border-radius:6px;font-size:14px;box-sizing:border-box}
input:focus{outline:none;border-color:#f59e0b}
.btn{padding:10px 18px;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.btn-search{background:#3b82f6;color:white}.btn-reprint{background:#f59e0b;color:#1f2937;padding:6px 12px;font-size:11px}
table{width:100%;border-collapse:collapse}th{background:#f9fafb;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#6b7280;border-bottom:2px solid #e5e7eb;text-align:left}
td{padding:10px 12px;border-bottom:1px solid #f3f4f6;font-size:13px}
.search-row{display:flex;gap:10px;margin-bottom:15px}.search-row input{flex:1}
.page-row{display:flex;gap:8px;justify-content:center;margin-top:15px;align-items:center}
.page-row a,.page-row span{padding:6px 12px;border-radius:6px;font-size:13px;text-decoration:none;font-weight:600}
.page-row a{background:#e5e7eb;color:#4b5563}.page-row .active{background:#f59e0b;color:#1f2937}
@media print{body *{visibility:hidden}.print-area,.print-area *{visibility:visible}.print-area{position:absolute;left:0;top:0;width:100%;padding:20px}.print-area .print-header{text-align:center;border-bottom:2px dashed #ccc;padding-bottom:15px;margin-bottom:15px}.print-area .print-header h1{font-size:20px;margin:5px 0}.print-area .print-header p{font-size:11px;margin:3px 0;color:#444}.print-area table{width:100%;border-collapse:collapse;margin:15px 0}.print-area th{background:#eee;padding:8px;font-size:12px;border:1px solid #ddd}.print-area td{padding:8px;font-size:13px;border:1px solid #ddd}.print-area .print-total{font-size:18px;font-weight:700;text-align:right;padding:10px 0}.print-area .print-footer{text-align:center;font-size:11px;margin-top:20px;border-top:1px dashed #ccc;padding-top:15px}}
</style>
</head>
<body>
<div class="topbar"><div class="logo"><i class="fa-solid fa-motorcycle"></i> AM BIKE PARTS</div><div><a href="dashboard.php" style="color:#f59e0b;margin-right:15px;text-decoration:none">Dashboard</a><?php echo h($_SESSION['username']??'');?> | <a style="color:white" href="logout.php">Logout</a></div></div>
<div class="container">
<h2><i class="fa fa-list" style="color:#3b82f6"></i> All Bills</h2>
<div class="card"><h3>Search Bills</h3><form class="search-row"><input type="text" name="search" placeholder="Bill No, Customer Name, Phone..." value="<?php echo h($search);?>" autofocus><button type="submit" class="btn btn-search"><i class="fa fa-search"></i> Search</button><?php if($search):?><a href="bills_list.php" class="btn" style="background:#6b7280;color:white">Clear</a><?php endif;?></form></div>
<div class="card"><h3>Total Bills: <?php echo $total;?></h3>
<?php if($bills->num_rows > 0):?>
<table><thead><tr><th>Bill No</th><th>Date</th><th>Customer</th><th>Phone</th><th>Sub-Total</th><th>Discount</th><th>Grand Total</th><th>Actions</th></tr></thead><tbody>
<?php while($bill = $bills->fetch_assoc()):?>
<tr><td style="font-family:monospace;font-size:12px"><strong><?php echo h($bill['bill_no']);?></strong></td><td><?php echo date('d-M-Y h:i A', strtotime($bill['created_at']));?></td><td><?php echo h($bill['customer_name'] ?: '-');?></td><td><?php echo h($bill['customer_phone'] ?: '-');?></td><td>Rs. <?php echo number_format($bill['sub_total']);?></td><td><?php echo $bill['discount'] > 0 ? 'Rs. '.number_format($bill['discount']) : '-';?></td><td><strong>Rs. <?php echo number_format($bill['grand_total']);?></strong></td><td><a href="?reprint=<?php echo $bill['id'];?>" class="btn btn-reprint"><i class="fa fa-print"></i> Reprint</a></td></tr>
<?php endwhile;?></tbody></table>
<?php if($totalPages > 1):?><div class="page-row"><?php if($page>1):?><a href="?page=<?php echo $page-1;?>&search=<?php echo urlencode($search);?>">← Prev</a><?php endif;?><span>Page <?php echo $page;?> of <?php echo $totalPages;?></span><?php if($page<$totalPages):?><a href="?page=<?php echo $page+1;?>&search=<?php echo urlencode($search);?>">Next →</a><?php endif;?></div><?php endif;?>
<?php else:?><p style="text-align:center;color:#9ca3af;padding:30px">No bills found</p><?php endif;?>
</div></div>
<?php if($reprint_bill):?><script>window.onload=function(){window.print();}</script>
<div class="print-area"><div class="print-header">
<img src="uploads/logo.png" style="max-width:80px;height:auto;display:block;margin:0 auto" alt="Logo"><h1>AM BUTT AUTO</h1><p>Bike Parts Specialist</p><p>FSD, Mansoorabad, Rozapark Main Road, near Street #7</p><p>📞 Regular: 0328-9921616 | Fancy: 0325-9921616</p><hr>
<p>Bill No: <strong><?php echo h($reprint_bill['bill_no']);?></strong> | Date: <?php echo h($reprint_bill['date']);?> (PKT) | <span style="color:#dc2626">DUPLICATE</span></p>
<?php if($reprint_bill['customer_name']):?><p>Customer: <?php echo h($reprint_bill['customer_name']);?> | Phone: <?php echo h($reprint_bill['customer_phone']);?></p><?php endif;?></div>
<table><thead><tr><th>#</th><th>Product</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead><tbody>
<?php $i=1;foreach($reprint_bill['items'] as $item):?>
<tr><td><?php echo $i++;?></td><td><?php echo h($item['name']);?> <small>(<?php echo h($item['unit']??'');?>)</small></td><td><?php echo $item['qty'];?></td><td>Rs. <?php echo number_format($item['price']);?></td><td>Rs. <?php echo number_format($item['price']*$item['qty']);?></td></tr>
<?php endforeach;?></tbody></table>
<div style="text-align:right;font-size:14px;font-weight:600">Sub-Total: Rs. <?php echo number_format($reprint_bill['sub_total'],2);?></div>
<?php if($reprint_bill['discount']>0):?><div style="text-align:right;font-size:14px;color:#dc2626;font-weight:600">Discount: -Rs. <?php echo number_format($reprint_bill['discount'],2);?></div><?php endif;?>
<div class="print-total">Grand Total: Rs. <?php echo number_format($reprint_bill['grand_total'],2);?></div>
<div class="print-footer"><p style="color:#dc2626;font-weight:700">--- DUPLICATE COPY ---</p><p style="font-size:14px;font-weight:700">واپسی اور تبدیلی کی پالیسی:</p><p style="font-size:12px">❖ پراڈکٹ خراب ہو چکی ہو</p><p style="font-size:12px">❖ پراڈکٹ استعمال شدہ ہو</p><p style="font-size:12px">❖ پراڈکٹ کی پیکنگ کھلی ہوئی ہو</p><p style="font-size:12px">صرف 7 دنوں کے اندر</p><p style="font-size:14px;font-weight:700">شکریہ</p></div></div>
<?php endif;?></body></html>