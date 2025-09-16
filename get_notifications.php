<?php
session_start();
require_once 'config/db.php';

$user_id = $_SESSION['user_login'];

$stmt = $conn->prepare("
  SELECT a.id, a.status, u.firstname, u.lastname
  FROM alerts a
  JOIN users u ON a.user_id = u.id
  WHERE a.to_user_id = ?
  ORDER BY a.created_at DESC
  LIMIT 20
");
$stmt->execute([$user_id]);
$alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($alerts);
