<?php
require_once 'config/db.php'; // เชื่อมต่อฐานข้อมูล

$button_number = isset($_GET['button_number']) ? intval($_GET['button_number']) : 0;

if ($button_number <= 0) {
    echo "0"; // ค่าเริ่มต้น: ไฟปิด
    exit;
}

$stmt = $conn->prepare("SELECT led_status FROM led_command WHERE button_number = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$button_number]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if ($row) {
    echo $row['led_status']; // คืนค่า 0 หรือ 1
} else {
    echo "0"; // ไม่มีข้อมูลถือว่าไฟปิด
}
?>
