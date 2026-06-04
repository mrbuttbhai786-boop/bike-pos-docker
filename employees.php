<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();
requireRole(['admin']);

$success = ""; $error = "";

// ========== ADD ==========
if (isset($_POST['add_employee'])) {
    $name = trim($_POST['name']); $phone = trim($_POST['phone']); $cnic = trim($_POST['cnic']);
    $emergency_contact = trim($_POST['emergency_contact']); $position = trim($_POST['position']);
    $address = trim($_POST['address']); $monthly_salary = floatval($_POST['monthly_salary']);
    $joining_date = $_POST['joining_date'] ?? date('Y-m-d');

    if (empty($name)) { $error = "Name is required!"; }
    else {
        $photo = NULL;
        if (!empty($_FILES['photo']['name'])) {
            $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $photo = 'emp_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], 'uploads/' . $photo);
        }
        $stmt = $conn->prepare("INSERT INTO employees (name, photo, phone, cnic, emergency_contact, position, address, monthly_salary, joining_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssds", $name, $photo, $phone, $cnic, $emergency_contact, $position, $address, $monthly_salary, $joining_date);
        $stmt->execute();
        $success = "Employee '{$name}' added ✅";
    }
}

// ========== EDIT ==========
if (isset($_POST['edit_employee'])) {
    $eid = intval($_POST['employee_id']); $name = trim($_POST['name']); $phone = trim($_POST['phone']);
    $cnic = trim($_POST['cnic']); $emergency_contact = trim($_POST['emergency_contact']);
    $position = trim($_POST['position']); $address = trim($_POST['address']);
    $monthly_salary = floatval($_POST['monthly_salary']); $status = $_POST['status'] ?? 'active';

    $photo = $_POST['existing_photo'] ?? '';
    if (!empty($_FILES['photo']['name'])) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photo = 'emp_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['photo']['tmp_name'], 'uploads/' . $photo);
    }

    $stmt = $conn->prepare("UPDATE employees SET name=?, photo=?, phone=?, cnic=?, emergency_contact=?, position=?, address=?, monthly_salary=?, status=? WHERE id=?");
    $stmt->bind_param("sssssssdsi", $name, $photo, $phone, $cnic, $emergency_contact, $position, $address, $monthly_salary, $status, $eid);
    $stmt->execute();
    $success = "Employee updated ✅";
}

if (isset($_GET['delete'])) { $conn->query("DELETE FROM employees WHERE id = " . intval($_GET['delete'])); $success = "Employee deleted ✅"; }

$filter = $_GET['filter'] ?? 'active';
$where = ($filter === 'inactive') ? "status='inactive'" : ($filter === 'all' ? "1=1" : "status='active'");
$employees = $conn->query("SELECT * FROM employees WHERE $where ORDER BY name ASC");
$activeCount = $conn->query("SELECT COUNT(*) as c FROM employees WHERE status='active'")->fetch_assoc()['c'];
$inactiveCount = $conn->query("SELECT COUNT(*) as c FROM employees WHERE status='inactive'")->fetch_assoc()['c'];

