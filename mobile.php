<?php
require_once 'config/db.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  echo "❌ ไม่พบ ID ของผู้ใช้ในลิงก์";
  exit;
}

$user_id = intval($_GET['id']);

$stmt = $conn->prepare("
  SELECT users.id AS user_id, users.firstname, users.lastname, users.lat, users.lng, button_user_map.button_number
  FROM users
  JOIN button_user_map ON users.id = button_user_map.user_id
  WHERE users.id = ?
");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
  echo "❌ ไม่พบข้อมูลผู้ใช้ ID: $user_id";
  exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ควบคุม LED ของ <?= htmlspecialchars($user['firstname']) ?></title>
  <style>
    body {
      font-family: sans-serif;
      padding: 20px;
      margin: 0;
      background-color: #f2f2f2;
    }
    .user-card {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 25px;
      background-color: #fff;
      border-radius: 12px;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
      padding: 20px;
      margin-top: 5px;
      text-align: center;
    }

    .user-name {
      font-size: 20px;
      margin-bottom: 20px;
      color: #444;
    }

    .button {
      font-size: 18px;
      padding: 14px;
      background-color: black;
      color: white;
      border: none;
      border-radius: 10px;
      cursor: pointer;
      width: 100%;
      max-width: 300px;
      transition: background-color 0.2s ease, transform 0.15s ease;
    }

    .button:hover {
      background-color: #111;
      transform: translateY(-2px);
    }

    .button:last-child:hover {
      background-color: #222;
    }

    /* ==================== ฟอร์มเลือกคันรถ ==================== */
    #dispatchForm {
      width: 100%;
      max-width: 320px;
      display: flex;
      flex-direction: column;
      gap: 15px;
      margin-top: 20px;
    }

    #dispatchForm h3 {
      margin: 0 0 10px 0;
      font-size: 20px;
      color: #222;
      text-align: center;
    }

    .vehicle-option {
      display: flex;
      align-items: center;
      justify-content: space-between;
      background-color: #eee;
      padding: 12px 16px;
      border-radius: 10px;
      cursor: pointer;
      transition: background-color 0.2s ease, box-shadow 0.2s ease;
      font-size: 18px;
      user-select: none;
    }

    .vehicle-option:hover {
      background-color: #ddd;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }

    .vehicle-option input[type="checkbox"] {
      transform: scale(1.4); /* ทำให้กดง่ายบนมือถือ */
      cursor: pointer;
    }

    #dispatchForm button[type="submit"] {
      background-color: #28a745;
      color: white;
      font-size: 18px;
      padding: 14px;
      border-radius: 10px;
      border: none;
      cursor: pointer;
      transition: background-color 0.2s ease, transform 0.15s ease;
    }

    #dispatchForm button[type="submit"]:hover {
      background-color: #218838;
      transform: translateY(-2px);
    }

    @media (max-width: 480px) {
      .button, #dispatchForm button[type="submit"] {
        font-size: 20px;
        padding: 16px;
      }
      .vehicle-option {
        font-size: 20px;
        padding: 16px;
      }
      .vehicle-option input[type="checkbox"] {
        transform: scale(1.6);
      }
    }
  </style>
</head>
<body>

  <div class="user-card">
    <div class="user-name">
      ผู้ใช้: <strong><?= htmlspecialchars($user['firstname'] . ' ' . $user['lastname']) ?></strong>
    </div>

    <!-- ปุ่ม GPS -->
    <button onclick="openGPS(<?= $user['lat'] ?>, <?= $user['lng'] ?>)" class="button">GPS</button>
    
    <!-- ปุ่มกำลังเดินทาง -->
    <button onclick="sendTravel(<?= $user['button_number'] ?>, <?= $user['user_id'] ?>)" class="button">กำลังเดินทาง</button>

    <!-- ฟอร์มเลือกคันรถ -->
    <form id="dispatchForm">
      <h3>เลือกคันรถที่จะออก</h3>

      <label class="vehicle-option">
        คัน 1
        <input type="checkbox" name="vehicles[]" value="1">
      </label>

      <label class="vehicle-option">
        คัน 2
        <input type="checkbox" name="vehicles[]" value="2">
      </label>

      <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">

      <button type="submit">ยืนยันรถออกปฏิบัติการ</button>
    </form>
  </div>

    <!-- ปุ่มถึงจุดหมาย -->
    <!-- <button onclick="sendLedOff(<?= $user['button_number'] ?>)" class="button">ถึงจุดหมาย</button> -->

  </div>

  <script>
    function sendLedOff(buttonNumber) {
      fetch('send_led_off.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'button_number=' + buttonNumber + '&led_status=0'
      })
      .then(res => res.text())
      .then(msg => alert(msg))
      .catch(err => alert("❌ ผิดพลาด: " + err));
    }

    function sendTravel(buttonNumber, userId) {
      fetch('update_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'user_id=' + userId + '&status=1'
      })
      .then(res => res.text())
      .then(msg => alert(msg))
      .catch(err => alert("❌ ผิดพลาด: " + err));
    }

    function openGPS(lat, lng) {
      if (!lat || !lng) {
        alert("❌ ไม่มีพิกัด GPS");
        return;
      }
      const url = `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}`;
      window.open(url, "_blank");
    }

    // ================== ส่ง LINE ==================
    document.getElementById('dispatchForm').addEventListener('submit', function(e){
      e.preventDefault();
      const data = new FormData(this);

      fetch('confirm_vehicle.php', {
        method: 'POST',
        body: data
      })
      .then(res => res.json())
      .then(resp => {
        alert(resp.message);
      })
      .catch(err => alert("❌ Error: " + err));
    });
  </script>

  </script>

</body>
</html>
