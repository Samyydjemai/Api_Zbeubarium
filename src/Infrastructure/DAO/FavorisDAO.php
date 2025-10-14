<?php
declare(strict_types=1);

class FavorisDAO {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function getAll(): array {
        $stmt = $this->pdo->query("SELECT * FROM favori");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByUserId(int $userId): array {
        $stmt = $this->pdo->prepare("SELECT * FROM favori WHERE id_user = ?");
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM favori WHERE id_favori = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function insert(int $idUser, string $nomPlante, ?string $description, ?string $imageUrl): bool {
        $stmt = $this->pdo->prepare("INSERT INTO favori (id_user, nom_plante, description, image_url) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$idUser, $nomPlante, $description, $imageUrl]);
    }

    public function update(int $id, int $idUser, string $nomPlante, ?string $description, ?string $imageUrl): bool {
        $stmt = $this->pdo->prepare("UPDATE favori SET id_user = ?, nom_plante = ?, description = ?, image_url = ? WHERE id_favori = ?");
        return $stmt->execute([$idUser, $nomPlante, $description, $imageUrl, $id]);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare("DELETE FROM favori WHERE id_favori = ?");
        return $stmt->execute([$id]);
    }
}
