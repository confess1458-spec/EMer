<?php
session_start();
require_once 'config/db.php';

// ตรวจสอบสิทธิ์
if (!isset($_SESSION['user_login']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// ถ้ามีการ submit ฟอร์ม
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // ข้อมูลคนแรก
    $firstname        = $_POST['firstname'];
    $lastname         = $_POST['lastname'];
    $gender           = $_POST['gender'];
    $citizen_id       = $_POST['citizen_id'];
    $hn               = $_POST['hn'];
    $birthdate        = $_POST['birthdate'];
    $blood_group      = $_POST['blood_group'];
    $height           = !empty($_POST['height']) ? $_POST['height'] : null;
    $weight           = !empty($_POST['weight']) ? $_POST['weight'] : null;
    $chronic_disease  = $_POST['chronic_disease'];
    $drug_allergy     = $_POST['drug_allergy'];
    $emergency_phone  = $_POST['emergency_phone'];
    $lat              = $_POST['lat'];
    $lng              = $_POST['lng'];
    $age              = !empty($_POST['age']) ? (int)$_POST['age'] : null;

    // ข้อมูลคนที่สอง
    $firstname2       = $_POST['firstname2'] ?? null;
    $lastname2        = $_POST['lastname2'] ?? null;
    $gender2          = $_POST['gender2'] ?? null;
    $citizen_id2      = $_POST['citizen_id2'] ?? null;
    $hn2              = $_POST['hn2'] ?? null;
    $birthdate2       = $_POST['birthdate2'] ?? null;
    $blood_group2     = $_POST['blood_group2'] ?? null;
    $height2          = !empty($_POST['height2']) ? $_POST['height2'] : null;
    $weight2          = !empty($_POST['weight2']) ? $_POST['weight2'] : null;
    $chronic_disease2 = $_POST['chronic_disease2'] ?? null;
    $drug_allergy2    = $_POST['drug_allergy2'] ?? null;
    $age2             = !empty($_POST['age2']) ? (int)$_POST['age2'] : null;

    // จำนวนคนในบ้าน
    $Numpeople = 1;
    if ($firstname2 || $lastname2) {
        $Numpeople = 2;
    }

    // เพิ่มข้อมูลลงในฐานข้อมูล
    $stmt = $conn->prepare("INSERT INTO users 
    (firstname, lastname, userid, password, u_role, gender, citizen_id, hn, birthdate, age, blood_group, height, weight, chronic_disease, drug_allergy, emergency_phone, lat, lng,
     firstname2, lastname2, gender2, citizen_id2, hn2, birthdate2, age2, blood_group2, height2, weight2, chronic_disease2, drug_allergy2, Numpeople) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->execute([
        $firstname,
        $lastname,
        uniqid('user_'),
        password_hash("123456", PASSWORD_DEFAULT),
        'user',
        $gender,
        $citizen_id,
        $hn,
        $birthdate,
        $age,
        $blood_group,
        $height,
        $weight,
        $chronic_disease,
        $drug_allergy,
        $emergency_phone,
        $lat,
        $lng,
        $firstname2,
        $lastname2,
        $gender2,
        $citizen_id2,
        $hn2,
        $birthdate2,
        $age2,
        $blood_group2,
        $height2,
        $weight2,
        $chronic_disease2,
        $drug_allergy2,
        $Numpeople
    ]);

    header("Location: admin.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <title>เพิ่มข้อมูลผู้ใช้</title>
  <style>
     body {
      font-family: 'Segoe UI', sans-serif;
      background: #f2f2f2;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      margin: 0;
      padding: 20px;
    }

    .form-container {
      background: white;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
      width: 100%;
      max-width: 450px;
      box-sizing: border-box;
    }

    .form-container h2 {
      margin-bottom: 20px;
      text-align: center;
    }

    input[type="text"], input[type="number"], input[type="date"], select, button {
      width: 100%;
      padding: 10px;
      margin-bottom: 15px;
      font-size: 16px;
      border: 1px solid #ccc;
      border-radius: 5px;
      box-sizing: border-box;
    }

    button {
      background: #27ae60;
      color: white;
      cursor: pointer;
    }

    button:hover {
      background: #219150;
    }

    a {
      text-decoration: none;
      color: #555;
      display: block;
      text-align: center;
      margin-top: 10px;
    }

    @media (max-width: 480px) {
      .form-container {
        padding: 20px;
      }
      input, select, button {
        font-size: 14px;
        padding: 8px;
      }
    }
  </style>
</head>
<body>

<div class="form-container">
  <h2>เพิ่มข้อมูลผู้ใช้</h2>
  <form method="post">
    <h3>ผู้ป่วยคนที่ 1</h3>
    <input type="text" name="firstname" placeholder="ชื่อ" required>
    <input type="text" name="lastname" placeholder="นามสกุล" required>
    <select name="gender" required>
      <option value="">-- เลือกเพศ --</option>
      <option value="ชาย">ชาย</option>
      <option value="หญิง">หญิง</option>
    </select>
    <input type="text" name="citizen_id" placeholder="เลขบัตรประชาชน">
    <input type="text" name="hn" placeholder="เลข Hospital Number (HN)">
    <input type="date" name="birthdate" placeholder="วันเกิด">
    <input type="number" name="age" placeholder="อายุ" value="<?=htmlspecialchars($_POST['age']??'')?>">
    <select name="blood_group">
      <option value="">-- เลือกกรุ๊ปเลือด --</option>
      <option value="A">A</option>
      <option value="B">B</option>
      <option value="AB">AB</option>
      <option value="O">O</option>
    </select>
    <input type="number" step="0.01" name="height" placeholder="ส่วนสูง (ซม.)">
    <input type="number" step="0.01" name="weight" placeholder="น้ำหนัก (กก.)">
    <input type="text" name="chronic_disease" placeholder="โรคประจำตัว">
    <input type="text" name="drug_allergy" placeholder="ประวัติแพ้ยา / อาหาร / สารเคมี">
    <input type="text" name="emergency_phone" placeholder="เบอร์โทรฉุกเฉิน">
    <input type="text" name="lat" placeholder="Latitude">
    <input type="text" name="lng" placeholder="Longitude">

    <h3>ผู้ป่วยคนที่ 2 (ถ้ามี)</h3>
    <input type="text" name="firstname2" placeholder="ชื่อ">
    <input type="text" name="lastname2" placeholder="นามสกุล">
    <select name="gender2">
      <option value="">-- เลือกเพศ --</option>
      <option value="ชาย">ชาย</option>
      <option value="หญิง">หญิง</option>
    </select>
    <input type="text" name="citizen_id2" placeholder="เลขบัตรประชาชน">
    <input type="text" name="hn2" placeholder="เลข Hospital Number (HN)">
    <input type="date" name="birthdate2" placeholder="วันเกิด">
    <input type="number" name="age2" placeholder="อายุ" value="<?=htmlspecialchars($_POST['age2']??'')?>">
    <select name="blood_group2">
      <option value="">-- เลือกกรุ๊ปเลือด --</option>
      <option value="A">A</option>
      <option value="B">B</option>
      <option value="AB">AB</option>
      <option value="O">O</option>
    </select>
    <input type="number" step="0.01" name="height2" placeholder="ส่วนสูง (ซม.)">
    <input type="number" step="0.01" name="weight2" placeholder="น้ำหนัก (กก.)">
    <input type="text" name="chronic_disease2" placeholder="โรคประจำตัว">
    <input type="text" name="drug_allergy2" placeholder="ประวัติแพ้ยา / อาหาร / สารเคมี">

    <button type="submit">เพิ่มข้อมูล</button>
    <a href="admin.php">← กลับ</a>
  </form>
</div>

</body>
</html>
