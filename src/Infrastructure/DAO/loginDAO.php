<?php
declare(strict_types=1);

class LoginDAO {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    // Récupérer tous les utilisateurs
    public function getAll(): array {
        $stmt = $this->pdo->query("SELECT * FROM login");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Récupérer un utilisateur par son ID
    public function getById(int $id_user): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM login WHERE id_user = ?");
        $stmt->execute([$id_user]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    // Insérer un nouvel utilisateur
    public function insert(string $username, string $password, string $email): bool {
        $stmt = $this->pdo->prepare(
            "INSERT INTO login (username, password, email, date_creation) VALUES (?, ?, ?, NOW())"
        );
        return $stmt->execute([$username, $password, $email]);
    }

    // Mettre à jour un utilisateur existant
    public function update(int $id_user, string $username, string $password, string $email): bool {
        $stmt = $this->pdo->prepare(
            "UPDATE login SET username = ?, password = ?, email = ? WHERE id_user = ?"
        );
        return $stmt->execute([$username, $password, $email, $id_user]);
    }

    // Supprimer un utilisateur
    public function delete(int $id_user): bool {
        $stmt = $this->pdo->prepare("DELETE FROM login WHERE id_user = ?");
        return $stmt->execute([$id_user]);
    }

    // Vérifier identifiants pour login
    public function checkCredentials(string $username, string $password): bool {
        $stmt = $this->pdo->prepare("SELECT * FROM login WHERE username = ? AND password = ?");
        $stmt->execute([$username, $password]);
        return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
    }
}
