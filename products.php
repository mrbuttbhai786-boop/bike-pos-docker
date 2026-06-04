<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();
requireRole(['admin', 'storekeeper']);

$success = ""; $error = ""; $edit_product = null;

if (isset($_POST['save_product'])) {
    $sku = trim($_POST['sku']); $name = trim($_POST['name']);
    $category = trim($_POST['category_select'] ?? '');
    if (!empty($_POST['category_custom'])) $category = trim($_POST['category_custom']);
    $brand = trim($_POST['brand']); $bike_model = trim($_POST['bike_model']);
    $oe_number = trim($_POST['oe_number']); $rack_location = trim($_POST['rack_location']);
    $selling_price = floatval($_POST['selling_price']); $low_stock_limit = intval($_POST['low_stock_limit']);
    $unit = $_POST['unit']; $status = $_POST['status'] ?? 'active'; $edit_id = intval($_POST['edit_id'] ?? 0);

    $photo = $_POST['existing_photo'] ?? '';
    if (!empty($_FILES['photo']['name'])) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photo = 'product_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['photo']['tmp_name'], 'uploads/' . $photo);
    }

    if ($edit_id > 0) {
        $q = "UPDATE products SET sku='".$conn->real_escape_string($sku)."', name='".$conn->real_escape_string($name)."', category='".$conn->real_escape_string($category)."', brand='".$conn->real_escape_string($brand)."', bike_model='".$conn->real_escape_string($bike_model)."', photo='".$conn->real_escape_string($photo)."', oe_number='".$conn->real_escape_string($oe_number)."', rack_location='".$conn->real_escape_string($rack_location)."', selling_price=$selling_price, low_stock_limit=$low_stock_limit, unit='".$conn->real_escape_string($unit)."', status='$status' WHERE id=$edit_id";
        $conn->query($q);
        $success = "Product updated ✅";
    } else {
        $check = $conn->prepare("SELECT id FROM products WHERE sku=?"); $check->bind_param("s", $sku); $check->execute(); $check->store_result();
        if ($check->num_rows > 0) { $error = "SKU already exists!"; }
        else {
            $conn->query("INSERT INTO products (sku, name, category, brand, bike_model, photo, oe_number, rack_location, selling_price, low_stock_limit, unit, status) VALUES ('".$conn->real_escape_string($sku)."', '".$conn->real_escape_string($name)."', '".$conn->real_escape_string($category)."', '".$conn->real_escape_string($brand)."', '".$conn->real_escape_string($bike_model)."', '".$conn->real_escape_string($photo)."', '".$conn->real_escape_string($oe_number)."', '".$conn->real_escape_string($rack_location)."', $selling_price, $low_stock_limit, '".$conn->real_escape_string($unit)."', '$status')");
            $success = "Product added ✅";
        }
    }
}

if (isset($_GET['toggle'])) { $tid = intval($_GET['toggle']); $prod = $conn->query("SELECT status FROM products WHERE id=$tid")->fetch_assoc(); if($prod){ $ns=($prod['status']==='active')?'inactive':'active'; $conn->query("UPDATE products SET status='$ns' WHERE id=$tid"); $success = "Status: ".strtoupper($ns)." ✅"; } }
if (isset($_GET['delete'])) { $did=intval($_GET['delete']); $s=$conn->query("SELECT COUNT(*) as c FROM sale_items WHERE product_id=$did")->fetch_assoc()['c']; if($s>0){ $error="Cannot delete! Has $s sales."; }else{ $conn->query("DELETE FROM products WHERE id=$did"); $success="Deleted ✅"; } }
if (isset($_GET['edit'])) { $edit_product = $conn->query("SELECT * FROM products WHERE id=".intval($_GET['edit']))->fetch_assoc(); }

