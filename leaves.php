<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();
requireRole(['admin']);

$success = ""; $error = "";

// Add leave
if (isset($_POST['add_leave'])) {
    $eid = intval($_POST['employee_id']); $type = $_POST['leave_type'];
    $start = $_POST['start_date']; $end = $_POST['end_date']; $reason = trim($_POST['reason'] ?? '');
    if ($eid <= 0 || empty($start) || empty($end)) { $error = "Fill all fields!"; }
    else {
        $stmt = $conn->prepare("INSERT INTO leaves (employee_id, leave_type, start_date, end_date, reason, approved_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssi", $eid, $type, $start, $end, $reason, $_SESSION['user_id']);
        $stmt->execute();
        $conn->query("UPDATE attendance SET status='leave' WHERE employee_id=$eid AND date BETWEEN '$start' AND '$end' AND status='present'");
        $success = "Leave added ✅";
    }
}

// Update status
if (isset($_GET['approve'])) { $conn->query("UPDATE leaves SET status='approved', approved_by={$_SESSION['user_id']} WHERE id=".intval($_GET['approve'])); $success = "Leave approved ✅"; }
if (isset($_GET['reject'])) { $conn->query("UPDATE leaves SET status='rejected' WHERE id=".intval($_GET['reject'])); $success = "Leave rejected ✅"; }
if (isset($_GET['delete_leave'])) { $conn->query("DELETE FROM leaves WHERE id=".intval($_GET['delete_leave'])); $success = "Leave deleted ✅"; }

