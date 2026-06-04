<?php
session_start();

$host = "db";
$user = "root";
$pass = "AmButt2025@#";
$db   = "bike_pos";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
$conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->query("SET time_zone = '+05:00';");

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

function requireRole($roles) {
    requireLogin();
    if (!in_array($_SESSION['role'] ?? '', $roles)) {
        echo "<div style='text-align:center;margin-top:100px;font-family:sans-serif'>";
        echo "<h2 style='color:red'>⛔ Access Denied</h2>";
        echo "<p>Aap ke role ko yeh page access karne ki ijazat nahi hai.</p>";
        echo "<p><a href='dashboard.php'>← Dashboard</a></p></div>";
        exit();
    }
}

function h($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

date_default_timezone_set('Asia/Karachi');