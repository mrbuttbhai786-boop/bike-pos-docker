<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();
requireRole(['admin', 'storekeeper']);

if (!isset($_SESSION['purchase_cart'])) { $_SESSION['purchase_cart'] = []; }
if (!isset($_SESSION['supplier_name'])) { $_SESSION['supplier_name'] = ''; }
if (!isset($_SESSION['purchase_date'])) { $_SESSION['purchase_date'] = date('Y-m-d'); }

$success = ""; $error = "";

if (isset($_POST['save_purchase'])) {
    $supplier = trim($_POST['supplier']); $date = $_POST['date'];
    if (empty($_SESSION['purchase_cart'])) { $error = "Add at least one product!"; }
    elseif (empty($supplier)) { $error = "Supplier name required!"; }
    else {
        $total_amount = 0;
        foreach ($_SESSION['purchase_cart'] as $pid => $item) { $total_amount += $item['qty'] * $item['price']; }

        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("INSERT INTO purchases (supplier_name, payment_status, total_amount, paid_amount, purchase_date) VALUES (?, 'unpaid', ?, 0, ?)");
            $stmt->bind_param("sds", $supplier, $total_amount, $date); $stmt->execute();
            $purchase_id = $stmt->insert_id;

            foreach ($_SESSION['purchase_cart'] as $pid => $item) {
                $stmt2 = $conn->prepare("INSERT INTO batches (product_id, purchase_id, purchase_price, quantity_total, quantity_remaining, purchase_date) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt2->bind_param("iiddss", $pid, $purchase_id, $item['price'], $item['qty'], $item['qty'], $date);
                $stmt2->execute();
            }
            $conn->commit();
            $_SESSION['purchase_cart'] = []; $_SESSION['supplier_name'] = ''; $_SESSION['purchase_date'] = date('Y-m-d');
            $success = "Purchase saved ✅ | Total: Rs. " . number_format($total_amount);
        } catch (Exception $e) { $conn->rollback(); $error = "Failed: " . $e->getMessage(); }
    }
}
if (isset($_GET['remove'])) { unset($_SESSION['purchase_cart'][intval($_GET['remove'])]); header("Location: stock_add.php"); exit(); }
?>
<!DOCTYPE html>
<html>
<head>
<title>Add Stock - AM BIKE PARTS</title>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
.btn-save{background:#16a34a;color:white}.btn-add{background:#f59e0b;color:#1f2937}.btn-del{background:#ef4444;color:white}
.success{background:#dcfce7;color:#16a34a;padding:12px 16px;border-radius:6px;margin-bottom:15px}
.error{background:#fef2f2;color:#dc2626;padding:12px 16px;border-radius:6px;margin-bottom:15px}
table{width:100%;border-collapse:collapse}th{background:#f9fafb;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#6b7280;border-bottom:2px solid #e5e7eb;text-align:left}
td{padding:10px 12px;border-bottom:1px solid #f3f4f6;font-size:13px}
.result-box{border:1px solid #e5e7eb;border-radius:0 0 6px 6px;max-height:180px;overflow-y:auto;margin-top:-10px;margin-bottom:10px;display:none}
.result-box.show{display:block}.item{padding:10px 14px;cursor:pointer;border-bottom:1px solid #f3f4f6}.item:hover{background:#fef3c7}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:15px}
.inline-row{display:grid;grid-template-columns:2fr 1fr 1fr 80px;gap:8px;align-items:end}
.lbl{font-size:11px;color:#6b7280;text-transform:uppercase;font-weight:600;display:block;margin-bottom:3px}
</style>
</head>
<body>
<div class="topbar"><div class="logo"><i class="fa-solid fa-motorcycle"></i> AM BIKE PARTS</div><div><a href="dashboard.php" style="color:#f59e0b;margin-right:15px;text-decoration:none">Dashboard</a><?php echo h($_SESSION['username']??'');?> | <a style="color:white" href="logout.php">Logout</a></div></div>
<div class="container">
<h2><i class="fa fa-plus-circle" style="color:#f59e0b"></i> Multi Product Stock Entry</h2>
<?php if($success):?><div class="success"><?php echo h($success);?></div><?php endif;?>
<?php if($error):?><div class="error"><?php echo h($error);?></div><?php endif;?>

<div class="card"><h3>Add Product to Purchase</h3>
<div class="form-row" style="margin-bottom:12px"><div><span class="lbl">Supplier Name *</span><input type="text" id="supplier_field" placeholder="Enter supplier name" value="<?php echo h($_SESSION['supplier_name']);?>"></div><div><span class="lbl">Purchase Date</span><input type="date" id="date_field" value="<?php echo h($_SESSION['purchase_date']);?>"></div></div>
<span class="lbl">Search Product (SKU / Name)</span><input type="text" id="search" placeholder="Type to search..." autocomplete="off">
<div class="result-box" id="result"></div>
<div class="inline-row"><div><input type="hidden" id="product_id"><input type="hidden" id="unit_hidden"><span id="selected_product" style="color:#6b7280;font-size:13px">No product selected</span></div><div><input type="number" step="0.01" id="qty" placeholder="Qty"></div><div><input type="number" step="0.01" id="price" placeholder="Rs."></div><div><button type="button" id="add_btn" class="btn btn-add" style="height:42px"><i class="fa fa-plus"></i> Add</button></div></div></div>

<div class="card"><h3>Purchase Cart (<?php echo count($_SESSION['purchase_cart']);?> items)</h3>
<?php if(!empty($_SESSION['purchase_cart'])):?>
<table><thead><tr><th>Product</th><th>Qty</th><th>Unit</th><th>Price (Rs.)</th><th>Total</th><th></th></tr></thead><tbody>
<?php $grand=0;foreach($_SESSION['purchase_cart'] as $pid=>$item):$grand+=$item['qty']*$item['price'];?>
<tr><td><strong><?php echo h($item['name']);?></strong></td><td><?php echo number_format($item['qty'],2);?></td><td><?php echo h($item['unit']);?></td><td>Rs. <?php echo number_format($item['price'],2);?></td><td>Rs. <?php echo number_format($item['qty']*$item['price'],2);?></td><td><a href="?remove=<?php echo $pid;?>" class="btn btn-del" style="padding:4px 8px;font-size:11px"><i class="fa fa-times"></i></a></td></tr>
<?php endforeach;?>
<tr style="font-weight:700;background:#fef3c7"><td colspan="4" style="text-align:right">Grand Total:</td><td colspan="2"><strong>Rs. <?php echo number_format($grand,2);?></strong></td></tr>
</tbody></table>
<form method="POST" style="margin-top:15px"><input type="hidden" name="supplier" id="supplier_hidden"><input type="hidden" name="date" id="date_hidden"><button type="submit" name="save_purchase" class="btn btn-save" onclick="document.getElementById('supplier_hidden').value=document.getElementById('supplier_field').value;document.getElementById('date_hidden').value=document.getElementById('date_field').value"><i class="fa fa-save"></i> Save Purchase</button></form>
<?php else:?><p style="text-align:center;color:#9ca3af;padding:30px">No items</p><?php endif;?>
</div></div>

<script>
$('#search').keyup(function(){var q=$(this).val();if(q.length>=2){$.get('get_product.php',{query:q},function(d){$('#result').html(d).addClass('show');});}else{$('#result').removeClass('show');}});
$(document).on('click','.item',function(){var pid=$(this).attr('data-id');var unit=$(this).attr('data-unit');var price=$(this).attr('data-price');var name=$(this).find('strong').first().text();$('#product_id').val(pid);$('#unit_hidden').val(unit);$('#selected_product').html('<strong>'+name+'</strong> | Rs. '+price);$('#search').val(name);$('#qty').focus();$('#result').removeClass('show');});
$('#add_btn').click(function(){var p=$('#product_id').val();var q=$('#qty').val();var pr=$('#price').val();var u=$('#unit_hidden').val();var sup=$('#supplier_field').val();var dt=$('#date_field').val();if(!p||q<=0||pr<=0){alert('Select product & enter valid qty/price!');return;}$.post('add_temp_item.php',{product_id:p,qty:q,price:pr,unit:u,supplier:sup,date:dt},function(){location.reload();});});
</script>
</body>
</html>