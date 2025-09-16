<?php
require_once 'config/db.php';

$lastId = isset($_GET['last']) ? intval($_GET['last']) : 0;

// ดึงแจ้งเตือนที่ยังไม่อ่านและใหม่กว่า lastId
$stmt = $conn->prepare("SELECT * FROM alerts WHERE status = 0 AND id > ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$lastId]);
$alert = $stmt->fetch();

if ($alert) {
    // JOIN กับ users เพื่อเอา lat/lng และ user_id ของคนที่กดปุ่ม
    $stmtUser = $conn->prepare("
        SELECT u.id AS user_id, u.firstname, u.lastname, u.lat, u.lng 
        FROM button_user_map m 
        JOIN users u ON m.user_id = u.id 
        WHERE m.button_number = ?
    ");
    $stmtUser->execute([$alert['button_number']]);
    $buttonUser = $stmtUser->fetch();

    $msg = "ปุ่มหมายเลข " . $alert['button_number'] . " ถูกกด";
    $lat = null;
    $lng = null;
    $user_id = null;

    if ($buttonUser) {
        $msg .= " โดย " . $buttonUser['firstname'] . " " . $buttonUser['lastname'];
        $lat = $buttonUser['lat'];
        $lng = $buttonUser['lng'];
        $user_id = $buttonUser['user_id'];
    }

    echo json_encode([
        'success'    => true,
        'message'    => $msg,
        'alert_id'   => $alert['id'],
        'created_at' => $alert['timestamp'],
        'lat'        => $lat,
        'lng'        => $lng,
        'user_id'    => $user_id
    ]);
} else {
    echo json_encode(['success' => false]);
}
