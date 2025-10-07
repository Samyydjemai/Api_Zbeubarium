<?php
header('Content-Type: application/json');
include 'db.php';
include 'auth.php';

$stmt = $pdo->query("SELECT * FROM capteurs ORDER BY id DESC LIMIT 50");
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($results);
?>