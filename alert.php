<?php
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['button']) && isset($_POST['timestamp'])) {
    $button = intval($_POST['button']);
    $timestamp = $_POST['timestamp']; // "YYYY-MM-DD HH:MM:SS"

    try {
        // 1) Insert เข้า alerts (คงเดิม)
        $stmt = $conn->prepare("INSERT INTO alerts (button_number) VALUES (?)");
        $stmt->execute([$button]);

        // 2) Insert เข้า save_log พร้อม timestamp + ป้องกัน duplicate
        $sql = "
            INSERT INTO save_log (button_number, alert_timestamp)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE
                alert_timestamp = VALUES(alert_timestamp)
        ";
        $stmt2 = $conn->prepare($sql);
        $stmt2->execute([$button, $timestamp]);

        echo "OK";
    } catch (PDOException $e) {
        http_response_code(500);
        echo "ERROR: " . $e->getMessage();
    }
} else {
    http_response_code(400);
    echo "Invalid Request";
}
?>
