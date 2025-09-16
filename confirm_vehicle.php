<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'config/db.php';  // ต้องมีตัวแปร $conn (PDO)

// ====== LINE Messaging API ======
$CHANNEL_ACCESS_TOKEN = 'V6mwJZ2hw52Nqa3SsgWufffeR2MPTR21/KwC+mn2+Q4VxzpYwbuU+3ljeaWI5OTJNalCCd0spBTAB4t34p4nWJy21ondP6aPan0X2xoaEPEC9aFXRLB6aKghyKo/Ih0YCrAfXCE2PtUci1iSTyi1CAdB04t89/1O/w1cDnyilFU=';
$TO_ID = 'Cc451f8b8bc88e039727c50ce734fdb48';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id  = intval($_POST['user_id']);
    $vehicles = isset($_POST['vehicles']) ? $_POST['vehicles'] : [];

    if (!$user_id || empty($vehicles)) {
        echo json_encode(['success' => false, 'message' => '❌ ต้องเลือกคันรถอย่างน้อย 1 คัน']);
        exit;
    }

    try {
        // ===== ดึงชื่อผู้ใช้ =====
        $stmt = $conn->prepare("SELECT firstname, lastname FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            echo json_encode(['success' => false, 'message' => '❌ ไม่พบข้อมูลผู้ใช้']);
            exit;
        }
        $fullname = $user['firstname'] . " " . $user['lastname'];

        // ===== เก็บชื่อรถเพื่อส่ง LINE =====
        $vehicleNames = [];
        foreach ($vehicles as $vId) {
            $vStmt = $conn->prepare("SELECT vehicle_number FROM rescue_vehicles WHERE id = ?");
            $vStmt->execute([$vId]);
            $vehicle = $vStmt->fetch(PDO::FETCH_ASSOC);
            if ($vehicle) {
                $vehicleNames[] = " {$vehicle['vehicle_number']}";
            }
        }

        if (empty($vehicleNames)) {
            echo json_encode(['success' => false, 'message' => '❌ ไม่มีรถที่เลือกถูกต้อง']);
            exit;
        }

        // ===== URL สำหรับ mobile control =====
        date_default_timezone_set('Asia/Bangkok'); // ตั้งโซนเวลาเป็นไทย
        $mobileUrl = "http://localhost/webapp1/mobile.php?id=" . $user_id;

        // ===== สร้างข้อความส่งเข้า LINE =====
        $lines = [];
        $lines[] = "🚑 ส่งรถกู้ภัยแล้ว 🚑";
        //$lines[] = "ผู้แจ้งเหตุ: {$fullname}";
        $lines[] = "ไปยังลิงก์:";
        $lines[] = $mobileUrl;   // ใช้ $user_id ที่มีอยู่แล้ว
        $lines[] = "รถที่ส่งไป: " . implode(", ", $vehicleNames);
        $lines[] = "วันที่: " . date("d/m/Y");
        $lines[] = "เวลา: " . date("H:i:s");
        $text = implode("\n", $lines);

        // ===== ส่งข้อความไป LINE =====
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
            echo json_encode(['success' => false, 'message' => '❌ ส่ง LINE ไม่สำเร็จ: ' . ($err ?: 'HTTP '.$httpcode)]);
            exit;
        }

        echo json_encode([
            'success' => true,
            'message' => '✅ ส่ง LINE แจ้งรถออกเรียบร้อยแล้ว',
            'mobile_url' => $mobileUrl // เพิ่มส่ง URL ให้ JS ใช้งานได้
        ]);

    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => '❌ เกิดข้อผิดพลาด: ' . $e->getMessage()]);
    }
}
?>
