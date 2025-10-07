<?php

// Charger les variables d'environnement
require_once __DIR__ . '/env.php';

// Récupérer les variables d'environnement avec fallback sur les anciennes valeurs
$host = getenv('DB_HOST') ?: $_ENV['DB_HOST'] ?? "mysql-cielprojet.alwaysdata.net";
$db = getenv('DB_NAME') ?: $_ENV['DB_NAME'] ?? "cielprojet_zbeubariumbdd";
$user = getenv('DB_USER') ?: $_ENV['DB_USER'] ?? "409211_samy";
$pass = getenv('DB_PASS') ?: $_ENV['DB_PASS'] ?? "Genjiow74";
$charset = getenv('DB_CHARSET') ?: $_ENV['DB_CHARSET'] ?? 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}
