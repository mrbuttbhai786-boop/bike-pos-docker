<?php
require_once __DIR__ . '/includes/config.php';
requireLogin();
requireRole(['admin']);

$success = ""; $error = "";

if (isset($_POST['add_expense'])) {
    $category = trim($_POST['category']); $employee_id = intval($_POST['employee_id'] ?? 0);
    $description = trim($_POST['description'] ?? ''); $amount = floatval($_POST['amount']);
    $expense_date = $_POST['expense_date'];
    if (empty($category) || $amount <= 0) { $error = "Category & amount required!"; }
    else {
        $empId = ($category === 'Salary' && $employee_id > 0) ? $employee_id : 'NULL';
        $stmt = $conn->prepare("INSERT INTO expenses (category, employee_id, description, amount, expense_date, created_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sisdsi", $category, $empId, $description, $amount, $expense_date, $_SESSION['user_id']);
        $stmt->execute(); $success = "Expense added ✅";
    }
}
if (isset($_GET['delete'])) { $conn->query("DELETE FROM expenses WHERE id = " . intval($_GET['delete'])); $success = "Expense deleted ✅"; }

$filter = $_GET['filter'] ?? 'month';
if ($filter === 'today') { $expenses = $conn->query("SELECT e.*, emp.name as employee_name FROM expenses e LEFT JOIN employees emp ON e.employee_id = emp.id WHERE e.expense_date = CURDATE() ORDER BY e.expense_date DESC, e.id DESC"); }
elseif ($filter === 'week') { $expenses = $conn->query("SELECT e.*, emp.name as employee_name FROM expenses e LEFT JOIN employees emp ON e.employee_id = emp.id WHERE e.expense_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) ORDER BY e.expense_date DESC, e.id DESC"); }
else { $expenses = $conn->query("SELECT e.*, emp.name as employee_name FROM expenses e LEFT JOIN employees emp ON e.employee_id = emp.id WHERE MONTH(e.expense_date) = MONTH(CURDATE()) AND YEAR(e.expense_date) = YEAR(CURDATE()) ORDER BY e.expense_date DESC, e.id DESC"); }

$totalExpense = 0; $expensesCopy = [];
while ($row = $expenses->fetch_assoc()) { $expensesCopy[] = $row; $totalExpense += $row['amount']; }