// Search & Filters
$search = trim($_GET['search'] ?? ''); $filter_cat = $_GET['cat'] ?? ''; $filter_brand = $_GET['brand'] ?? ''; $filter_status = $_GET['status'] ?? '';
$where = [];
if ($search) { $s=$conn->real_escape_string($search); $where[]="(p.sku LIKE '%$s%' OR p.name LIKE '%$s%' OR p.brand LIKE '%$s%' OR p.bike_model LIKE '%$s%')"; }
if ($filter_cat) { $where[]="p.category='".$conn->real_escape_string($filter_cat)."'"; }
if ($filter_brand) { $where[]="p.brand='".$conn->real_escape_string($filter_brand)."'"; }
if ($filter_status) { $where[]="p.status='".$conn->real_escape_string($filter_status)."'"; }
$whereSQL = !empty($where) ? " AND ".implode(" AND ",$where) : "";
$result = $conn->query("SELECT p.*, IFNULL(SUM(b.quantity_remaining),0) as current_stock, (SELECT COUNT(*) FROM sale_items WHERE product_id=p.id) as sale_count FROM products p LEFT JOIN batches b ON p.id=b.product_id WHERE 1=1 $whereSQL GROUP BY p.id ORDER BY FIELD(p.status,'active','inactive'), p.id DESC");

// Categories & Brands for filters
$catRes = $conn->query("SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category!='' ORDER BY category ASC");
$existingCats=[]; while($c=$catRes->fetch_assoc()) $existingCats[]=$c['category'];
$preCats=['Lubricants & Fluids','Electrical System','Lighting & Indicators','Braking System','Transmission & Clutch','Engine Parts','Body & Fairing','Wheels & Tires','Fuel System','Handle & Controls','Suspension & Frame','Fasteners & Hardware','Filters','Cosmetics & Polish','Tools & Accessories'];
$allCats=array_unique(array_merge($preCats,$existingCats)); sort($allCats);

