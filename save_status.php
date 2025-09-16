<?php
require_once 'config/db.php';
header('Content-Type: application/json');

$btn = isset($_POST['button_number']) ? intval($_POST['button_number']) : 0;
$remaining_seconds = isset($_POST['remaining_seconds']) ? intval($_POST['remaining_seconds']) : null;
$remaining_time_str = isset($_POST['remaining_time_str']) ? $_POST['remaining_time_str'] : null;

if ($btn < 1 || $btn > 4) {
    http_response_code(400);
    echo json_encode(['success'=>false, 'error'=>'invalid button_number']);
    exit;
}

try {
    if ($remaining_seconds !== null && $remaining_time_str !== null) {
        // หา row ล่าสุดของปุ่มนี้
        $stmt = $conn->prepare("SELECT id FROM save_log WHERE button_number = :btn ORDER BY alert_timestamp DESC LIMIT 1");
        $stmt->execute([':btn' => $btn]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            // มี row อยู่แล้ว → UPDATE
            $stmt2 = $conn->prepare("
                UPDATE save_log 
                SET remaining_seconds = :rs, remaining_time_str = :rts
                WHERE id = :id
            ");
            $stmt2->execute([
                ':rs' => $remaining_seconds,
                ':rts' => $remaining_time_str,
                ':id' => $row['id']
            ]);
        } else {
            // ไม่มี row → INSERT
            $stmt2 = $conn->prepare("
                INSERT INTO save_log (button_number, remaining_seconds, remaining_time_str)
                VALUES (:btn, :rs, :rts)
            ");
            $stmt2->execute([
                ':btn' => $btn,
                ':rs' => $remaining_seconds,
                ':rts' => $remaining_time_str
            ]);
        }
    }

    echo json_encode(['success'=>true]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success'=>false, 'error'=>$e->getMessage()]);
}
?>
