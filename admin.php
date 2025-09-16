<?php
session_start();
require_once 'config/db.php';

// ตรวจสอบสิทธิ์
if (!isset($_SESSION['user_login']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// ดึงข้อมูลผู้ใช้ที่ล็อกอิน
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_login']]);
$userData = $stmt->fetch();

// ดึงข้อมูลผู้ใช้ทั้งหมด
$stmt = $conn->prepare("SELECT id, firstname, lastname FROM users");
$stmt->execute();
$allUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8" />
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      background: #ecf0f1;
      margin: 0;
      padding: 0;
    }

    .navbar {
      background: #2c3e50;
      padding: 15px;
      color: white;
      text-align: center;
      font-size: 20px;
    }

    .container {
      max-width: 900px;
      margin: 50px auto;
      background: white;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }

    h2 {
      margin-bottom: 20px;
      text-align: center;
    }

    .top-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
    }

    a.button {
      display: inline-block;
      padding: 10px 20px;
      background: #3498db;
      color: white;
      border-radius: 5px;
      text-decoration: none;
      transition: background 0.3s;
      font-weight: 600;
      user-select: none;
      border: 1px solid #3498db;
    }

    a.button:hover {
      background: #2980b9;
      border-color: #2980b9;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 10px;
      table-layout: fixed; /* Fix width ตามที่กำหนดใน th */
    }

    table th, table td {
      padding: 10px;
      border: 1px solid #ccc;
      text-align: center;
      vertical-align: middle;
    }

    /* ช่องคอลัมน์ 1-4 กว้างเท่ากัน */
    table th:nth-child(1),
    table td:nth-child(1),
    table th:nth-child(2),
    table td:nth-child(2),
    table th:nth-child(3),
    table td:nth-child(3),
    table th:nth-child(4),
    table td:nth-child(4) {
      width: 22.5%; /* กว้างเท่ากันสี่ช่องรวม 90% */
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    /* ช่องแก้ไข กับ ลบ กำหนดกว้างเล็กพอดีไอคอน */
    table th:nth-child(5),
    table td:nth-child(5),
    table th:nth-child(6),
    table td:nth-child(6) {
      width: 50px;
      padding: 5px;
      white-space: nowrap;
    }

    /* ปุ่มดูข้อมูล ลด padding ให้เล็กลง ไม่กว้างเกิน */
    td:nth-child(4) a.button {
      padding: 6px 12px;
      font-size: 14px;
      display: inline-block;
      width: auto;
    }

    /* ปรับปุ่มแก้ไขและลบ ให้ขนาดพอดีและกึ่งกลาง */
    .actions a.edit,
    .actions a.delete {
      padding: 5px;
      width: 30px;
      height: 30px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 5px;
      margin: 0 auto;
    }

    /* ไอคอนไม่มี margin ข้างๆ ขนาดเหมาะสม */
    .actions i {
      margin: 0;
      font-size: 18px;
    }

    table thead tr {
      background-color: black;
      color: white;
    }

    .edit {
  background-color: #27ae60;
}

.delete {
  background-color: #e74c3c;
}

.actions a.edit,
.actions a.delete {
  padding: 5px;
  width: 30px;
  height: 30px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 5px;
  margin: 0 auto;
  color: white; /* ให้สีตัวอักษรไอคอนเป็นขาว */
  text-decoration: none;
}

  </style>
</head>
<body>

<div class="navbar">
  ระบบแอดมิน
</div>

<div class="container">
  <div class="top-bar">
    <div>
      <strong>ชื่อ - นามสกุล:</strong> <?= htmlspecialchars($userData['firstname'] . ' ' . $userData['lastname']) ?> |
      <strong>บทบาท:</strong> <?= htmlspecialchars($userData['u_role']) ?>
    </div>
    <div>
      <a class="button" href="register.php">สมัครสมาชิก</a>
      <a class="button" href="add.php">+ เพิ่มข้อมูล</a>
      <a class="button" href="logout.php">ออกจากระบบ</a>
    </div>
  </div>

  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>ชื่อ</th>
        <th>นามสกุล</th>
        <th>ดูข้อมูล</th>
        <th>แก้ไข</th>
        <th>ลบ</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($allUsers as $u): ?>
        <tr>
          <td><?= $u['id'] ?></td>
          <td><?= htmlspecialchars($u['firstname']) ?></td>
          <td><?= htmlspecialchars($u['lastname']) ?></td>
          <td>
            <a href="userdata.php?id=<?= $u['id'] ?>" class="button" title="ดูข้อมูล">ดูข้อมูล</a>
          </td>
          <td class="actions">
            <a href="edit.php?id=<?= $u['id'] ?>" class="edit"><i class="fas fa-pen-to-square"></i></a>
          </td>
          <td class="actions">
            <a href="delete.php?id=<?= $u['id'] ?>" class="delete" onclick="return confirm('คุณแน่ใจหรือไม่ว่าต้องการลบ?')"><i class="fas fa-trash"></i></a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

</body>
</html>
