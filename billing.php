<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();
requireRole(['admin', 'cashier']);

if (isset($_POST['select_dukandar'])) {
    $dk_id = intval($_POST['dukandar_id']);
    $_SESSION['cart_dukandar_id'] = $dk_id;
    $_SESSION['cart_worker_name'] = '';
    $_SESSION['cart_payment_mode'] = ($dk_id > 0) ? 'Account' : 'Cash';
}

$success = ""; $error = "";

if (!isset($_SESSION['cart'])) { $_SESSION['cart'] = []; }
if (!isset($_SESSION['cart_customer_name'])) { $_SESSION['cart_customer_name'] = ''; }
if (!isset($_SESSION['cart_customer_phone'])) { $_SESSION['cart_customer_phone'] = ''; }
if (!isset($_SESSION['cart_discount'])) { $_SESSION['cart_discount'] = 0; }
if (!isset($_SESSION['cart_received'])) { $_SESSION['cart_received'] = 0; }
if (!isset($_SESSION['cart_payment_mode'])) { $_SESSION['cart_payment_mode'] = 'Cash'; }
if (!isset($_SESSION['cart_dukandar_id'])) { $_SESSION['cart_dukandar_id'] = 0; }
if (!isset($_SESSION['cart_worker_name'])) { $_SESSION['cart_worker_name'] = ''; }
if (!isset($_SESSION['loaded_quote_id'])) { $_SESSION['loaded_quote_id'] = 0; }

if (isset($_POST['quick_scan'])) {
    $_SESSION['last_bill'] = null;
    $sku = trim($_POST['quick_scan']);
    if ($sku) {
        $stmt = $conn->prepare("SELECT p.*, IFNULL(SUM(b.quantity_remaining),0) as stock FROM products p LEFT JOIN batches b ON p.id=b.product_id WHERE p.sku = ? GROUP BY p.id");
        $stmt->bind_param("s", $sku); $stmt->execute(); $prod = $stmt->get_result()->fetch_assoc();
        if ($prod) {
            if ($prod['status'] === 'inactive') { $error = "Product INACTIVE: " . h($prod['name']); }
            elseif ($prod['stock'] <= 0) { $error = "Out of stock: " . h($prod['name']); }
            else {
                $pid = $prod['id'];
                if (isset($_SESSION['cart'][$pid])) { $n = $_SESSION['cart'][$pid]['qty']+1; if($n>$prod['stock']){$error="Only ".$prod['stock']."!";}else{$_SESSION['cart'][$pid]['qty']=$n;$success=$prod['name']." ×".$n;} }
                else { $_SESSION['cart'][$pid]=['name'=>$prod['name'],'sku'=>$prod['sku'],'price'=>$prod['selling_price'],'qty'=>1,'unit'=>$prod['unit'],'max_stock'=>$prod['stock']]; $success=$prod['name']." added ✅"; }
            }
        } else { $error = "SKU not found: " . h($sku); }
    }
}

if (isset($_POST['search_add'])) {
    $_SESSION['last_bill'] = null;
    $pid = intval($_POST['product_id']); $qty = floatval($_POST['qty']);
    if ($pid > 0 && $qty > 0) {
        $stmt = $conn->prepare("SELECT p.*, IFNULL(SUM(b.quantity_remaining),0) as stock FROM products p LEFT JOIN batches b ON p.id=b.product_id WHERE p.id = ? GROUP BY p.id");
        $stmt->bind_param("i", $pid); $stmt->execute(); $prod = $stmt->get_result()->fetch_assoc();
        if ($prod) {
            if ($prod['status'] === 'inactive') { $error = "Product INACTIVE: " . h($prod['name']); }
            else { $addQty = isset($_SESSION['cart'][$pid]) ? $_SESSION['cart'][$pid]['qty']+$qty : $qty;
                if($addQty>$prod['stock']){$error="Only ".$prod['stock']." available!";}
                else { if(isset($_SESSION['cart'][$pid])){$_SESSION['cart'][$pid]['qty']=$addQty;}else{$_SESSION['cart'][$pid]=['name'=>$prod['name'],'sku'=>$prod['sku'],'price'=>$prod['selling_price'],'qty'=>$qty,'unit'=>$prod['unit'],'max_stock'=>$prod['stock']];} $success=$prod['name']." ×".$qty." ✅"; }
            }
        }
    }
}

if (isset($_GET['load_quote'])) {
    $qid = intval($_GET['load_quote']);
    $quote = $conn->query("SELECT * FROM quotations WHERE id=$qid AND status='pending'")->fetch_assoc();
    if ($quote) {
        $_SESSION['cart']=[]; $_SESSION['cart_customer_name']=$quote['customer_name']; $_SESSION['cart_customer_phone']=$quote['customer_phone']; $_SESSION['cart_discount']=$quote['discount']; $_SESSION['loaded_quote_id']=$qid;
        // FIXED: GROUP BY with all non-aggregated columns for MySQL 8.0 strict mode
        $items = $conn->query("SELECT qi.product_id, qi.product_name as name, qi.quantity, qi.sale_price as price, p.sku, p.unit, IFNULL(SUM(b.quantity_remaining),0) as stock FROM quotation_items qi JOIN products p ON qi.product_id = p.id LEFT JOIN batches b ON p.id = b.product_id WHERE qi.quotation_id = $qid GROUP BY qi.product_id, qi.product_name, qi.quantity, qi.sale_price, p.sku, p.unit");
        while ($it = $items->fetch_assoc()) {
            $_SESSION['cart'][$it['product_id']] = ['name'=>$it['name'],'sku'=>$it['sku']??'','price'=>$it['price'],'qty'=>$it['quantity'],'unit'=>$it['unit']??'pcs','max_stock'=>$it['stock']??999];
        }
        $success = "Quotation loaded! #" . h($quote['quote_no']);
    }
    header("Location: billing.php"); exit();
}