$filter = $_GET['filter'] ?? 'pending';
$where = ['pending'=>"l.status='pending'",'approved'=>"l.status='approved'",'all'=>"1=1"][$filter]??"1=1";
$leaves = $conn->query("SELECT l.*, e.name as employee_name FROM leaves l JOIN employees e ON l.employee_id = e.id WHERE $where ORDER BY l.start_date DESC LIMIT 100");
$employees = $conn->query("SELECT * FROM employees WHERE status='active' ORDER BY name ASC");
?>
<!DOCTYPE html>
<html>
<head>
<title>Leaves - AM BIKE PARTS</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body{margin:0;font-family:'Segoe UI',Arial;background:#f4f6f9}
.topbar{background:#1f2937;color:white;padding:14px 25px;display:flex;justify-content:space-between;align-items:center}
.topbar .logo{display:flex;align-items:center;gap:10px;font-size:18px;font-weight:700}.topbar .logo i{color:#f59e0b;font-size:22px}
.container{padding:25px;max-width:1000px;margin:0 auto}
.card{background:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08);margin-bottom:20px}.card h3{margin:0 0 15px;color:#1f2937}
input,select,textarea{width:100%;padding:10px 12px;border:2px solid #e5e7eb;border-radius:6px;font-size:14px;box-sizing:border-box;margin:4px 0 10px}
input:focus,select:focus,textarea:focus{outline:none;border-color:#f59e0b}
.btn{padding:10px 18px;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.btn-save{background:#f59e0b;color:#1f2937}.btn-approve{background:#16a34a;color:white}.btn-reject{background:#ef4444;color:white}.btn-del{background:#6b7280;color:white}
.success{background:#dcfce7;color:#16a34a;padding:12px 16px;border-radius:6px;margin-bottom:15px}
.error{background:#fef2f2;color:#dc2626;padding:12px 16px;border-radius:6px;margin-bottom:15px}
table{width:100%;border-collapse:collapse}th{background:#f9fafb;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#6b7280;border-bottom:2px solid #e5e7eb;text-align:left}
td{padding:10px 12px;border-bottom:1px solid #f3f4f6;font-size:13px}
.filter-row{display:flex;gap:10px;margin-bottom:15px}.filter-row a{padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-decoration:none;background:#e5e7eb;color:#4b5563}
.filter-row a.active{background:#f59e0b;color:#1f2937}
.status-pending{color:#f59e0b;font-weight:600}.status-approved{color:#16a34a;font-weight:600}.status-rejected{color:#dc2626;font-weight:600}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:20px}@media(max-width:800px){.grid-2{grid-template-columns:1fr}}
.lbl{font-size:11px;color:#6b7280;text-transform:uppercase;font-weight:600;display:block;margin-bottom:3px}
</style>
</head>
<body>
<div class="topbar"><div class="logo"><i class="fa-solid fa-motorcycle"></i> AM BIKE PARTS</div><div><a href="dashboard.php" style="color:#f59e0b;margin-right:15px;text-decoration:none">Dashboard</a> | <a href="employees.php" style="color:#f59e0b;margin-right:15px;text-decoration:none">Employees</a><?php echo h($_SESSION['username']??'');?> | <a style="color:white" href="logout.php">Logout</a></div></div>
<div class="container">
<h2><i class="fa fa-calendar-minus" style="color:#06b6d4"></i> Leave Management</h2>
<?php if($success):?><div class="success"><?php echo h($success);?></div><?php endif;?>
<?php if($error):?><div class="error"><?php echo h($error);?></div><?php endif;?>

<div class="grid-2">
<div class="card"><h3><i class="fa fa-plus-circle"></i> Add Leave</h3>
<form method="POST">
<span class="lbl">Employee *</span><select name="employee_id" required><option value="">-- Select --</option>
<?php while($e = $employees->fetch_assoc()):?><option value="<?php echo $e['id'];?>"><?php echo h($e['name']);?></option><?php endwhile;?></select>
<span class="lbl">Leave Type</span><select name="leave_type"><option value="sick">Sick Leave</option><option value="casual">Casual Leave</option><option value="annual">Annual Leave</option><option value="emergency">Emergency</option><option value="unpaid">Unpaid Leave</option></select>
<div class="grid-2" style="gap:10px"><div><span class="lbl">Start Date</span><input type="date" name="start_date" required></div><div><span class="lbl">End Date</span><input type="date" name="end_date" required></div></div>
<span class="lbl">Reason</span><textarea name="reason" rows="2"></textarea>
<div style="margin-top:12px"><button type="submit" name="add_leave" class="btn btn-save"><i class="fa fa-plus"></i> Add Leave</button></div></form></div>

<div class="card"><h3><i class="fa fa-info-circle"></i> Leave Types</h3>
<table><thead><tr><th>Type</th><th>Description</th></tr></thead><tbody>
<tr><td>🤒 Sick</td><td>Medical / illness</td></tr>
<tr><td>🏖️ Casual</td><td>Personal / short leave</td></tr>
<tr><td>📅 Annual</td><td>Yearly planned leave</td></tr>
<tr><td>🚨 Emergency</td><td>Urgent / unexpected</td></tr>
<tr><td>💸 Unpaid</td><td>Without pay</td></tr>
</tbody></table></div>
</div>

<div class="card">
<div class="filter-row">
<a href="?filter=pending" class="<?php echo $filter==='pending'?'active':'';?>">Pending</a>
<a href="?filter=approved" class="<?php echo $filter==='approved'?'active':'';?>">Approved</a>
<a href="?filter=all" class="<?php echo $filter==='all'?'active':'';?>">All</a>
</div>

<table><thead><tr><th>Employee</th><th>Type</th><th>From</th><th>To</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php while($l = $leaves->fetch_assoc()):?>
<tr><td><strong><?php echo h($l['employee_name']);?></strong></td><td><?php echo ucfirst($l['leave_type']);?></td>
<td><?php echo date('d-M-Y',strtotime($l['start_date']));?></td><td><?php echo date('d-M-Y',strtotime($l['end_date']));?></td>
<td><?php echo h($l['reason']??'-');?></td>
<td class="status-<?php echo $l['status'];?>"><?php echo strtoupper($l['status']);?></td>
<td>
<?php if($l['status']==='pending'):?>
<a href="?approve=<?php echo $l['id'];?>" class="btn btn-approve" style="padding:6px 10px;font-size:11px"><i class="fa fa-check"></i></a>
<a href="?reject=<?php echo $l['id'];?>" class="btn btn-reject" style="padding:6px 10px;font-size:11px"><i class="fa fa-times"></i></a>
<?php endif;?>
<a href="?delete_leave=<?php echo $l['id'];?>" class="btn btn-del" style="padding:6px 10px;font-size:11px" onclick="return confirm('Delete?')"><i class="fa fa-trash"></i></a>
</td></tr>
<?php endwhile;?>
<?php if($leaves->num_rows===0):?><tr><td colspan="7" style="text-align:center;color:#9ca3af;padding:30px">No leaves found</td></tr><?php endif;?>
</tbody></table></div>
</div>
</body>
</html>