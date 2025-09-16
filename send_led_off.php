<?php
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['button_number']) && isset($_POST['led_status'])) {
    try {
        $button_number = intval($_POST['button_number']);
        $led_status = $_POST['led_status'];

        // อัปเดตถ้ามีอยู่แล้ว
        $stmt = $conn->prepare("UPDATE led_command SET led_status = ?, updated_at = NOW() WHERE button_number = ?");
        $stmt->execute([$led_status, $button_number]);

        // ถ้ายังไม่มี ให้แทรกใหม่
        if ($stmt->rowCount() === 0) {
            $stmt = $conn->prepare("INSERT INTO led_command (button_number, led_status, updated_at) VALUES (?, ?, NOW())");
            $stmt->execute([$button_number, $led_status]);
        }

        echo "✅ สั่ง LED ดับแล้ว (button $button_number)";
    } catch (PDOException $e) {
        echo "❌ เกิดข้อผิดพลาด: " . $e->getMessage();
    }
} else {
    echo "❌ ข้อมูลไม่ครบถ้วน";
}