// Quick stats
$todayAtt = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE date = CURDATE() AND status = 'present'")->fetch_assoc()['c'];
$pendingLeaves = $conn->query("SELECT COUNT(*) as c FROM leaves WHERE status = 'pending'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html>
<head>
<title>Employees - AM BIKE PARTS</title>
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
.btn-save{background:#f59e0b;color:#1f2937}.btn-del{background:#ef4444;color:white}.btn-edit{background:#3b82f6;color:white}
.btn-att{background:#8b5cf6;color:white}.btn-leave{background:#06b6d4;color:white}
.success{background:#dcfce7;color:#16a34a;padding:12px 16px;border-radius:6px;margin-bottom:15px}
.error{background:#fef2f2;color:#dc2626;padding:12px 16px;border-radius:6px;margin-bottom:15px}
table{width:100%;border-collapse:collapse}th{background:#f9fafb;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#6b7280;border-bottom:2px solid #e5e7eb;text-align:left}
td{padding:10px 12px;border-bottom:1px solid #f3f4f6;font-size:13px}
.filter-row{display:flex;gap:10px;margin-bottom:15px}.filter-row a{padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-decoration:none;background:#e5e7eb;color:#4b5563}
.filter-row a.active{background:#f59e0b;color:#1f2937}
.status-active{color:#16a34a;font-weight:600}.status-inactive{color:#dc2626;font-weight:600}
.thumb{width:50px;height:50px;border-radius:50%;object-fit:cover;border:2px solid #f59e0b}
.stats-row{display:grid;grid-template-columns:repeat(3,1fr);gap:15px;margin-bottom:20px}
.stat-card{padding:15px;border-radius:8px;text-align:center}.stat-card .val{font-size:22px;font-weight:700}.stat-card .lbl{font-size:11px;color:#6b7280}
.stat-green{background:#f0fdf4}.stat-green .val{color:#16a34a}
.stat-blue{background:#eff6ff}.stat-blue .val{color:#3b82f6}
.stat-amber{background:#fffbeb}.stat-amber .val{color:#d97706}
.lbl{font-size:11px;color:#6b7280;text-transform:uppercase;font-weight:600;display:block;margin-bottom:3px}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:20px}@media(max-width:800px){.grid-2{grid-template-columns:1fr}}
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:999;align-items:center;justify-content:center}
.modal-content{background:white;padding:25px;border-radius:12px;width:90%;max-width:500px;max-height:90vh;overflow-y:auto}
</style>
</head>
<body>
<div class="topbar"><div class="logo"><i class="fa-solid fa-motorcycle"></i> AM BIKE PARTS</div><div><a href="dashboard.php" style="color:#f59e0b;margin-right:15px;text-decoration:none">Dashboard</a><?php echo h($_SESSION['username']??'');?> | <a style="color:white" href="logout.php">Logout</a></div></div>
<div class="container">
<h2><i class="fa fa-users" style="color:#f59e0b"></i> Employees</h2>
<?php if($success):?><div class="success"><?php echo h($success);?></div><?php endif;?>
<?php if($error):?><div class="error"><?php echo h($error);?></div><?php endif;?>

<!-- Quick Stats -->
<div class="stats-row">
<div class="stat-card stat-green"><div class="val"><?php echo $activeCount;?></div><div class="lbl">Active Employees</div></div>
<div class="stat-card stat-blue"><div class="val"><?php echo $todayAtt;?></div><div class="lbl">Present Today</div></div>
<div class="stat-card stat-amber"><div class="val"><?php echo $pendingLeaves;?></div><div class="lbl">Pending Leaves</div></div>
</div>

<!-- Quick Links -->
<div style="display:flex;gap:10px;margin-bottom:15px">
<a href="attendance.php" class="btn btn-att"><i class="fa fa-calendar-check"></i> Attendance</a>
<a href="leaves.php" class="btn btn-leave"><i class="fa fa-calendar-minus"></i> Leaves</a>
</div>

<div class="grid-2">
<div class="card"><h3><i class="fa fa-user-plus"></i> Add Employee</h3>
<form method="POST" enctype="multipart/form-data">
<span class="lbl">Full Name *</span><input type="text" name="name" required>
<span class="lbl">Photo</span><input type="file" name="photo" accept="image/*" style="padding:8px">
<span class="lbl">Phone</span><input type="text" name="phone">
<div class="grid-2" style="gap:10px"><div><span class="lbl">CNIC</span><input type="text" name="cnic"></div><div><span class="lbl">Emergency Contact</span><input type="text" name="emergency_contact"></div></div>
<span class="lbl">Position</span><input type="text" name="position" placeholder="Cashier / Helper / Mechanic">
<span class="lbl">Address</span><input type="text" name="address">
<div class="grid-2" style="gap:10px"><div><span class="lbl">Monthly Salary (Rs.)</span><input type="number" step="0.01" name="monthly_salary" value="0"></div><div><span class="lbl">Joining Date</span><input type="date" name="joining_date" value="<?php echo date('Y-m-d');?>"></div></div>
<div style="margin-top:12px"><button type="submit" name="add_employee" class="btn btn-save"><i class="fa fa-plus"></i> Add Employee</button></div></form></div>

<div class="card" style="text-align:center;display:flex;flex-direction:column;justify-content:center">
<i class="fa fa-id-card" style="font-size:48px;color:#d1d5db;margin-bottom:15px"></i>
<p style="color:#6b7280;font-size:14px;line-height:1.6">
    <strong>Employee Management</strong><br><br>
    ✅ Add employees with photos & details<br>
    ✅ Mark daily attendance<br>
    ✅ Manage leaves (sick/casual/annual)<br>
    ✅ Track salary via Expenses page<br>
    ✅ Active/Inactive status
</p>
</div>
</div>

<div class="card">
<div class="filter-row">
<a href="?filter=active" class="<?php echo $filter==='active'?'active':'';?>">🟢 Active (<?php echo $activeCount;?>)</a>
<a href="?filter=inactive" class="<?php echo $filter==='inactive'?'active':'';?>">🔴 Inactive (<?php echo $inactiveCount;?>)</a>
<a href="?filter=all" class="<?php echo $filter==='all'?'active':'';?>">All</a>
</div>

<table><thead><tr><th></th><th>Name</th><th>Phone</th><th>Position</th><th>Salary</th><th>Joining</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php while($e = $employees->fetch_assoc()): $isInactive = $e['status']==='inactive';?>
<tr style="<?php echo $isInactive?'opacity:0.5;background:#fef2f2':'';?>">
<td><?php if($e['photo']):?><img src="uploads/<?php echo h($e['photo']);?>" class="thumb"><?php else:?><i class="fa fa-user-circle" style="font-size:40px;color:#d1d5db"></i><?php endif;?></td>
<td>
    <strong><?php echo h($e['name']);?></strong><br>
    <small style="color:#9ca3af">CNIC: <?php echo h($e['cnic']??'-');?> | Emerg: <?php echo h($e['emergency_contact']??'-');?></small>
</td>
<td><?php echo h($e['phone']??'-');?></td>
<td><?php echo h($e['position']??'-');?></td>
<td><strong>Rs. <?php echo number_format($e['monthly_salary']);?></strong></td>
<td><?php echo $e['joining_date'] ? date('d-M-Y',strtotime($e['joining_date'])) : '-';?></td>
<td class="<?php echo $isInactive?'status-inactive':'status-active';?>"><?php echo $isInactive?'INACTIVE':'ACTIVE';?></td>
<td>
<button onclick="editEmp('<?php echo $e['id'];?>','<?php echo h($e['name']);?>','<?php echo h($e['photo']??'');?>','<?php echo h($e['phone']??'');?>','<?php echo h($e['cnic']??'');?>','<?php echo h($e['emergency_contact']??'');?>','<?php echo h($e['position']??'');?>','<?php echo h($e['address']??'');?>','<?php echo $e['monthly_salary'];?>','<?php echo $e['status'];?>')" class="btn btn-edit" style="padding:6px 10px;font-size:11px"><i class="fa fa-edit"></i></button>
<a href="?delete=<?php echo $e['id'];?>" class="btn btn-del" style="padding:6px 10px;font-size:11px" onclick="return confirm('Delete employee?')"><i class="fa fa-trash"></i></a>
</td></tr>
<?php endwhile;?>
<?php if($employees->num_rows===0):?><tr><td colspan="8" style="text-align:center;color:#9ca3af;padding:30px">No employees found</td></tr><?php endif;?>
</tbody></table></div>
</div>

<!-- EDIT MODAL -->
<div class="modal" id="editModal"><div class="modal-content">
<h3 style="margin:0 0 15px"><i class="fa fa-edit"></i> Edit Employee</h3>
<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="employee_id" id="edit_id">
<input type="hidden" name="existing_photo" id="edit_existing_photo">
<span class="lbl">Full Name *</span><input type="text" name="name" id="edit_name" required>
<span class="lbl">Photo <?php echo '(<small id="edit_photo_label"></small>)';?></span><input type="file" name="photo" accept="image/*" style="padding:8px">
<div class="grid-2" style="gap:10px"><div><span class="lbl">Phone</span><input type="text" name="phone" id="edit_phone"></div><div><span class="lbl">CNIC</span><input type="text" name="cnic" id="edit_cnic"></div></div>
<div class="grid-2" style="gap:10px"><div><span class="lbl">Emergency Contact</span><input type="text" name="emergency_contact" id="edit_emergency_contact"></div><div><span class="lbl">Position</span><input type="text" name="position" id="edit_position"></div></div>
<span class="lbl">Address</span><input type="text" name="address" id="edit_address">
<div class="grid-2" style="gap:10px"><div><span class="lbl">Monthly Salary</span><input type="number" step="0.01" name="monthly_salary" id="edit_salary"></div><div><span class="lbl">Status</span><select name="status" id="edit_status"><option value="active">Active</option><option value="inactive">Inactive</option></select></div></div>
<div style="margin-top:15px;display:flex;gap:10px"><button type="submit" name="edit_employee" class="btn btn-save" style="flex:1"><i class="fa fa-save"></i> Update</button><button type="button" onclick="document.getElementById('editModal').style.display='none'" class="btn btn-del">Cancel</button></div></form></div></div>

<script>
function editEmp(id,name,photo,phone,cnic,emergency,position,address,salary,status){
document.getElementById('editModal').style.display='flex';
document.getElementById('edit_id').value=id;
document.getElementById('edit_name').value=name;
document.getElementById('edit_existing_photo').value=photo;
document.getElementById('edit_photo_label').innerHTML=photo?'(Current: '+photo+')':'';
document.getElementById('edit_phone').value=phone;
document.getElementById('edit_cnic').value=cnic;
document.getElementById('edit_emergency_contact').value=emergency;
document.getElementById('edit_position').value=position;
document.getElementById('edit_address').value=address;
document.getElementById('edit_salary').value=salary;
document.getElementById('edit_status').value=status;
}
document.getElementById('editModal').addEventListener('click',function(e){if(e.target===this)this.style.display='none';});
</script>
</body>
</html>