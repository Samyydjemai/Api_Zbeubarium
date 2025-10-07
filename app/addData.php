<?php

use DAO\CapteurDAO;

header('Content-Type: application/json');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../src/Infrastructure/CapteurDAO.php';
require_once 'auth.php';

$data = json_decode(file_get_contents('php://input'), true);

if(isset($data['temperature']) && isset($data['humidity'])) {
    $dao = new CapteurDAO($pdo);
    $success = $dao->addMesure($data['temperature'], $data['humidity']);
    echo json_encode([
        "success" => $success,
        "message" => $success ? "Données ajoutées" : "Erreur lors de l'ajout"
    ]);
} else {
    echo json_encode(["success" => false, "message" => "Données manquantes"]);
}