$employees = $conn->query("SELECT * FROM employees WHERE status='active' ORDER BY name ASC");
?>
<!DOCTYPE html>
<html>
<head>
<title>Expenses - AM BIKE PARTS</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body{margin:0;font-family:'Segoe UI',Arial;background:#f4f6f9}
.topbar{background:#1f2937;color:white;padding:14px 25px;display:flex;justify-content:space-between;align-items:center}
.topbar .logo{display:flex;align-items:center;gap:10px;font-size:18px;font-weight:700}.topbar .logo i{color:#f59e0b;font-size:22px}
.container{padding:25px;max-width:1200px;margin:0 auto}
.card{background:white;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(0,0,0,0.08);margin-bottom:20px}.card h3{margin:0 0 15px;color:#1f2937}
input,select,textarea{width:100%;padding:10px 12px;border:2px solid #e5e7eb;border-radius:6px;font-size:14px;box-sizing:border-box;margin:4px 0 10px}
input:focus,select:focus,textarea:focus{outline:none;border-color:#f59e0b}
.btn{padding:10px 18px;border:none;border-radius:6px;font-weight:600;cursor:pointer;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;gap:6px}
.btn-save{background:#f59e0b;color:#1f2937}.btn-del{background:#ef4444;color:white}
.success{background:#dcfce7;color:#16a34a;padding:12px 16px;border-radius:6px;margin-bottom:15px}
.error{background:#fef2f2;color:#dc2626;padding:12px 16px;border-radius:6px;margin-bottom:15px}
table{width:100%;border-collapse:collapse}th{background:#f9fafb;padding:10px 12px;font-size:11px;text-transform:uppercase;color:#6b7280;border-bottom:2px solid #e5e7eb;text-align:left}
td{padding:10px 12px;border-bottom:1px solid #f3f4f6;font-size:13px}
.grid-2{display:grid;grid-template-columns:1fr 1fr;gap:20px}@media(max-width:800px){.grid-2{grid-template-columns:1fr}}
.lbl{font-size:11px;color:#6b7280;text-transform:uppercase;font-weight:600;display:block;margin-bottom:3px}
.total-box{text-align:center;padding:20px;background:#fef3c7;border-radius:8px;margin-bottom:15px}.total-box .amount{font-size:28px;font-weight:700;color:#d97706}
.filter-row{display:flex;gap:10px;margin-bottom:15px}.filter-row a{padding:8px 16px;border-radius:20px;font-size:12px;font-weight:600;text-decoration:none;background:#e5e7eb;color:#4b5563}
.filter-row a.active{background:#f59e0b;color:#1f2937}
</style>
</head>
<body>
<div class="topbar"><div class="logo"><i class="fa-solid fa-motorcycle"></i> AM BIKE PARTS</div><div><a href="dashboard.php" style="color:#f59e0b;margin-right:15px;text-decoration:none">Dashboard</a><?php echo h($_SESSION['username']??'');?> | <a style="color:white" href="logout.php">Logout</a></div></div>
<div class="container">
<h2><i class="fa fa-money-bill-wave" style="color:#f59e0b"></i> Expenses</h2>
<?php if($success):?><div class="success"><?php echo h($success);?></div><?php endif;?>
<?php if($error):?><div class="error"><?php echo h($error);?></div><?php endif;?>

<div class="grid-2">
<div class="card"><h3><i class="fa fa-plus-circle"></i> Add Expense</h3>
<form method="POST">
<span class="lbl">Category *</span>
<select name="category" id="expense_category" onchange="toggleEmployee()" required>
<option value="">-- Select --</option>
<option value="Salary">Salary</option><option value="Rent">Rent</option><option value="Electricity Bill">Electricity Bill</option>
<option value="Internet">Internet</option><option value="Transport">Transport</option><option value="Repair & Maintenance">Repair & Maintenance</option>
<option value="Shop Supplies">Shop Supplies</option><option value="Marketing">Marketing</option><option value="Other">Other</option>
</select>

<div id="employee_select" style="display:none">
<span class="lbl">Select Employee</span>
<select name="employee_id">
<option value="0">-- Select Employee --</option>
<?php while($emp = $employees->fetch_assoc()):?>
<option value="<?php echo $emp['id'];?>"><?php echo h($emp['name']);?> — <?php echo h($emp['position']??'Staff');?> (Rs. <?php echo number_format($emp['monthly_salary']);?>/mo)</option>
<?php endwhile;?>
</select>
</div>

<span class="lbl">Amount (Rs.) *</span><input type="number" step="0.01" name="amount" required>
<span class="lbl">Date</span><input type="date" name="expense_date" value="<?php echo date('Y-m-d');?>">
<span class="lbl">Description</span><textarea name="description" rows="2"></textarea>
<div style="margin-top:12px"><button type="submit" name="add_expense" class="btn btn-save"><i class="fa fa-save"></i> Save Expense</button></div></form></div>

<div class="card"><h3><i class="fa fa-list"></i> Expense List</h3>
<div class="total-box">Total: <span class="amount">Rs. <?php echo number_format($totalExpense);?></span></div>
<div class="filter-row"><a href="?filter=today" class="<?php echo $filter==='today'?'active':'';?>">Today</a><a href="?filter=week" class="<?php echo $filter==='week'?'active':'';?>">This Week</a><a href="?filter=month" class="<?php echo $filter==='month'?'active':'';?>">This Month</a></div>
<?php if(count($expensesCopy)>0):?>
<table><thead><tr><th>Date</th><th>Category</th><th>For</th><th>Amount</th><th>Desc</th><th></th></tr></thead><tbody>
<?php foreach($expensesCopy as $row):?>
<tr><td><?php echo $row['expense_date'];?></td><td><strong><?php echo h($row['category']);?></strong></td><td><?php echo h($row['employee_name']??'-');?></td><td>Rs. <?php echo number_format($row['amount']);?></td><td><?php echo h($row['description']??'-');?></td><td><a href="?delete=<?php echo $row['id'];?>" class="btn btn-del" style="padding:4px 8px;font-size:11px" onclick="return confirm('Delete?')"><i class="fa fa-trash"></i></a></td></tr>
<?php endforeach;?></tbody></table>
<?php else:?><p style="text-align:center;color:#9ca3af;padding:20px">No expenses</p><?php endif;?>
</div></div></div>

<script>
function toggleEmployee(){document.getElementById('employee_select').style.display = document.getElementById('expense_category').value === 'Salary' ? 'block' : 'none';}
</script>
</body>
</html>