if (isset($_POST['update_cart'])) {
    if(isset($_POST['qtys'])){foreach($_POST['qtys'] as $pid=>$qty){$pid=intval($pid);$qty=floatval($qty);if($qty>0&&isset($_SESSION['cart'][$pid])){$_SESSION['cart'][$pid]['qty']=min($qty,$_SESSION['cart'][$pid]['max_stock']);}elseif($qty<=0&&isset($_SESSION['cart'][$pid])){unset($_SESSION['cart'][$pid]);}}}
    if(isset($_POST['customer_name']))$_SESSION['cart_customer_name']=trim($_POST['customer_name']);
    if(isset($_POST['customer_phone']))$_SESSION['cart_customer_phone']=trim($_POST['customer_phone']);
    if(isset($_POST['discount']))$_SESSION['cart_discount']=floatval($_POST['discount']);
    if(isset($_POST['received']))$_SESSION['cart_received']=floatval($_POST['received']);
    if(isset($_POST['payment_mode']))$_SESSION['cart_payment_mode']=$_POST['payment_mode'];
    if(isset($_POST['worker_name']))$_SESSION['cart_worker_name']=trim($_POST['worker_name']);
}

if(isset($_GET['remove'])){unset($_SESSION['cart'][intval($_GET['remove'])]);header("Location: billing.php");exit();}
if(isset($_GET['clear'])){$_SESSION['cart']=[];$_SESSION['cart_customer_name']='';$_SESSION['cart_customer_phone']='';$_SESSION['cart_discount']=0;$_SESSION['cart_received']=0;$_SESSION['cart_payment_mode']='Cash';$_SESSION['cart_dukandar_id']=0;$_SESSION['cart_worker_name']='';$_SESSION['loaded_quote_id']=0;$_SESSION['last_bill']=null;header("Location: billing.php");exit();}

if(isset($_POST['save_quotation'])){
    if(empty($_SESSION['cart'])){$error="Cart is empty!";}
    else {
        $sub_total=0;$cn=$_SESSION['cart_customer_name']??'';$cp=$_SESSION['cart_customer_phone']??'';$d=$_SESSION['cart_discount']??0;
        foreach($_SESSION['cart'] as $i){$sub_total+=$i['price']*$i['qty'];}$gt=max(0,$sub_total-$d);$lid=$_SESSION['loaded_quote_id']??0;
        $conn->begin_transaction();
        try {
            if($lid>0){$conn->query("UPDATE quotations SET customer_name='".$conn->real_escape_string($cn)."',customer_phone='".$conn->real_escape_string($cp)."',sub_total=$sub_total,discount=$d,grand_total=$gt WHERE id=$lid AND status='pending'");$conn->query("DELETE FROM quotation_items WHERE quotation_id=$lid");$qid=$lid;$qn=$conn->query("SELECT quote_no FROM quotations WHERE id=$lid")->fetch_assoc()['quote_no'];$msg="Quote updated! #".h($qn);}
            else {$qn="QTE-".time();$st=$conn->prepare("INSERT INTO quotations (quote_no,customer_name,customer_phone,sub_total,discount,grand_total,created_by) VALUES (?,?,?,?,?,?,?)");$st->bind_param("sssdddi",$qn,$cn,$cp,$sub_total,$d,$gt,$_SESSION['user_id']);$st->execute();$qid=$st->insert_id;$msg="Quote saved! #".h($qn);}
            foreach($_SESSION['cart'] as $pid=>$item){$conn->query("INSERT INTO quotation_items (quotation_id,product_id,product_name,quantity,sale_price,total) VALUES ($qid,$pid,'".$conn->real_escape_string($item['name'])."',{$item['qty']},{$item['price']},".($item['price']*$item['qty']).")");}
            $conn->commit();
            $_SESSION['cart']=[];$_SESSION['cart_customer_name']='';$_SESSION['cart_customer_phone']='';$_SESSION['cart_discount']=0;$_SESSION['cart_received']=0;$_SESSION['cart_dukandar_id']=0;$_SESSION['cart_worker_name']='';$_SESSION['loaded_quote_id']=0;
            $success = $msg." (Stock NOT deducted)";
        }catch(Exception $e){$conn->rollback();$error="Failed: ".$e->getMessage();}
    }
}

