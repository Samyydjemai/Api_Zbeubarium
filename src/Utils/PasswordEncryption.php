<?php
declare(strict_types=1);

namespace App\Utils;

/**
 * Classe pour le chiffrement/déchiffrement des mots de passe
 * Utilise AES-256-CBC pour un chiffrement symétrique
 */
class PasswordEncryption
{
    private string $encryptionKey;
    private string $cipherMethod = 'AES-256-CBC';

    public function __construct(string $encryptionKey)
    {
        // S'assurer que la clé fait 32 caractères pour AES-256
        $this->encryptionKey = hash('sha256', $encryptionKey, true);
    }

    /**
     * Chiffre un mot de passe
     * 
     * @param string $password Le mot de passe en clair
     * @return string Le mot de passe chiffré (base64)
     */
    public function encrypt(string $password): string
    {
        // Générer un vecteur d'initialisation aléatoire
        $ivLength = openssl_cipher_iv_length($this->cipherMethod);
        $iv = openssl_random_pseudo_bytes($ivLength);

        // Chiffrer le mot de passe
        $encrypted = openssl_encrypt(
            $password,
            $this->cipherMethod,
            $this->encryptionKey,
            OPENSSL_RAW_DATA,
            $iv
        );

        // Combiner IV + données chiffrées et encoder en base64
        return base64_encode($iv . $encrypted);
    }

    /**
     * Déchiffre un mot de passe
     * 
     * @param string $encryptedPassword Le mot de passe chiffré (base64)
     * @return string|null Le mot de passe en clair, ou null si échec
     */
    public function decrypt(string $encryptedPassword): ?string
    {
        try {
            // Décoder depuis base64
            $data = base64_decode($encryptedPassword, true);
            
            if ($data === false) {
                // Si ce n'est pas du base64 valide, retourner la valeur telle quelle
                // (peut-être un ancien mot de passe non chiffré)
                return $encryptedPassword;
            }

            // Extraire l'IV
            $ivLength = openssl_cipher_iv_length($this->cipherMethod);
            
            // Vérifier que les données sont assez longues
            if (strlen($data) < $ivLength) {
                // Données trop courtes, probablement pas chiffré avec notre système
                return $encryptedPassword;
            }
            
            $iv = substr($data, 0, $ivLength);
            $encrypted = substr($data, $ivLength);

            // Déchiffrer
            $decrypted = openssl_decrypt(
                $encrypted,
                $this->cipherMethod,
                $this->encryptionKey,
                OPENSSL_RAW_DATA,
                $iv
            );

            // Si le déchiffrement échoue, retourner la valeur originale
            return $decrypted !== false ? $decrypted : $encryptedPassword;
        } catch (\Exception $e) {
            // En cas d'erreur, retourner la valeur originale
            return $encryptedPassword;
        }
    }

    /**
     * Vérifie si un mot de passe en clair correspond à un mot de passe chiffré
     * 
     * @param string $plainPassword Le mot de passe en clair
     * @param string $encryptedPassword Le mot de passe chiffré
     * @return bool True si les mots de passe correspondent
     */
    public function verify(string $plainPassword, string $encryptedPassword): bool
    {
        $decrypted = $this->decrypt($encryptedPassword);
        return $decrypted !== null && $decrypted === $plainPassword;
    }
}
