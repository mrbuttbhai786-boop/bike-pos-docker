<?php
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

function requireRole($roles) {
    requireLogin();
    if (!in_array($_SESSION['role'] ?? '', $roles)) {
        // Agar unauthorized hai to dashboard ki jagah billing.php pe redirect karo (ya jo bhi safe page ho)
        echo "<h2 style='text-align:center;margin-top:100px;color:red'>⛔ Access Denied</h2>";
        echo "<p style='text-align:center'>Aap ke role ko yeh page access karne ki ijazat nahi hai.</p>";
        echo "<p style='text-align:center'><a href='dashboard.php'>← Dashboard</a></p>";
        exit();
    }
}

function h($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}