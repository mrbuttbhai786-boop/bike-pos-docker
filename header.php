<?php if(!isset($_SESSION)) session_start(); ?>
<!DOCTYPE html>
<html>
<head>
<title>AM BIKE PARTS</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
body{margin:0;font-family:'Segoe UI',Arial;background:#f4f6f9;color:#2c3e50}
.header{background:#1f2937;color:white;padding:18px 25px;display:flex;justify-content:space-between;align-items:center}
.logo{display:flex;align-items:center;gap:12px;font-weight:600;font-size:18px}
.logo i{font-size:22px;color:#f59e0b;text-shadow:0 2px 6px rgba(0,0,0,0.4);animation:floatBike 3s ease-in-out infinite}
@keyframes floatBike{0%,100%{transform:translateY(0)}50%{transform:translateY(-4px)}}
.sidebar{width:230px;height:100vh;background:#111827;position:fixed;padding-top:20px}
.sidebar a{display:block;padding:14px 20px;color:#cbd5e1;text-decoration:none;font-size:14px;transition:0.2s}
.sidebar a:hover{background:#1f2937;color:white}
.content{margin-left:230px;padding:30px}
</style>
</head>
<body>
<div class="header"><div class="logo"><i class="fa-solid fa-motorcycle"></i>AM BIKE PARTS</div><div><?php echo $_SESSION['username'] ?? ''; ?> | <a style="color:white" href="logout.php">Logout</a></div></div>