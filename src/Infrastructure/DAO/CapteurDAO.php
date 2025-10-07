<?php
declare(strict_types=1);

class CapteurDAO {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function getAll(): array {
        $stmt = $this->pdo->query("SELECT * FROM capteurs");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM capteurs WHERE id_capteur = ?");
        $stmt->execute([$id]);
        $capteur = $stmt->fetch(PDO::FETCH_ASSOC);
        return $capteur ?: null;
    }

    public function getByType(string $type): array {
        $stmt = $this->pdo->prepare("SELECT * FROM capteurs WHERE type = ?");
        $stmt->execute([$type]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function insert(string $nom, string $type, ?string $emplacement = null): bool {
        $stmt = $this->pdo->prepare("INSERT INTO capteurs (nom, type, emplacement) VALUES (?, ?, ?)");
        return $stmt->execute([$nom, $type, $emplacement]);
    }

    public function update(int $id, string $nom, string $type, ?string $emplacement = null): bool {
        $stmt = $this->pdo->prepare("UPDATE capteurs SET nom = ?, type = ?, emplacement = ? WHERE id_capteur = ?");
        return $stmt->execute([$nom, $type, $emplacement, $id]);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM capteurs WHERE id_capteur = ?");
        return $stmt->execute([$id]);
    }
}