if(isset($_POST['checkout'])){
    if(isset($_POST['qtys'])){foreach($_POST['qtys'] as $pid=>$qty){$pid=intval($pid);$qty=floatval($qty);if($qty>0&&isset($_SESSION['cart'][$pid])){$_SESSION['cart'][$pid]['qty']=min($qty,$_SESSION['cart'][$pid]['max_stock']);}elseif($qty<=0&&isset($_SESSION['cart'][$pid])){unset($_SESSION['cart'][$pid]);}}}
    if(empty($_SESSION['cart'])){$error="Cart is empty!";}
    else {
        $bill_no="INV-".time();$sub_total=0;$total_cost=0;
        if(isset($_POST['customer_name']))$_SESSION['cart_customer_name']=trim($_POST['customer_name']);
        if(isset($_POST['customer_phone']))$_SESSION['cart_customer_phone']=trim($_POST['customer_phone']);
        $cn=$_SESSION['cart_customer_name']??'';$cp=$_SESSION['cart_customer_phone']??'';
        $d=isset($_POST['discount'])?floatval($_POST['discount']):($_SESSION['cart_discount']??0);$_SESSION['cart_discount']=$d;
        if(isset($_POST['received']))$_SESSION['cart_received']=floatval($_POST['received']);
        if(isset($_POST['payment_mode']))$_SESSION['cart_payment_mode']=$_POST['payment_mode'];
        if(isset($_POST['worker_name']))$_SESSION['cart_worker_name']=trim($_POST['worker_name']);
        $rec=$_SESSION['cart_received']??0;$pm=$_SESSION['cart_payment_mode']??'Cash';$dkid=$_SESSION['cart_dukandar_id']??0;$wn=$_SESSION['cart_worker_name']??'';
        foreach($_SESSION['cart'] as $item){$sub_total+=$item['price']*$item['qty'];}
        $gt=max(0,$sub_total-$d);$ch=max(0,$rec-$gt);$sh=max(0,$gt-$rec);$lid=$_SESSION['loaded_quote_id']??0;$isDk=($dkid>0);
        if($isDk&&$rec<=0)$pm='Account';
        if($rec>0&&$rec<$gt&&$pm==='Cash'){$error="Short: Rs.".number_format($sh);}
        else {
            $conn->begin_transaction();
            try {
                $settled=$isDk?0:1;
                $st=$conn->prepare("INSERT INTO sales (bill_no,customer_name,customer_phone,worker_name,sub_total,discount,grand_total,total_cost,created_by,shopkeeper_id,shopkeeper_settled) VALUES (?,?,?,?,?,?,?,0,?,?,?)");
                $st->bind_param("ssssddiiii",$bill_no,$cn,$cp,$wn,$sub_total,$d,$gt,$_SESSION['user_id'],$dkid,$settled);$st->execute();$sid=$st->insert_id;
                foreach($_SESSION['cart'] as $pid=>$item){$q=$item['qty'];$rem=$q;$bs=$conn->prepare("SELECT * FROM batches WHERE product_id=? AND quantity_remaining>0 ORDER BY purchase_date ASC");$bs->bind_param("i",$pid);$bs->execute();$bats=$bs->get_result();while($b=$bats->fetch_assoc()){if($rem<=0)break;$ded=min($rem,$b['quantity_remaining']);$conn->query("UPDATE batches SET quantity_remaining=quantity_remaining-$ded WHERE id={$b['id']}");$conn->query("INSERT INTO sale_items (sale_id,product_id,batch_id,quantity,sale_price,purchase_price,total) VALUES ($sid,$pid,{$b['id']},$ded,{$item['price']},{$b['purchase_price']},".($ded*$item['price']).")");$total_cost+=$ded*$b['purchase_price'];$rem-=$ded;}}
                $conn->query("UPDATE sales SET total_cost=$total_cost WHERE id=$sid");if($lid>0)$conn->query("UPDATE quotations SET status='converted' WHERE id=$lid");
                $conn->commit();
                $bd=date('d-M-Y h:i A');
                $_SESSION['last_bill']=['bill_no'=>$bill_no,'customer_name'=>$cn,'customer_phone'=>$cp,'items'=>$_SESSION['cart'],'sub_total'=>$sub_total,'discount'=>$d,'grand_total'=>$gt,'date'=>$bd,'received'=>$rec,'payment_mode'=>$pm,'change_amount'=>$ch,'short_amount'=>$sh,'is_dukandar'=>$isDk,'worker_name'=>$wn];
                $_SESSION['cart']=[];$_SESSION['cart_customer_name']='';$_SESSION['cart_customer_phone']='';$_SESSION['cart_discount']=0;$_SESSION['cart_received']=0;$_SESSION['cart_payment_mode']='Cash';$_SESSION['cart_dukandar_id']=0;$_SESSION['cart_worker_name']='';$_SESSION['loaded_quote_id']=0;
                $success="Sale complete! #".h($bill_no).($isDk?" | ".h($wn):"").($ch>0?" | Change: Rs.".number_format($ch):"").($sh>0&&$pm=='Account'?" | Udhar: Rs.".number_format($sh):"");
            }catch(Exception $e){$conn->rollback();$error="Checkout: ".$e->getMessage();}
        }
    }
}

