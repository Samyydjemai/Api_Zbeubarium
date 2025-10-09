<?php
declare(strict_types=1);

use App\Utils\PasswordEncryption;

class LoginDAO {
    private PDO $pdo;
    private PasswordEncryption $encryption;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
        
        // Récupérer la clé de chiffrement depuis l'environnement
        $encryptionKey = getenv('ENCRYPTION_KEY') ?: $_ENV['ENCRYPTION_KEY'] ?? 'default_key_change_me';
        $this->encryption = new PasswordEncryption($encryptionKey);
    }

    // Récupérer tous les utilisateurs avec déchiffrement des mots de passe
    public function getAll(): array {
        $stmt = $this->pdo->query("SELECT * FROM login");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Déchiffrer les mots de passe pour chaque utilisateur
        foreach ($users as &$user) {
            if (isset($user['password'])) {
                $decrypted = $this->encryption->decrypt($user['password']);
                $user['password'] = $decrypted ?? $user['password'];
            }
        }
        
        return $users;
    }

    // Récupérer un utilisateur par son ID avec déchiffrement du mot de passe
    public function getById(int $id_user): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM login WHERE id_user = ?");
        $stmt->execute([$id_user]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result && isset($result['password'])) {
            $decrypted = $this->encryption->decrypt($result['password']);
            $result['password'] = $decrypted ?? $result['password'];
        }
        
        return $result ?: null;
    }

    // Insérer un nouvel utilisateur avec chiffrement du mot de passe
    public function insert(string $username, string $password, string $email): bool {
        // Chiffrer le mot de passe avec AES-256
        $encryptedPassword = $this->encryption->encrypt($password);
        
        $stmt = $this->pdo->prepare(
            "INSERT INTO login (username, password, email, date_creation) VALUES (?, ?, ?, NOW())"
        );
        return $stmt->execute([$username, $encryptedPassword, $email]);
    }

    // Mettre à jour un utilisateur existant avec chiffrement du mot de passe
    public function update(int $id_user, string $username, string $password, string $email): bool {
        // Chiffrer le mot de passe avec AES-256
        $encryptedPassword = $this->encryption->encrypt($password);
        
        $stmt = $this->pdo->prepare(
            "UPDATE login SET username = ?, password = ?, email = ? WHERE id_user = ?"
        );
        return $stmt->execute([$username, $encryptedPassword, $email, $id_user]);
    }

    // Supprimer un utilisateur
    public function delete(int $id_user): bool {
        $stmt = $this->pdo->prepare("DELETE FROM login WHERE id_user = ?");
        return $stmt->execute([$id_user]);
    }

    // Récupérer un utilisateur par son username avec déchiffrement du mot de passe
    public function getByUsername(string $username): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM login WHERE username = ?");
        $stmt->execute([$username]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result && isset($result['password'])) {
            $decrypted = $this->encryption->decrypt($result['password']);
            $result['password'] = $decrypted ?? $result['password'];
        }
        
        return $result ?: null;
    }
}
