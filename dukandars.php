<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();
requireRole(['admin', 'cashier']);

$success = ""; $error = "";

// ========== ADD DUKANDAR ==========
if (isset($_POST['add_dukandar'])) {
    $name = trim($_POST['name']); $shop_name = trim($_POST['shop_name']);
    $phone = trim($_POST['phone']); $address = trim($_POST['address']);
    if (empty($name)) { $error = "Name is required!"; }
    else {
        $photo = NULL;
        if (!empty($_FILES['photo']['name'])) {
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $photo = 'dukandar_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], 'uploads/' . $photo);
        }
        $stmt = $conn->prepare("INSERT INTO shopkeepers (name, shop_name, phone, address, photo) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $shop_name, $phone, $address, $photo); $stmt->execute();
        $success = "Dukandar '{$name}' added ✅";
    }
}

// ========== ADD BOY ==========
if (isset($_POST['add_boy'])) {
    $sid = intval($_POST['shopkeeper_id']); $name = trim($_POST['name']); $phone = trim($_POST['phone']);
    if (empty($name) || $sid <= 0) { $error = "Dukandar & boy name required!"; }
    else {
        $photo = NULL;
        if (!empty($_FILES['photo']['name'])) {
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $photo = 'boy_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], 'uploads/' . $photo);
        }
        $stmt = $conn->prepare("INSERT INTO shopkeeper_boys (shopkeeper_id, name, phone, photo) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $sid, $name, $phone, $photo); $stmt->execute();
        $success = "Boy '{$name}' added ✅";
    }
}

// ========== DELETE DUKANDAR ==========
if (isset($_GET['delete_dk'])) {
    $conn->query("DELETE FROM shopkeepers WHERE id = " . intval($_GET['delete_dk']));
    $success = "Dukandar deleted ✅";
}

// ========== DELETE BOY ==========
if (isset($_GET['delete_boy'])) {
    $conn->query("DELETE FROM shopkeeper_boys WHERE id = " . intval($_GET['delete_boy']));
    $success = "Boy deleted ✅";
}

$dkStmt = $conn->query("SELECT * FROM shopkeepers ORDER BY name ASC");
?>
<!DOCTYPE html>
<html>
<head>
<title>Dukandars - AM BIKE PARTS</title>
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
.btn-save{background:#f59e0b;color:#1f2937}.btn-del{background:#ef4444;color:white}.btn-add{background:#3b82f6;color:white}
.success{background:#dcfce7;color:#16a34a;padding:12px 16px;border-radius:6px;margin-bottom:15px}
.error{background:#fef2f2;color:#dc2626;padding:12px 16px;border-radius:6px;margin-bottom:15px}
table{width:100%;border-collapse:collapse}th{background:#f9fafb;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#6b7280;border-bottom:2px solid #e5e7eb;text-align:left}
td{padding:10px 12px;border-bottom:1px solid #f3f4f6;font-size:13px}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:20px}@media(max-width:800px){.grid-2{grid-template-columns:1fr}}
.lbl{font-size:11px;color:#6b7280;text-transform:uppercase;font-weight:600;display:block;margin-bottom:3px}
.dk-card{background:white;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08);margin-bottom:20px;overflow:hidden}
.dk-header{background:#1f2937;color:white;padding:18px 20px;display:flex;justify-content:space-between;align-items:center}
.dk-header h3{margin:0;font-size:16px}.dk-header .shop{font-size:12px;color:#9ca3af}
.dk-body{padding:20px}.dk-photo{width:60px;height:60px;border-radius:50%;object-fit:cover;border:2px solid #f59e0b}
.boy-row{display:flex;align-items:center;gap:12px;padding:8px 12px;background:#f9fafb;border-radius:6px;margin-top:6px}
.boy-photo{width:40px;height:40px;border-radius:50%;object-fit:cover}
</style>
</head>
<body>
<div class="topbar"><div class="logo"><i class="fa-solid fa-motorcycle"></i> AM BIKE PARTS</div><div><a href="dashboard.php" style="color:#f59e0b;margin-right:15px;text-decoration:none">Dashboard</a><?php echo h($_SESSION['username']??'');?> | <a style="color:white" href="logout.php">Logout</a></div></div>
<div class="container">
<h2><i class="fa fa-store" style="color:#f59e0b"></i> Dukandars</h2>
<?php if($success):?><div class="success"><?php echo h($success);?></div><?php endif;?>
<?php if($error):?><div class="error"><?php echo h($error);?></div><?php endif;?>

<div class="grid-2">
<div class="card"><h3><i class="fa fa-user-plus"></i> Add Dukandar</h3>
<form method="POST" enctype="multipart/form-data">
<span class="lbl">Name *</span><input type="text" name="name" required>
<span class="lbl">Shop Name</span><input type="text" name="shop_name">
<span class="lbl">Phone</span><input type="text" name="phone">
<span class="lbl">Address</span><textarea name="address" rows="2"></textarea>
<span class="lbl">Photo (optional)</span><input type="file" name="photo" accept="image/*">
<div style="margin-top:12px"><button type="submit" name="add_dukandar" class="btn btn-save"><i class="fa fa-plus"></i> Add Dukandar</button></div></form></div>

<div class="card"><h3><i class="fa fa-user-plus"></i> Add Worker (Larka)</h3>
<form method="POST" enctype="multipart/form-data">
<span class="lbl">Select Dukandar *</span><select name="shopkeeper_id" required>
<option value="">-- Select --</option>
<?php $dkStmt->data_seek(0); while($dk = $dkStmt->fetch_assoc()):?>
<option value="<?php echo $dk['id'];?>"><?php echo h($dk['name']);?> (<?php echo h($dk['shop_name']??'No Shop');?>)</option>
<?php endwhile;?></select>
<span class="lbl">Worker Name *</span><input type="text" name="name" required>
<span class="lbl">Phone</span><input type="text" name="phone">
<span class="lbl">Photo (optional)</span><input type="file" name="photo" accept="image/*">
<div style="margin-top:12px"><button type="submit" name="add_boy" class="btn btn-add"><i class="fa fa-plus"></i> Add Worker</button></div></form></div>
</div>

<!-- DUKANDARS LIST -->
<?php $dkStmt->data_seek(0); if($dkStmt->num_rows > 0): while($dk = $dkStmt->fetch_assoc()):
    $boys = $conn->query("SELECT * FROM shopkeeper_boys WHERE shopkeeper_id = {$dk['id']} ORDER BY name ASC");
?>
<div class="dk-card">
<div class="dk-header">
<div style="display:flex;align-items:center;gap:12px">
    <?php if($dk['photo']):?><img src="uploads/<?php echo h($dk['photo']);?>" class="dk-photo" alt=""><?php else:?><i class="fa fa-store" style="font-size:30px;color:#f59e0b"></i><?php endif;?>
    <div>
        <h3><?php echo h($dk['name']);?></h3>
        <div class="shop"><?php echo h($dk['shop_name']??'No Shop');?> | 📞 <?php echo h($dk['phone']??'-');?></div>
    </div>
</div>
<a href="?delete_dk=<?php echo $dk['id'];?>" class="btn btn-del" style="padding:6px 12px;font-size:11px" onclick="return confirm('Delete dukandar?')"><i class="fa fa-trash"></i></a>
</div>
<div class="dk-body">
<h4 style="margin:0 0 10px;font-size:13px;color:#6b7280">Workers (<?php echo $boys->num_rows;?>)</h4>
<?php if($boys->num_rows > 0): while($boy = $boys->fetch_assoc()):?>
<div class="boy-row">
    <?php if($boy['photo']):?><img src="uploads/<?php echo h($boy['photo']);?>" class="boy-photo" alt=""><?php else:?><i class="fa fa-user" style="font-size:20px;color:#9ca3af"></i><?php endif;?>
    <strong style="flex:1"><?php echo h($boy['name']);?></strong>
    <small><?php echo h($boy['phone']??'-');?></small>
    <a href="?delete_boy=<?php echo $boy['id'];?>" class="btn btn-del" style="padding:3px 8px;font-size:10px" onclick="return confirm('Delete worker?')"><i class="fa fa-times"></i></a>
</div>
<?php endwhile; else:?><p style="color:#9ca3af;font-size:12px">No workers added yet</p><?php endif;?>
</div>
</div>
<?php endwhile; else:?>
<div class="card" style="text-align:center;padding:40px"><i class="fa fa-store" style="font-size:48px;color:#d1d5db"></i><p style="color:#9ca3af;margin-top:10px">No dukandars added yet</p></div>
<?php endif;?>
</div>
</body>
</html>