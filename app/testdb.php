<?php
include 'db.php';

$stmt = $pdo->query("SHOW TABLES");
$tables = $stmt->fetchAll(PDO::FETCH_COLUMN);

echo "Tables présentes dans la base :<br>";
foreach($tables as $table) {
    echo $table . "<br>";
}
?>