$brandRes = $conn->query("SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand!='' ORDER BY brand ASC");
$allBrands=[]; while($b=$brandRes->fetch_assoc()) $allBrands[]=$b['brand'];
?>
<!DOCTYPE html>
<html>
<head><title>Products - AM BIKE PARTS</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body{margin:0;font-family:'Segoe UI',Arial;background:#f4f6f9}
.topbar{background:#1f2937;color:white;padding:14px 25px;display:flex;justify-content:space-between;align-items:center}
.topbar .logo{display:flex;align-items:center;gap:10px;font-size:18px;font-weight:700}.topbar .logo i{color:#f59e0b;font-size:22px}
.container{padding:25px;max-width:1500px;margin:0 auto}
.card{background:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08);margin-bottom:20px}.card h3{margin:0 0 15px;color:#1f2937}
.row{display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px}
input,select,textarea{width:100%;padding:10px 12px;border:2px solid #e5e7eb;border-radius:6px;font-size:14px;box-sizing:border-box}
input:focus,select:focus,textarea:focus{outline:none;border-color:#f59e0b}
.btn{padding:10px 18px;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.btn-save{background:#f59e0b;color:#1f2937}.btn-edit{background:#3b82f6;color:white}.btn-del{background:#ef4444;color:white}.btn-toggle{background:#8b5cf6;color:white}
.success{background:#dcfce7;color:#16a34a;padding:12px 16px;border-radius:6px;margin-bottom:15px}
.error{background:#fef2f2;color:#dc2626;padding:12px 16px;border-radius:6px;margin-bottom:15px}
table{width:100%;border-collapse:collapse}th{background:#f9fafb;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#6b7280;border-bottom:2px solid #e5e7eb;text-align:left}
td{padding:10px 12px;border-bottom:1px solid #f3f4f6;font-size:13px}
.stock-low{color:#dc2626;font-weight:600}.stock-ok{color:#16a34a}
.search-bar{display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap}.search-bar input,.search-bar select{flex:1;min-width:100px}
.lbl{font-size:11px;color:#6b7280;text-transform:uppercase;font-weight:600;display:block;margin-bottom:3px}
.thumb{width:40px;height:40px;border-radius:6px;object-fit:cover;border:1px solid #e5e7eb}
.row-inactive{opacity:0.5;background:#fef2f2}
.status-active{color:#16a34a;font-weight:600}.status-inactive{color:#dc2626;font-weight:600}
</style></head>
<body>
<div class="topbar"><div class="logo"><i class="fa-solid fa-motorcycle"></i> AM BIKE PARTS</div><div><a href="dashboard.php" style="color:#f59e0b;margin-right:15px;text-decoration:none">Dashboard</a><?php echo h($_SESSION['username']??'');?> | <a style="color:white" href="logout.php">Logout</a></div></div>
<div class="container">
<?php if($success):?><div class="success"><?php echo h($success);?></div><?php endif;?>
<?php if($error):?><div class="error"><?php echo h($error);?></div><?php endif;?>

<div class="card"><h3><i class="fa <?php echo $edit_product?'fa-edit':'fa-plus-circle';?>" style="color:#f59e0b"></i> <?php echo $edit_product?'Edit Product':'Add New Product';?></h3>
<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="edit_id" value="<?php echo $edit_product['id']??'';?>"><input type="hidden" name="existing_photo" value="<?php echo $edit_product['photo']??'';?>">
<div class="row">
<div><span class="lbl">SKU Code *</span><input type="text" name="sku" value="<?php echo h($edit_product['sku']??'');?>" required></div>
<div><span class="lbl">Product Name *</span><input type="text" name="name" value="<?php echo h($edit_product['name']??'');?>" required></div>
<div><span class="lbl">Category</span><select name="category_select" id="cat_select" onchange="document.getElementById('cat_custom').style.display=this.value==='__custom__'?'block':'none'"><option value="">-- Select --</option>
<?php foreach($allCats as $cat):?><option value="<?php echo $cat;?>" <?php echo (($edit_product['category']??'')===$cat)?'selected':'';?>><?php echo $cat;?></option><?php endforeach;?>
<option value="__custom__" style="color:#f59e0b;font-weight:700">+ Add New Category</option></select>
<input type="text" name="category_custom" id="cat_custom" placeholder="New category name..." style="display:none;margin-top:5px"></div>
</div>
<div class="row" style="margin-top:10px">
<div><span class="lbl">Brand</span><input type="text" name="brand" value="<?php echo h($edit_product['brand']??'');?>"></div>
<div><span class="lbl">Bike Model</span><input type="text" name="bike_model" value="<?php echo h($edit_product['bike_model']??'');?>"></div>
<div><span class="lbl">Photo (optional)</span><input type="file" name="photo" accept="image/*" style="padding:8px"><?php if(!empty($edit_product['photo'])):?><small>✅ <?php echo h($edit_product['photo']);?></small><?php endif;?></div>
</div>
<div class="row" style="margin-top:10px">
<div><span class="lbl">OE Number</span><input type="text" name="oe_number" value="<?php echo h($edit_product['oe_number']??'');?>"></div>
<div><span class="lbl">Rack Location</span><input type="text" name="rack_location" value="<?php echo h($edit_product['rack_location']??'');?>"></div>
<div><span class="lbl">Selling Price (Rs.) *</span><input type="number" step="0.01" name="selling_price" value="<?php echo $edit_product['selling_price']??'';?>" required></div>
</div>
<div class="row" style="margin-top:10px">
<div><span class="lbl">Low Stock Alert</span><input type="number" name="low_stock_limit" value="<?php echo $edit_product['low_stock_limit']??5;?>"></div>
<div><span class="lbl">Unit</span><select name="unit">
<option value="pcs" <?php echo (($edit_product['unit']??'')==='pcs')?'selected':'';?>>Pieces (pcs)</option>
<option value="ml" <?php echo (($edit_product['unit']??'')==='ml')?'selected':'';?>>Milliliter (ml)</option>
<option value="set" <?php echo (($edit_product['unit']??'')==='set')?'selected':'';?>>Set</option>
<option value="pair" <?php echo (($edit_product['unit']??'')==='pair')?'selected':'';?>>Pair</option>
<option value="feet" <?php echo (($edit_product['unit']??'')==='feet')?'selected':'';?>>Feet</option>
<option value="meter" <?php echo (($edit_product['unit']??'')==='meter')?'selected':'';?>>Meter</option>
</select></div>
<div><span class="lbl">Status</span><select name="status"><option value="active" <?php echo (($edit_product['status']??'active')==='active')?'selected':'';?>>🟢 Active</option><option value="inactive" <?php echo (($edit_product['status']??'')==='inactive')?'selected':'';?>>🔴 Inactive</option></select></div>
</div>
<div style="margin-top:15px"><button type="submit" name="save_product" class="btn btn-save"><?php echo $edit_product?'<i class="fa fa-save"></i> Update':'<i class="fa fa-plus"></i> Add Product';?></button> <?php if($edit_product):?><a href="products.php" class="btn btn-del">Cancel</a><?php endif;?></div></form></div>

<form class="search-bar">
<input type="text" name="search" placeholder="Search..." value="<?php echo h($search);?>">
<select name="cat"><option value="">All Categories</option><?php foreach($allCats as $cat):?><option value="<?php echo $cat;?>" <?php echo $filter_cat===$cat?'selected':'';?>><?php echo $cat;?></option><?php endforeach;?></select>
<select name="brand"><option value="">All Brands</option><?php foreach($allBrands as $br):?><option value="<?php echo $br;?>" <?php echo $filter_brand===$br?'selected':'';?>><?php echo $br;?></option><?php endforeach;?></select>
<select name="status"><option value="">All Status</option><option value="active" <?php echo $filter_status==='active'?'selected':'';?>>🟢 Active</option><option value="inactive" <?php echo $filter_status==='inactive'?'selected':'';?>>🔴 Inactive</option></select>
<button type="submit" class="btn btn-save"><i class="fa fa-search"></i> Search</button>
<?php if($search||$filter_cat||$filter_brand||$filter_status):?><a href="products.php" class="btn" style="background:#6b7280;color:white">Clear</a><?php endif;?>
</form>

<div class="card"><h3>All Products (<?php echo $result->num_rows;?>)</h3>
<div style="overflow-x:auto"><table><thead><tr><th></th><th>SKU</th><th>Name</th><th>Category</th><th>Brand</th><th>Unit</th><th>Stock</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php while($row=$result->fetch_assoc()): $isInactive=$row['status']==='inactive';?>
<tr class="<?php echo $isInactive?'row-inactive':'';?>">
<td><?php if($row['photo']):?><img src="uploads/<?php echo h($row['photo']);?>" class="thumb"><?php else:?><i class="fa fa-image" style="color:#d1d5db;font-size:24px"></i><?php endif;?></td>
<td style="font-family:monospace;font-size:12px"><strong><?php echo h($row['sku']);?></strong></td><td><strong><?php echo h($row['name']);?></strong></td><td><?php echo h($row['category']??'-');?></td><td><?php echo h($row['brand']??'-');?></td><td><?php echo h($row['unit']);?></td>
<td class="<?php echo $row['current_stock']<=$row['low_stock_limit']?'stock-low':'stock-ok';?>"><strong><?php echo number_format($row['current_stock'],2);?></strong></td>
<td><strong>Rs. <?php echo number_format($row['selling_price']);?></strong></td>
<td class="<?php echo $isInactive?'status-inactive':'status-active';?>"><?php echo $isInactive?'🔴 OFF':'🟢 ON';?></td>
<td>
<a href="?toggle=<?php echo $row['id'];?>" class="btn btn-toggle" style="padding:6px 10px;font-size:11px"><i class="fa fa-power-off"></i></a>
<a href="?edit=<?php echo $row['id'];?>" class="btn btn-edit" style="padding:6px 10px;font-size:11px"><i class="fa fa-edit"></i></a>
<?php if($row['sale_count']==0):?><a href="?delete=<?php echo $row['id'];?>" class="btn btn-del" style="padding:6px 10px;font-size:11px" onclick="return confirm('Delete?')"><i class="fa fa-trash"></i></a>
<?php else:?><span style="font-size:10px;color:#9ca3af" title="<?php echo $row['sale_count'];?> sales">🔒</span><?php endif;?>
</td></tr>
<?php endwhile;?>
</tbody></table></div></div>
</div></body></html>