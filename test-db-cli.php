<?php
require 'includes/db.php';
header('Content-Type: application/json');
$result = isset($conn) ? $conn->query("SELECT 1 AS ok") : false;
if (!$result) {
    echo json_encode(['error' => isset($conn) ? $conn->error : 'No $conn']);
    exit(1);
}
$row = $result->fetch_assoc();
echo json_encode(['connected' => true, 'result' => $row]);
?>