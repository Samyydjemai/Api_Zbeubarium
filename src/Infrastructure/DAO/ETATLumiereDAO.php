<?php
class ETATLumiereDAO {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Récupère le dernier état de la lumière
    public function getEtatLumiere() {
        $sql = "SELECT a.action, a.date_heure
                FROM actions a
                JOIN capteurs c ON a.id_capteur = c.id_capteur
                WHERE c.type = 'lumiere'
                ORDER BY a.date_heure DESC
                LIMIT 1";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
