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

    // Insérer un nouvel utilisateur avec hashage du mot de passe
    public function insert(string $username, string $password, string $email): bool {
        // Hasher le mot de passe avec bcrypt (PASSWORD_DEFAULT utilise bcrypt)
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $this->pdo->prepare(
            "INSERT INTO login (username, password, email, date_creation) VALUES (?, ?, ?, NOW())"
        );
        return $stmt->execute([$username, $hashedPassword, $email]);
    }

    // Mettre à jour un utilisateur existant avec hashage du mot de passe
    public function update(int $id_user, string $username, string $password, string $email): bool {
        // Hasher le mot de passe avec bcrypt
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $this->pdo->prepare(
            "UPDATE login SET username = ?, password = ?, email = ? WHERE id_user = ?"
        );
        return $stmt->execute([$username, $hashedPassword, $email, $id_user]);
    }

    // Supprimer un utilisateur
    public function delete(int $id_user): bool {
        $stmt = $this->pdo->prepare("DELETE FROM login WHERE id_user = ?");
        return $stmt->execute([$id_user]);
    }

    // Vérifier identifiants pour login (méthode sécurisée avec password_verify)
    public function checkCredentials(string $username, string $password): bool {
        $stmt = $this->pdo->prepare("SELECT password FROM login WHERE username = ?");
        $stmt->execute([$username]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$result) {
            return false;
        }
        
        // Vérifier le mot de passe avec password_verify
        return password_verify($password, $result['password']);
    }
    
    // Récupérer un utilisateur par son username (utile pour l'authentification)
    public function getByUsername(string $username): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM login WHERE username = ?");
        $stmt->execute([$username]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }
}
