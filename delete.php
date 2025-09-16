<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_login']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

if (!isset($_GET['id'])) {
    echo "ไม่พบ ID ที่จะลบ";
    exit();
}

$id = $_GET['id'];

// ป้องกันไม่ให้แอดมินลบตัวเอง
if ($_SESSION['user_login'] == $id) {
    echo "ไม่สามารถลบตัวเองได้";
    exit();
}

// ลบข้อมูล
$stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
$stmt->execute([$id]);

header("Location: admin.php");
exit();
?>
