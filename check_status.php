<?php
require_once 'config/db.php';
header("Content-Type: text/plain");

try {
    $sql = "SELECT button_number, status FROM status_user ORDER BY button_number ASC";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // default 4 ปุ่ม
    $status = [1=>0,2=>0,3=>0,4=>0];

    foreach ($rows as $row) {
        $bn = (int)$row['button_number'];
        $status[$bn] = (int)$row['status'];
    }

    // ส่งเป็น 1=0,2=1,...
    $output = [];
    foreach ($status as $bn => $st) {
        $output[] = "$bn=$st";
    }
    echo implode(",", $output);

} catch (PDOException $e) {
    echo "Error: ".$e->getMessage();
}

$conn = null;
?>
