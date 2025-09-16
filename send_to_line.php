<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'config/db.php';  // ต้องมีตัวแปร $conn (PDO)

// ====== LINE Messaging API ======
$CHANNEL_ACCESS_TOKEN = 'V6mwJZ2hw52Nqa3SsgWufffeR2MPTR21/KwC+mn2+Q4VxzpYwbuU+3ljeaWI5OTJNalCCd0spBTAB4t34p4nWJy21ondP6aPan0X2xoaEPEC9aFXRLB6aKghyKo/Ih0YCrAfXCE2PtUci1iSTyi1CAdB04t89/1O/w1cDnyilFU=';
$TO_ID = 'Cc451f8b8bc88e039727c50ce734fdb48'; // userId หรือ groupId ที่จะ push

try {
    // ===== 1) รับค่า button_number จาก JS =====
    $buttonNumber = isset($_POST['button_number']) ? intval($_POST['button_number']) : 0;
    if ($buttonNumber <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'ไม่พบ button_number']);
        exit;
    }

    // ===== 2) หา user_id จาก button_user_map =====
    $stmtMap = $conn->prepare("SELECT user_id FROM button_user_map WHERE button_number = ? LIMIT 1");
    $stmtMap->execute([$buttonNumber]);
    $map = $stmtMap->fetch(PDO::FETCH_ASSOC);
    $userId = isset($map['user_id']) ? intval($map['user_id']) : 0;

    if ($userId <= 0) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'ไม่พบผู้ใช้ที่เชื่อมกับปุ่มนี้']);
        exit;
    }

    // ===== 3) ดึงข้อมูลผู้ใช้จาก users =====
    $stmtUser = $conn->prepare("
        SELECT firstname, lastname, gender, age, citizen_id, hn, height, weight, blood_group, chronic_disease, drug_allergy, emergency_phone, numpeople
        FROM users
        WHERE id = ?
        LIMIT 1
    ");
    $stmtUser->execute([$userId]);
    $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'ไม่พบข้อมูลผู้ใช้ (users)']);
        exit;
    }

    // ===== 4) ทำความสะอาดค่า (ถ้า null) =====
    $firstname        = $user['firstname']        ?? '-';
    $lastname         = $user['lastname']         ?? '-';
    $gender           = $user['gender']           ?? '-';
    $age              = $user['age']              ?? '-';
    $citizen_id       = $user['citizen_id']       ?? '-';
    $hn               = $user['hn']               ?? '-';
    $height           = $user['height']           ?? '-';
    $weight           = $user['weight']           ?? '-';
    $blood_group      = $user['blood_group']      ?? '-';
    $chronic_disease  = $user['chronic_disease']  ?? '-';
    $drug_allergy     = $user['drug_allergy']     ?? '-';
    $emergency_phone  = $user['emergency_phone']  ?? '-';
    $numpeople        = $user['numpeople']        ?? '-'; // ✅ เพิ่ม numpeople

    // ===== 5) สร้างลิงก์สำหรับติดตาม =====
    $link = "http://localhost/webapp1/mobile.php?id=" . $userId;

    // ===== 6) ฟอร์แมตข้อความ LINE =====
    $lines = [];
    $lines[] = "🚨 แจ้งกู้ภัย 🚨";
    //$lines[] = "ชื่อ: {$firstname} {$lastname}";
    //$lines[] = "เพศ: {$gender}";
    //$lines[] = "อายุ: {$age} ปี";
    //$lines[] = "เลขบัตรประชาชน: {$citizen_id}";
    //$lines[] = "HN: {$hn}";
    //$lines[] = "ส่วนสูง: {$height} ซม.";
    //$lines[] = "น้ำหนัก: {$weight} กก.";
    //$lines[] = "กรุ๊ปเลือด: {$blood_group}";
    //$lines[] = "โรคประจำตัว: {$chronic_disease}";
    //$lines[] = "ประวัติยาที่แพ้: {$drug_allergy}";
    $lines[] = "เบอร์ติดต่อฉุกเฉิน: {$emergency_phone}";
    $lines[] = "จำนวนผู้ป่วยในบ้าน: {$numpeople}"; // ✅ เพิ่มแสดง numpeople
    $lines[] = "";
    $lines[] = "ลิงก์: {$link}";

    $text = implode("\n", $lines);

    // ===== 7) ส่งข้อความไป LINE =====
    $endpoint = 'https://api.line.me/v2/bot/message/push';
    $messages = [['type' => 'text', 'text' => $text]];
    $payload = json_encode(['to' => $TO_ID, 'messages' => $messages], JSON_UNESCAPED_UNICODE);

    $ch = curl_init($endpoint);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $CHANNEL_ACCESS_TOKEN
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $result = curl_exec($ch);
    $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err || $httpcode < 200 || $httpcode >= 300) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => $err ?: ('HTTP '.$httpcode), 'resp' => $result]);
        exit;
    }

    // ===== 8) สำเร็จ =====
    echo json_encode(['ok' => true]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error: ' . $e->getMessage()]);
}
