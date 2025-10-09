<?php
declare(strict_types=1);

class MesureDAO {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function getAll(): array {
        $stmt = $this->pdo->query("SELECT * FROM mesures");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByCapteur(int $capteurId): array {
        $stmt = $this->pdo->prepare("SELECT * FROM mesures WHERE id_capteur = ?");
        $stmt->execute([$capteurId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function insert(int $idCapteur, string $horodatage, ?float $valeur): bool {
        $stmt = $this->pdo->prepare("INSERT INTO mesures (id_capteur, horodatage, valeur) VALUES (?, ?, ?)");
        return $stmt->execute([$idCapteur, $horodatage, $valeur]);
    }

    public function update(int $id, int $idCapteur, string $horodatage, float $valeur): bool {
        $stmt = $this->pdo->prepare("UPDATE mesures SET id_capteur = ?, horodatage = ?, valeur = ? WHERE id_mesure = ?");
        return $stmt->execute([$idCapteur, $horodatage, $valeur, $id]);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM mesures WHERE id_mesure = ?");
        return $stmt->execute([$id]);
    }
}
