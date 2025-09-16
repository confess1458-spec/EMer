<?php
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $button_number = isset($_POST['button_number']) ? intval($_POST['button_number']) : 0;
    $user_id       = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    $status        = isset($_POST['status']) ? intval($_POST['status']) : 0;

    if ($button_number > 0) {

        // === อัปเดตตาราง led_command ===
        $stmt = $conn->prepare("UPDATE led_command SET led_status=?, updated_at=NOW() WHERE button_number=?");
        $stmt->execute([$status, $button_number]);

        if ($stmt->rowCount() === 0) {
            $stmt = $conn->prepare("INSERT INTO led_command (button_number, led_status, updated_at) VALUES (?, ?, NOW())");
            $stmt->execute([$button_number, $status]);
        }

        // === อัปเดตตาราง status_user ===
        $stmt = $conn->prepare("SELECT id FROM status_user WHERE button_number=?");
        $stmt->execute([$button_number]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $stmt = $conn->prepare("UPDATE status_user SET status=? WHERE button_number=?");
            $stmt->execute([$status, $button_number]);
        } else {
            if ($user_id > 0) {
                $stmt = $conn->prepare("INSERT INTO status_user (user_id, button_number, status) VALUES (?, ?, ?)");
                $stmt->execute([$user_id, $button_number, $status]);
            } else {
                $stmt = $conn->prepare("INSERT INTO status_user (button_number, status) VALUES (?, ?)");
                $stmt->execute([$button_number, $status]);
            }
        }

        // === เพิ่มส่วนบันทึก receive_time ใน save_log ===
        try {
            // อัปเดตแถวล่าสุดของปุ่มนั้น
            $stmt = $conn->prepare("
                UPDATE save_log
                SET receive_time = NOW()
                WHERE button_number = ?
                ORDER BY alert_timestamp DESC
                LIMIT 1
            ");
            $stmt->execute([$button_number]);
        } catch (PDOException $e) {
            // ถ้าเกิดปัญหา ก็ยังคงส่งข้อความ
            error_log("Error updating receive_time: " . $e->getMessage());
        }

        echo "✅ อัปเดตสำเร็จ (user_id=$user_id, button_number=$button_number, status=$status)";

    } elseif ($user_id > 0) {
        // === อัปเดตด้วย user_id แทน ===
        $stmt = $conn->prepare("SELECT button_number FROM status_user WHERE user_id=?");
        $stmt->execute([$user_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row && isset($row['button_number'])) {
            $btn = intval($row['button_number']);
            $stmt = $conn->prepare("UPDATE status_user SET status=? WHERE button_number=?");
            $stmt->execute([$status, $btn]);

            // อัปเดต receive_time ด้วย
            try {
                $stmt2 = $conn->prepare("
                    UPDATE save_log
                    SET receive_time = NOW()
                    WHERE button_number = ?
                    ORDER BY alert_timestamp DESC
                    LIMIT 1
                ");
                $stmt2->execute([$btn]);
            } catch (PDOException $e) {
                error_log("Error updating receive_time: " . $e->getMessage());
            }

            echo "✅ อัปเดตสำเร็จ (user_id=$user_id, button_number=$btn, status=$status)";
        } else {
            echo "❌ ไม่พบ button_number ของ user_id=$user_id";
        }

    } else {
        echo "❌ ต้องส่งค่า button_number หรือ user_id";
    }

} else {
    echo "❌ Method ต้องเป็น POST";
}
