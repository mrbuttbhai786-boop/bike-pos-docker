<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();
requireRole(['admin']);

$success = ""; $error = "";

// Mark attendance
if (isset($_POST['mark_attendance'])) {
    $date = $_POST['date'] ?? date('Y-m-d');
    if (!empty($_POST['status'])) {
        foreach ($_POST['status'] as $eid => $status) {
            $checkIn = $_POST['check_in'][$eid] ?? null;
            $checkOut = $_POST['check_out'][$eid] ?? null;
            $notes = $_POST['notes'][$eid] ?? '';
            $in = $checkIn ? "'$checkIn'" : 'NULL';
            $out = $checkOut ? "'$checkOut'" : 'NULL';

            $existing = $conn->query("SELECT id FROM attendance WHERE employee_id = $eid AND date = '$date'");
            if ($existing->num_rows > 0) {
                $conn->query("UPDATE attendance SET status='$status', check_in=$in, check_out=$out, notes='".$conn->real_escape_string($notes)."' WHERE employee_id=$eid AND date='$date'");
            } else {
                $conn->query("INSERT INTO attendance (employee_id, date, check_in, check_out, status, notes) VALUES ($eid, '$date', $in, $out, '$status', '".$conn->real_escape_string($notes)."')");
            }
        }
        $success = "Attendance marked for " . date('d-M-Y', strtotime($date)) . " ✅";
    }
}

$date = $_GET['date'] ?? date('Y-m-d');
$employees = $conn->query("SELECT * FROM employees WHERE status='active' ORDER BY name ASC");
$attendanceData = [];
$attRes = $conn->query("SELECT * FROM attendance WHERE date = '$date'");
while ($a = $attRes->fetch_assoc()) { $attendanceData[$a['employee_id']] = $a; }
?>
<!DOCTYPE html>
<html>
<head>
<title>Attendance - AM BIKE PARTS</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body{margin:0;font-family:'Segoe UI',Arial;background:#f4f6f9}
.topbar{background:#1f2937;color:white;padding:14px 25px;display:flex;justify-content:space-between;align-items:center}
.topbar .logo{display:flex;align-items:center;gap:10px;font-size:18px;font-weight:700}.topbar .logo i{color:#f59e0b;font-size:22px}
.container{padding:25px;max-width:1000px;margin:0 auto}
.card{background:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08);margin-bottom:20px}.card h3{margin:0 0 15px;color:#1f2937}
input,select{width:100%;padding:10px 12px;border:2px solid #e5e7eb;border-radius:6px;font-size:14px;box-sizing:border-box;margin:4px 0 10px}
input:focus,select:focus{outline:none;border-color:#f59e0b}
.btn{padding:10px 18px;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.btn-save{background:#16a34a;color:white}.btn-nav{background:#3b82f6;color:white}
.success{background:#dcfce7;color:#16a34a;padding:12px 16px;border-radius:6px;margin-bottom:15px}
.error{background:#fef2f2;color:#dc2626;padding:12px 16px;border-radius:6px;margin-bottom:15px}
table{width:100%;border-collapse:collapse}th{background:#f9fafb;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#6b7280;border-bottom:2px solid #e5e7eb;text-align:left}
td{padding:10px 12px;border-bottom:1px solid #f3f4f6;font-size:13px}
.nav-row{display:flex;gap:10px;align-items:center;margin-bottom:15px;flex-wrap:wrap}
.nav-row .date-display{font-size:16px;font-weight:700;margin:0 10px}
</style>
</head>
<body>
<div class="topbar"><div class="logo"><i class="fa-solid fa-motorcycle"></i> AM BIKE PARTS</div><div><a href="dashboard.php" style="color:#f59e0b;margin-right:15px;text-decoration:none">Dashboard</a> | <a href="employees.php" style="color:#f59e0b;margin-right:15px;text-decoration:none">Employees</a><?php echo h($_SESSION['username']??'');?> | <a style="color:white" href="logout.php">Logout</a></div></div>
<div class="container">
<h2><i class="fa fa-calendar-check" style="color:#8b5cf6"></i> Daily Attendance</h2>
<?php if($success):?><div class="success"><?php echo h($success);?></div><?php endif;?>
<?php if($error):?><div class="error"><?php echo h($error);?></div><?php endif;?>

<div class="nav-row">
<a href="?date=<?php echo date('Y-m-d',strtotime($date.' -1 day'));?>" class="btn btn-nav"><i class="fa fa-chevron-left"></i></a>
<span class="date-display"><?php echo date('l, d-M-Y', strtotime($date));?></span>
<a href="?date=<?php echo date('Y-m-d',strtotime($date.' +1 day'));?>" class="btn btn-nav"><i class="fa fa-chevron-right"></i></a>
<a href="?date=<?php echo date('Y-m-d');?>" class="btn btn-nav">Today</a>
</div>

<div class="card"><h3>Mark Attendance</h3>
<form method="POST">
<input type="hidden" name="date" value="<?php echo $date;?>">
<table><thead><tr><th>Employee</th><th>Status</th><th>Check In</th><th>Check Out</th><th>Notes</th></tr></thead><tbody>
<?php while($e = $employees->fetch_assoc()): $att = $attendanceData[$e['id']] ?? null;?>
<tr>
<td><strong><?php echo h($e['name']);?></strong> <small>(<?php echo h($e['position']??'Staff');?>)</small></td>
<td>
<select name="status[<?php echo $e['id'];?>]">
<option value="present" <?php echo ($att['status']??'')==='present'?'selected':'';?>>✅ Present</option>
<option value="absent" <?php echo ($att['status']??'')==='absent'?'selected':'';?>>❌ Absent</option>
<option value="half_day" <?php echo ($att['status']??'')==='half_day'?'selected':'';?>>🌓 Half Day</option>
<option value="leave" <?php echo ($att['status']??'')==='leave'?'selected':'';?>>📋 On Leave</option>
</select>
</td>
<td><input type="time" name="check_in[<?php echo $e['id'];?>]" value="<?php echo $att['check_in']??'09:00';?>"></td>
<td><input type="time" name="check_out[<?php echo $e['id'];?>]" value="<?php echo $att['check_out']??'';?>"></td>
<td><input type="text" name="notes[<?php echo $e['id'];?>]" value="<?php echo h($att['notes']??'');?>" placeholder="Optional"></td>
</tr>
<?php endwhile;?>
</tbody></table>
<?php if($employees->num_rows > 0):?>
<div style="margin-top:15px"><button type="submit" name="mark_attendance" class="btn btn-save"><i class="fa fa-save"></i> Save Attendance</button></div>
<?php endif;?>
</form></div>
</div>
</body>
</html>