$print_bill = (isset($_GET['print']) && isset($_SESSION['last_bill'])) ? $_SESSION['last_bill'] : null;
$cart_total=0;foreach($_SESSION['cart'] as $item){$cart_total+=$item['price']*$item['qty'];}
$cart_discount=$_SESSION['cart_discount']??0;$cart_grand=max(0,$cart_total-$cart_discount);
$cart_received=$_SESSION['cart_received']??0;$cart_payment_mode=$_SESSION['cart_payment_mode']??'Cash';
$cart_change=max(0,$cart_received-$cart_grand);$cart_short=max(0,$cart_grand-$cart_received);
$cart_dukandar_id=$_SESSION['cart_dukandar_id']??0;$cart_worker_name=$_SESSION['cart_worker_name']??'';
$loaded_quote_id=$_SESSION['loaded_quote_id']??0;
$dukandars=$conn->query("SELECT * FROM shopkeepers ORDER BY name ASC");
$pendingQuotes=$conn->query("SELECT * FROM quotations WHERE status='pending' ORDER BY created_at DESC LIMIT 10");
$workers=[];if($cart_dukandar_id>0){$wRes=$conn->query("SELECT * FROM shopkeeper_boys WHERE shopkeeper_id=$cart_dukandar_id ORDER BY name ASC");while($w=$wRes->fetch_assoc()){$workers[]=$w;}}
?>
<!DOCTYPE html>
<html>
<head><title>Billing - AM BIKE PARTS</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
*{box-sizing:border-box}body{margin:0;font-family:'Segoe UI',Arial;background:#f4f6f9}
.topbar{background:#1f2937;color:white;padding:14px 25px;display:flex;justify-content:space-between;align-items:center}
.topbar .logo{display:flex;align-items:center;gap:10px;font-size:18px;font-weight:700}.topbar .logo i{color:#f59e0b;font-size:22px}
.bill-container{display:grid;grid-template-columns:1fr 1fr;gap:20px;padding:20px;max-width:1400px;margin:0 auto}
.quick-scan,.search-add{background:white;border-radius:12px;padding:24px;box-shadow:0 4px 12px rgba(0,0,0,0.08)}
.quick-scan h3,.search-add h3{margin:0 0 15px;color:#1f2937;font-size:16px}
.quick-scan h3 i{color:#f59e0b}.search-add h3 i{color:#3b82f6}
.quick-scan input{width:100%;padding:14px 16px;border:2px solid #e5e7eb;border-radius:8px;font-size:18px;font-weight:600;text-align:center;letter-spacing:2px}
.quick-scan input:focus{outline:none;border-color:#f59e0b}.quick-scan .hint{font-size:12px;color:#9ca3af;margin-top:8px;text-align:center}
.search-add input[type="text"]{width:100%;padding:12px;border:2px solid #e5e7eb;border-radius:8px;font-size:14px}
.search-add input[type="text"]:focus{outline:none;border-color:#3b82f6}
.search-results{border:1px solid #e5e7eb;border-radius:0 0 8px 8px;max-height:200px;overflow-y:auto;display:none}
.search-results.show{display:block}.search-results .item{padding:10px 14px;cursor:pointer;border-bottom:1px solid #f3f4f6}.search-results .item:hover{background:#eff6ff}
.qty-row{display:flex;gap:8px;margin-top:8px}.qty-row input{width:100px;padding:10px;border:2px solid #e5e7eb;border-radius:6px;text-align:center;font-size:14px}
.qty-row button{flex:1;padding:10px;background:#3b82f6;color:white;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:13px}
.dukandar-bar{grid-column:1/-1;background:white;border-radius:12px;padding:12px 24px;box-shadow:0 4px 12px rgba(0,0,0,0.08);display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.dukandar-bar label{font-size:13px;font-weight:600;color:#1f2937;white-space:nowrap}
.dukandar-bar select{padding:8px 12px;border:2px solid #e5e7eb;border-radius:6px;font-size:13px;min-width:170px}
.worker-row{display:flex;gap:8px;align-items:center;flex:1;min-width:250px}
.worker-row select{padding:8px 12px;border:2px solid #e5e7eb;border-radius:6px;font-size:13px;min-width:150px}
.worker-box{position:relative;flex:1;min-width:140px}.worker-box input{padding:8px 12px;border:2px solid #e5e7eb;border-radius:6px;font-size:13px;width:100%}
.worker-results{position:absolute;top:100%;left:0;right:0;background:white;border:1px solid #e5e7eb;border-radius:0 0 6px 6px;max-height:180px;overflow-y:auto;z-index:10;display:none}
.worker-results .w-item{display:flex;align-items:center;gap:8px;padding:8px 12px;cursor:pointer;border-bottom:1px solid #f3f4f6}.worker-results .w-item:hover{background:#fef3c7}
.worker-results .w-item img{width:30px;height:30px;border-radius:50%;object-fit:cover}
.active-badge{background:#fef3c7;color:#92400e;padding:4px 10px;border-radius:12px;font-size:12px;font-weight:600}
.quote-badge{background:#ede9fe;color:#5b21b6;padding:4px 10px;border-radius:12px;font-size:12px;font-weight:600}
.quote-dropdown select{padding:8px 12px;border:2px solid #8b5cf6;border-radius:6px;font-size:13px;min-width:170px;background:#faf5ff}
.cart-section{grid-column:1/-1;background:white;border-radius:12px;padding:24px;box-shadow:0 4px 12px rgba(0,0,0,0.08)}
.cart-section table{width:100%;border-collapse:collapse}.cart-section th{background:#f9fafb;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#6b7280;border-bottom:2px solid #e5e7eb}
.cart-section td{padding:10px 12px;border-bottom:1px solid #f3f4f6;font-size:14px}.cart-section .qty-input{width:70px;padding:6px;border:1px solid #d1d5db;border-radius:4px;text-align:center}
.cart-total{text-align:right;font-size:20px;font-weight:700;padding:15px 0;color:#1f2937}.cart-total span{color:#f59e0b}
.discount-row{display:flex;align-items:center;gap:12px;justify-content:flex-end;padding:8px 0;border-top:1px dashed #e5e7eb}
.discount-row label{font-size:14px;font-weight:600;color:#6b7280}.discount-row input{width:120px;padding:8px 10px;border:2px solid #e5e7eb;border-radius:6px;font-size:14px;text-align:center}
.grand-total-row{text-align:right;font-size:22px;font-weight:800;padding:10px 0;color:#16a34a}
.cash-row{display:flex;align-items:center;gap:12px;justify-content:flex-end;padding:10px 0;border-top:1px dashed #e5e7eb;flex-wrap:wrap}
.cash-row label{font-size:14px;font-weight:600;color:#6b7280}.cash-row input,.cash-row select{width:130px;padding:8px 10px;border:2px solid #e5e7eb;border-radius:6px;font-size:14px;text-align:center}
.change-row{text-align:right;font-size:18px;font-weight:700;padding:8px 0}.change-row.green{color:#16a34a}.change-row.red{color:#ef4444}
.customer-fields{display:flex;gap:12px;margin-top:12px}.customer-fields input{flex:1;padding:10px;border:1px solid #d1d5db;border-radius:6px;font-size:13px}
.btn-row{display:flex;gap:12px;margin-top:15px;flex-wrap:wrap}
.btn{padding:12px 24px;border:none;border-radius:8px;font-size:15px;font-weight:700;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.btn-checkout{background:#16a34a;color:white;flex:1;min-width:140px}.btn-quotation{background:#f59e0b;color:#1f2937;flex:1;min-width:140px}
.btn-print{background:#3b82f6;color:white}.btn-clear{background:#ef4444;color:white}.btn-update{background:#6b7280;color:white;font-size:13px;padding:8px 16px}
.remove-link{color:#ef4444;text-decoration:none;font-size:18px;font-weight:700}
.success{background:#dcfce7;color:#16a34a;padding:12px 16px;border-radius:8px;margin-bottom:15px}
.error{background:#fef2f2;color:#dc2626;padding:12px 16px;border-radius:8px;margin-bottom:15px}.empty-cart{text-align:center;color:#9ca3af;padding:30px}
@media(max-width:900px){.bill-container{grid-template-columns:1fr}}
@media print{
@page{size:80mm auto;margin:0}body *{visibility:hidden}
.print-area,.print-area *{visibility:visible}
.print-area{position:absolute;left:0;top:0;width:80mm;padding:3mm;font-family:Arial,sans-serif;color:#000}
.print-area .p-center{text-align:center}
.print-area .p-logo{max-width:32mm;height:auto;margin:0 auto 3mm;display:block}
.print-area .p-shop{font-size:22px;font-weight:900;text-align:center;margin:3mm 0 2mm;letter-spacing:1px}
.print-area .p-addr{font-size:12px;text-align:center;margin:1mm 0;line-height:1.5;font-weight:700}
.print-area .p-divider{border:none;border-top:2px dashed #000;margin:4mm 0}
.print-area .p-info{font-size:13px;margin:2mm 0;line-height:1.8;font-weight:700}
.print-area .p-info b{font-size:14px}
.print-area .p-table{width:100%;border-collapse:collapse;margin:4mm 0}
.print-area .p-table th{font-size:12px;font-weight:900;border-bottom:2px solid #000;padding:3mm 2mm;text-align:left}
.print-area .p-table th.r{text-align:right}
.print-area .p-table td{font-size:12px;font-weight:700;padding:3mm 2mm;border-bottom:1px solid #999;vertical-align:top;word-break:break-word}
.print-area .p-table td.r{text-align:right;white-space:nowrap}
.print-area .p-total{font-size:20px;font-weight:900;text-align:right;padding:5mm 0;margin-top:3mm;border-top:3px solid #000;border-bottom:3px solid #000}
.print-area .p-footer{font-size:11px;font-weight:700;margin-top:4mm;border-top:2px dashed #000;padding-top:4mm;line-height:2.0}
.print-area .p-footer b{font-size:13px}
}
</style></head>
<body>
<div class="topbar"><div class="logo"><i class="fa-solid fa-motorcycle"></i> AM BIKE PARTS</div><div><?php echo h($_SESSION['username']??'');?> | <a style="color:white" href="logout.php">Logout</a> | <a style="color:#f59e0b" href="dashboard.php">Dashboard</a></div></div>
<div class="bill-container">
<?php if($success):?><div class="success" style="grid-column:1/-1"><?php echo h($success);?></div><?php endif;?>
<?php if($error):?><div class="error" style="grid-column:1/-1"><?php echo h($error);?></div><?php endif;?>

<div class="dukandar-bar">
<label><i class="fa fa-store" style="color:#f59e0b"></i> Dukandar:</label>
<form method="POST" style="display:inline"><input type="hidden" name="select_dukandar" value="1">
<select name="dukandar_id" onchange="this.form.submit()"><option value="0">-- Normal Customer --</option>
<?php $dukandars->data_seek(0);while($dk=$dukandars->fetch_assoc()):?>
<option value="<?php echo $dk['id'];?>" <?php echo $cart_dukandar_id==$dk['id']?'selected':'';?>><?php echo h($dk['name']);?> (<?php echo h($dk['shop_name']??'Shop');?>)</option><?php endwhile;?></select></form>
<?php if($cart_dukandar_id>0):?>
<div class="worker-row"><select onchange="if(this.value){document.getElementById('worker_search').value=this.value;document.getElementById('worker_hidden').value=this.value;}"><option value="">-- Select Worker --</option>
<?php foreach($workers as $w):?><option value="<?php echo h($w['name']);?>" <?php echo $cart_worker_name===$w['name']?'selected':'';?>><?php echo h($w['name']);?> <?php echo $w['phone']?'('.h($w['phone']).')':'';?></option><?php endforeach;?></select>
<span style="color:#9ca3af;font-size:12px">or</span>
<div class="worker-box"><input type="text" id="worker_search" placeholder="Search..." autocomplete="off" value="<?php echo h($cart_worker_name);?>"><div class="worker-results" id="worker_results"></div></div></div>
<?php endif;?>
<?php if($loaded_quote_id>0):?><span class="quote-badge">📝 Quote #<?php echo $loaded_quote_id;?></span><?php endif;?>
<?php if($pendingQuotes->num_rows>0):?>
<div class="quote-dropdown"><select onchange="if(this.value)window.location='?load_quote='+this.value"><option value="">📝 Load Quotation...</option>
<?php while($pq=$pendingQuotes->fetch_assoc()):?><option value="<?php echo $pq['id'];?>"><?php echo h($pq['quote_no']);?> - <?php echo h($pq['customer_name']?:'No Name');?></option><?php endwhile;?></select></div>
<?php endif;?>
<span id="dukandar_badge" class="active-badge" style="display:<?php echo $cart_dukandar_id>0?'inline':'none';?>">🏪 Dukandar</span>
</div>

<div class="quick-scan"><h3><i class="fa fa-bolt"></i> Quick Scan (SKU)</h3><form method="POST"><input type="text" name="quick_scan" placeholder="SKU scan karo ⚡" autofocus autocomplete="off" id="quick_scan_input"></form><p class="hint">SKU type karo → auto add</p></div>
<div class="search-add"><h3><i class="fa fa-search"></i> Search & Add</h3><input type="text" id="product_search" placeholder="Product name ya SKU..." autocomplete="off"><div class="search-results" id="search_results"></div><form method="POST"><input type="hidden" name="product_id" id="pid_hidden"><div class="qty-row"><input type="number" name="qty" id="qty_hidden" value="1" step="0.01" min="0.01"><button type="submit" name="search_add"><i class="fa fa-plus"></i> Add</button></div></form></div>

<div class="cart-section"><h3><i class="fa fa-shopping-cart"></i> Cart (<?php echo count($_SESSION['cart']);?> items)</h3>
<?php if(!empty($_SESSION['cart'])):?>
<form method="POST" id="cartForm" onsubmit="return validateCheckout()">
<table><thead><tr><th>SKU</th><th>Product</th><th>Price</th><th>Qty</th><th>Total</th><th></th></tr></thead><tbody>
<?php foreach($_SESSION['cart'] as $pid=>$item):?>
<tr><td style="font-family:monospace;font-size:12px"><?php echo h($item['sku']);?></td><td><strong><?php echo h($item['name']);?></strong></td><td class="item-price">Rs. <?php echo number_format($item['price'],2);?></td>
<td><input type="number" step="0.01" name="qtys[<?php echo $pid;?>]" value="<?php echo $item['qty'];?>" max="<?php echo $item['max_stock'];?>" class="qty-input" style="width:70px"></td>
<td class="item-total"><strong>Rs. <?php echo number_format($item['price']*$item['qty'],2);?></strong></td><td><a href="?remove=<?php echo $pid;?>" class="remove-link">&times;</a></td></tr>
<?php endforeach;?>
</tbody></table>
<div class="cart-total">Sub-Total: <span>Rs. <?php echo number_format($cart_total,2);?></span></div>
<div class="discount-row"><label><i class="fa fa-tag" style="color:#ef4444"></i> Discount:</label><input type="number" step="0.01" name="discount" value="<?php echo $cart_discount;?>" placeholder="Rs. 0" id="discount_input"></div>
<div class="grand-total-row">Grand Total: <span id="grand_total_span">Rs. <?php echo number_format($cart_grand,2);?></span></div>
<div class="cash-row"><label><i class="fa fa-money-bill" style="color:#16a34a"></i> Received:</label><input type="number" step="0.01" name="received" value="<?php echo $cart_received>0?$cart_received:'';?>" placeholder="Optional" id="received_input"><label><i class="fa fa-credit-card" style="color:#3b82f6"></i> Mode:</label><select name="payment_mode" id="payment_mode_select"><option value="Cash" <?php echo $cart_payment_mode=='Cash'?'selected':'';?>>Cash</option><option value="Account" <?php echo $cart_payment_mode=='Account'?'selected':'';?>>Account / Udhar</option></select></div>
<div class="change-row" id="change_row" style="display:<?php echo $cart_received>0?'block':'none';?>"><span id="change_span"><?php echo $cart_short>0?'⚠️ Short: Rs. '.number_format($cart_short,2):'Change: Rs. '.number_format($cart_change,2);?></span></div>
<input type="hidden" name="worker_name" id="worker_hidden" value="<?php echo h($cart_worker_name);?>">
<div class="customer-fields"><input type="text" name="customer_name" placeholder="Customer Name" value="<?php echo h($_SESSION['cart_customer_name']);?>"><input type="text" name="customer_phone" placeholder="Phone" value="<?php echo h($_SESSION['cart_customer_phone']);?>"></div>
<div class="btn-row">
<button type="submit" name="update_cart" class="btn btn-update"><i class="fa fa-refresh"></i> Update</button>
<button type="submit" name="checkout" class="btn btn-checkout"><i class="fa fa-check-circle"></i> Complete Sale</button>
<button type="submit" name="save_quotation" class="btn btn-quotation"><i class="fa fa-file-alt"></i> <?php echo $loaded_quote_id>0?'Update Quote':'Save as Quote';?></button>
<?php if(isset($_SESSION['last_bill'])):?><a href="?print=1" class="btn btn-print"><i class="fa fa-print"></i> Print Bill</a><?php endif;?>
<a href="?clear=1" class="btn btn-clear"><i class="fa fa-trash"></i> Clear</a></div>
</form>
<?php else:?><div class="empty-cart">Cart is empty</div><?php if(isset($_SESSION['last_bill'])):?><div style="text-align:center;margin-top:10px"><a href="?print=1" class="btn btn-print"><i class="fa fa-print"></i> Print Last Bill</a></div><?php endif;?><?php endif;?>
</div></div>

<?php if($print_bill):?><script>window.onload=function(){window.print();}</script>
<div class="print-area">
<div class="p-center"><img src="uploads/logo.png" class="p-logo" alt="Logo" onerror="this.style.display='none'"></div>
<div class="p-shop">AM BUTT AUTO</div>
<div class="p-addr">FSD, Mansoorabad, Rozapark Main Road<br>📞 0328-9921616 | 0325-9921616</div>
<div class="p-divider"></div>
<div class="p-info"><b>INVOICE #</b> <?php echo h($print_bill['bill_no']);?><br><b>Date:</b> <?php echo h($print_bill['date']);?>
<?php if($print_bill['customer_name']):?><br><b>Cust:</b> <?php echo h($print_bill['customer_name']);?> | <?php echo h($print_bill['customer_phone']);?><?php endif;?>
<?php if(($print_bill['is_dukandar']??false)&&($print_bill['worker_name']??'')):?><br><b>Worker:</b> <?php echo h($print_bill['worker_name']);?><?php endif;?></div>
<div class="p-divider"></div>
<table class="p-table"><thead><tr><th>Item</th><th class="r">Qty</th><th class="r">Rate</th><th class="r">Total</th></tr></thead><tbody>
<?php $i=1;foreach($print_bill['items'] as $item):?>
<tr><td><?php echo $i++;?>. <?php echo h($item['name']);?></td><td class="r"><?php echo $item['qty'];?></td><td class="r">Rs. <?php echo number_format($item['price']);?></td><td class="r">Rs. <?php echo number_format($item['price']*$item['qty']);?></td></tr>
<?php endforeach;?></tbody></table>
<?php if($print_bill['discount']>0):?><div style="text-align:right;font-size:12px;font-weight:700">Discount: -Rs. <?php echo number_format($print_bill['discount']);?></div><?php endif;?>
<div class="p-total">GRAND TOTAL: Rs. <?php echo number_format($print_bill['grand_total']);?></div>
<?php if($print_bill['received']>0):?>
<div style="text-align:right;font-size:12px;font-weight:700;margin-top:2mm">Paid: Rs. <?php echo number_format($print_bill['received']);?> | <?php echo h($print_bill['payment_mode']??'Cash');?>
<?php if(($print_bill['change_amount']??0)>0):?><br>Return: Rs. <?php echo number_format($print_bill['change_amount']);?><?php endif;?></div>
<?php endif;?>
<div class="p-divider"></div>
<div class="p-footer">
<b>واپسی اور تبدیلی کی پالیسی:</b><br><br>
مندرجہ ذیل صورتوں میں پراڈکٹ واپس یا تبدیل نہیں کی جائے گی:<br><br>
❖ پراڈکٹ خراب (ڈیمیج) ہو چکی ہو<br>
❖ پراڈکٹ استعمال شدہ ہو<br>
❖ پراڈکٹ کی پیکنگ کھلی ہوئی ہو<br><br>
⚠️ <b>اصل بل (انوائس) کے بغیر واپسی نہیں ہوگی</b><br><br>
براہِ کرم خریداری کے وقت پراڈکٹ چیک کر لیں<br>
شکایت صرف 7 دنوں کے اندر قبول کی جائے گی<br><br>
<b>شکریہ</b>
</div>
</div>
<?php endif;?>
<script>
var wt;document.getElementById('worker_search')?.addEventListener('input',function(){var q=this.value,b=document.getElementById('worker_results'),d=<?php echo $cart_dukandar_id;?>;clearTimeout(wt);if(q.length>=1&&d>0){wt=setTimeout(function(){fetch('get_worker.php?query='+encodeURIComponent(q)+'&dk_id='+d).then(r=>r.text()).then(h=>{b.innerHTML=h;b.style.display='block';});},300);}else{b.style.display='none';}});
document.addEventListener('click',function(e){if(e.target.closest('.w-item')){var el=e.target.closest('.w-item');document.getElementById('worker_search').value=el.dataset.name;document.getElementById('worker_hidden').value=el.dataset.name;document.getElementById('worker_results').style.display='none';}else if(!e.target.closest('#worker_search')){document.getElementById('worker_results').style.display='none';}});
var st;document.getElementById('quick_scan_input').addEventListener('input',function(){clearTimeout(st);var i=this;st=setTimeout(function(){if(i.value.trim().length>=2)i.form.submit();},500);});
document.getElementById('product_search').addEventListener('keyup',function(){var q=this.value,b=document.getElementById('search_results');if(q.length>=2){fetch('get_product.php?query='+encodeURIComponent(q)).then(r=>r.text()).then(h=>{b.innerHTML=h;b.classList.add('show');});}else{b.classList.remove('show');}});
document.addEventListener('click',function(e){if(e.target.closest('.item')){var el=e.target.closest('.item');document.getElementById('pid_hidden').value=el.dataset.id;document.getElementById('product_search').value=el.querySelector('strong').textContent.trim();document.getElementById('qty_hidden').value=1;document.getElementById('qty_hidden').focus();document.getElementById('search_results').classList.remove('show');}else if(!e.target.closest('#product_search')&&!e.target.closest('#search_results')){document.getElementById('search_results').classList.remove('show');}});
function ua(){var g=0;document.querySelectorAll('.qty-input').forEach(function(i){var r=i.closest('tr'),p=parseFloat((r.querySelector('.item-price').textContent.replace('Rs. ','').replace(/,/g,'')))||0,q=parseFloat(i.value)||0;g+=p*q;});var d=parseFloat(document.getElementById('discount_input')?.value)||0,gt=Math.max(0,g-d);document.querySelector('.cart-total span').textContent='Rs. '+g.toLocaleString('en',{minimumFractionDigits:2,maximumFractionDigits:2});document.getElementById('grand_total_span').textContent='Rs. '+gt.toLocaleString('en',{minimumFractionDigits:2,maximumFractionDigits:2});var rec=parseFloat(document.getElementById('received_input')?.value)||0,cr=document.getElementById('change_row'),cs=document.getElementById('change_span');if(rec>0){cr.style.display='block';if(gt>rec){cr.className='change-row red';cs.textContent='⚠️ Short: Rs. '+(gt-rec).toLocaleString('en',{minimumFractionDigits:2,maximumFractionDigits:2});}else{cr.className='change-row green';cs.textContent='Change: Rs. '+(rec-gt).toLocaleString('en',{minimumFractionDigits:2,maximumFractionDigits:2});}}else{cr.style.display='none';}}
function vc(){var e=window.event||arguments[0],rec=parseFloat(document.getElementById('received_input')?.value)||0,gt=parseFloat((document.getElementById('grand_total_span').textContent.replace('Rs. ','').replace(/,/g,'')))||0,m=document.getElementById('payment_mode_select')?.value||'Cash',dk=document.getElementById('dukandar_select')?.value||'0';document.getElementById('worker_hidden').value=document.getElementById('worker_search')?.value||'';if(dk>'0')return confirm('Dukandar bill. Continue?');if(rec>0&&rec<gt&&m==='Cash'){alert('Short: Rs. '+(gt-rec).toLocaleString('en',{minimumFractionDigits:2}));e.preventDefault();return false;}if(rec>0&&rec<gt&&m==='Account')return confirm('Short: Rs. '+(gt-rec).toLocaleString('en',{minimumFractionDigits:2})+'\nContinue?');return true;}
document.querySelectorAll('.qty-input').forEach(function(i){i.addEventListener('input',function(){var r=this.closest('tr'),p=parseFloat((r.querySelector('.item-price').textContent.replace('Rs. ','').replace(/,/g,'')))||0,q=parseFloat(this.value)||0,mx=parseFloat(this.getAttribute('max'))||Infinity;if(q>mx){this.value=mx;q=mx;}r.querySelector('.item-total').innerHTML='<strong>Rs. '+(p*q).toLocaleString('en',{minimumFractionDigits:2,maximumFractionDigits:2})+'</strong>';ua();});});
document.getElementById('discount_input')?.addEventListener('input',ua);document.getElementById('received_input')?.addEventListener('input',ua);
</script>
</body>
</html>