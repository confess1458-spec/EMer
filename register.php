<?php
require_once 'config/db.php';
session_start();

// ตรวจสอบและลงทะเบียน
if (isset($_POST['submit'])) {
    $userid   = trim($_POST['userid']);     // ID ที่ใช้ล็อกอิน
    $username = trim($_POST['username']);   // ชื่อผู้ใช้
    $lastname = trim($_POST['lastname']);
    $password = trim($_POST['password']);
    $confirm  = trim($_POST['confirm']);

    if (empty($userid) || empty($username) || empty($lastname) || empty($password) || empty($confirm)) {
        $error = "กรุณากรอกข้อมูลให้ครบถ้วน";
    } elseif ($password !== $confirm) {
        $error = "รหัสผ่านไม่ตรงกัน";
    } else {
        // ตรวจสอบว่า userid ซ้ำหรือไม่
        $stmt = $conn->prepare("SELECT id FROM users WHERE userid = ?");
        $stmt->execute([$userid]);

        if ($stmt->fetch()) {
            $error = "ID นี้ถูกใช้ไปแล้ว";
        } else {
            // สมัครสมาชิกใหม่
            $stmt = $conn->prepare("INSERT INTO users (userid, username, lastname, password, u_role) VALUES (?, ?, ?, ?, 'user')");
            $stmt->execute([$userid, $username, $lastname, $password]);

            $_SESSION['user_login'] = $conn->lastInsertId();
            $_SESSION['role'] = 'user';
            header("Location: user.php");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <title>สมัครสมาชิก</title>
  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      background: linear-gradient(to right, #16a085, #2980b9);
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      margin: 0;
    }

    .register-box {
      background: white;
      padding: 40px;
      border-radius: 10px;
      box-shadow: 0 10px 20px rgba(0,0,0,0.2);
      width: 350px;
    }

    .register-box h2 {
      margin-bottom: 20px;
      text-align: center;
      color: #333;
    }

    .register-box input {
      width: 100%;
      padding: 10px;
      margin-top: 8px;
      margin-bottom: 15px;
      border: 1px solid #ccc;
      border-radius: 5px;
      font-size: 15px;
    }

    .register-box button {
      width: 100%;
      padding: 10px;
      background-color: #3498db;
      border: none;
      color: white;
      font-size: 16px;
      border-radius: 5px;
      cursor: pointer;
      transition: background 0.3s;
    }

    .register-box button:hover {
      background-color: #2980b9;
    }

    .register-box p {
      text-align: center;
      font-size: 14px;
      margin-top: 10px;
    }

    .register-box a {
      color: #3498db;
      text-decoration: none;
    }

    .error {
      color: red;
      text-align: center;
      margin-bottom: 15px;
      font-size: 14px;
    }
  </style>
</head>
<body>

<div class="register-box">
  <h2>สมัครสมาชิก</h2>

  <?php if (isset($error)) echo "<div class='error'>$error</div>"; ?>

  <form method="POST">
    <input type="text" name="userid" placeholder="ID (ใช้สำหรับล็อกอิน)" required>
    <input type="password" name="password" placeholder="รหัสผ่าน" required>
    <input type="password" name="confirm" placeholder="ยืนยันรหัสผ่าน" required>
    <input type="text" name="username" placeholder="ชื่อจริง" required>
    <input type="text" name="lastname" placeholder="นามสกุล" required>
    <button type="submit" name="submit">สมัครสมาชิก</button>
  </form>

  <p><a href="admin.php">กลับหน้าแอดมิน</a></p>
</div>

</body>
</html>
