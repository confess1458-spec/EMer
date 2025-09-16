<?php
// config/db.php

$host = 'localhost';
$dbname = 'registration_system';  // เปลี่ยนเป็นชื่อฐานข้อมูลจริงของคุณ
$user = 'root';                   // เปลี่ยนเป็น user จริงของคุณ
$pass = '';                       // เปลี่ยนเป็น password ของฐานข้อมูล (ถ้ามี)
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $conn = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $e->getMessage());
}
