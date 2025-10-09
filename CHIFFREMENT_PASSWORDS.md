# Système de Chiffrement des Mots de Passe

## 📋 Vue d'ensemble

Ce projet implémente un **système de chiffrement de bout en bout** pour les mots de passe stockés dans la table `login` de la base de données.

### ⚠️ Important : Deux systèmes distincts

1. **Endpoint `/login`** : Authentification API avec credentials en dur (admin/admin, samy/785)
   - **NE TOUCHE PAS** à la table `login`
   - Utilisé pour obtenir un token JWT

2. **Endpoints CRUD `/getalllogin`, `/addlogin`, etc.** : Gestion de la table `login`
   - **CHIFFRE** les mots de passe lors de l'insertion/modification
   - **DÉCHIFFRE** les mots de passe lors de la récupération

---

## 🔐 Technologie Utilisée

**Algorithme** : AES-256-CBC (Advanced Encryption Standard)
- Chiffrement symétrique
- Clé de 256 bits
- Vecteur d'initialisation (IV) aléatoire pour chaque mot de passe

**Classe** : `App\Utils\PasswordEncryption`

---

## 🔑 Configuration

### Clé de chiffrement

La clé de chiffrement est stockée dans le fichier `.env` :

```env
ENCRYPTION_KEY=VotreCleDeChiffrementSecurisee2025!ChangeMe
```

⚠️ **IMPORTANT** : 
- Cette clé doit rester **secrète**
- Ne JAMAIS la commiter dans Git
- Changer cette clé rendra impossible le déchiffrement des anciens mots de passe

---

## 🛠️ Fonctionnement

### 1. Insertion d'un utilisateur (`POST /addlogin`)

```json
{
  "username": "alice",
  "password": "MonMotDePasseSecret123",
  "email": "alice@example.com"
}
```

**Ce qui se passe** :
1. Le mot de passe `MonMotDePasseSecret123` est reçu en clair
2. `PasswordEncryption::encrypt()` le chiffre avec AES-256
3. Le mot de passe chiffré (base64) est stocké en base de données

**En base de données** :
```
password: "dGVzdGl2MTIzNDU2Nzg5MGFiY2RlZmdoaWprbG1ub3BxcnN0dXZ3eHl6..."
```

### 2. Récupération des utilisateurs (`GET /getalllogin`)

**Ce qui se passe** :
1. Les données sont récupérées de la base de données
2. Pour chaque utilisateur, `PasswordEncryption::decrypt()` déchiffre le mot de passe
3. Le mot de passe en clair est retourné dans la réponse JSON

**Réponse API** :
```json
{
  "id_user": 17,
  "username": "alice",
  "password": "MonMotDePasseSecret123",
  "email": "alice@example.com",
  "date_creation": "2025-10-07 15:43:07"
}
```

### 3. Modification d'un utilisateur (`PUT /modifierlogin`)

Le nouveau mot de passe est automatiquement chiffré avant d'être stocké.

---

## 📊 Schéma du Flux

```
┌─────────────────────────────────────────────────────────────┐
│                    POST /addlogin                            │
│  {"username":"alice","password":"Secret123"}                │
└────────────────────────┬────────────────────────────────────┘
                         │
                         ▼
              ┌──────────────────────┐
              │  PasswordEncryption  │
              │    ::encrypt()       │
              └──────────┬───────────┘
                         │
                         ▼
              ┌──────────────────────┐
              │   Base de données    │
              │  password: "dGVz..." │ (chiffré)
              └──────────┬───────────┘
                         │
                         ▼
              ┌──────────────────────┐
              │  GET /getalllogin    │
              └──────────┬───────────┘
                         │
                         ▼
              ┌──────────────────────┐
              │  PasswordEncryption  │
              │    ::decrypt()       │
              └──────────┬───────────┘
                         │
                         ▼
┌────────────────────────────────────────────────────────────┐
│  Réponse JSON                                               │
│  {"username":"alice","password":"Secret123"}               │
└────────────────────────────────────────────────────────────┘
```

---

## 🧪 Tests

### Test complet du système

```bash
# 1. Obtenir un token JWT
TOKEN=$(curl -s -X POST -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin"}' \
  http://localhost:8080/login | jq -r '.token')

# 2. Créer un utilisateur (mot de passe sera chiffré)
curl -s -X POST \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"username":"test","password":"MonSecret123","email":"test@example.com"}' \
  http://localhost:8080/addlogin | jq '.'

# 3. Récupérer les utilisateurs (mot de passe sera déchiffré)
curl -s -H "Authorization: Bearer $TOKEN" \
  http://localhost:8080/getalllogin | jq '.'
```

---

## 🔒 Sécurité

### Points forts

✅ **Chiffrement AES-256** : Standard militaire  
✅ **IV aléatoire** : Chaque mot de passe a un IV unique  
✅ **Clé dans .env** : Non versionnée dans Git  
✅ **Chiffrement transparent** : Automatique dans le DAO  

### Points d'attention

⚠️ **Clé de chiffrement** : Si perdue, impossible de déchiffrer  
⚠️ **Transmission** : Les mots de passe transitent en clair dans l'API (utiliser HTTPS en production)  
⚠️ **Stockage réversible** : Les mots de passe peuvent être déchiffrés (contrairement à un hash)  

---

## 📁 Fichiers Modifiés

- **`src/Utils/PasswordEncryption.php`** : Classe de chiffrement/déchiffrement
- **`src/Infrastructure/DAO/loginDAO.php`** : Intégration du chiffrement dans les opérations CRUD
- **`.env`** : Ajout de `ENCRYPTION_KEY`

---

## 🚀 Utilisation en Production

### Recommandations

1. **Utiliser HTTPS** : Pour protéger les mots de passe en transit
2. **Générer une clé forte** :
   ```bash
   openssl rand -base64 32
   ```
3. **Sauvegarder la clé** : Dans un gestionnaire de secrets (AWS Secrets Manager, Azure Key Vault, etc.)
4. **Rotation de clé** : Prévoir un mécanisme de re-chiffrement si la clé doit être changée

---

## 📝 Notes Techniques

### Pourquoi AES-256 et pas bcrypt ?

- **bcrypt/password_hash** : Hash unidirectionnel (impossible de récupérer le mot de passe)
- **AES-256** : Chiffrement réversible (permet de déchiffrer le mot de passe)

Le choix dépend du cas d'usage :
- **Authentification** : bcrypt (hash)
- **Stockage avec récupération** : AES (chiffrement)

Dans ce projet, le besoin est de **pouvoir récupérer les mots de passe** via l'API, d'où l'utilisation d'AES-256.

---

## 🔄 Compatibilité avec les anciens mots de passe

La classe `PasswordEncryption` gère automatiquement les anciens mots de passe non chiffrés :
- Si le déchiffrement échoue, la valeur originale est retournée
- Permet une migration progressive

---

**Date de mise en place** : 07/10/2025  
**Version** : 1.0
