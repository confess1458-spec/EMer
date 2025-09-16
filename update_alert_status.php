<?php
require_once 'config/db.php';

if (isset($_GET['id'])) {
    $stmt = $conn->prepare("UPDATE alert SET status = 1 WHERE id = ?");
    $stmt->execute([$_GET['id']]);
}
