# API Zbeubarium

API REST pour la gestion d'un terrarium connecté avec authentification JWT.

## URL de base
```
http://20.199.83.120
```

## Authentification

### POST /login
Authentification et récupération du token JWT.

**Requête :**
```bash
curl -X POST -H "Content-Type: application/json" \
  -d '{"username":"admin","password":"admin"}' \
  http://20.199.83.120/login
```

**Réponse :**
```json
{
  "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
}
```

---

## Endpoints protégés (nécessitent un token JWT)

Tous les endpoints suivants nécessitent un header `Authorization: Bearer <token>`.

---

## CAPTEURS

### GET /getallcapteurs
Récupère tous les capteurs, ou filtre par ID ou type.

**Requête (tous) :**
```bash
curl -X GET -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  http://20.199.83.120/getallcapteurs
```

**Requête (par ID) :**
```bash
curl -X GET -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  http://20.199.83.120/getallcapteurs?id=1
```

**Requête (par type) :**
```bash
curl -X GET -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  http://20.199.83.120/getallcapteurs?type=Humidité
```

**Réponse :**
```json
[
  {
    "id_capteur": 1,
    "nom": "Humidité Sol",
    "type": "Humidité",
    "emplacement": "Sol"
  }
]
```

### POST /addcapteur
Ajoute un nouveau capteur.

**Requête :**
```bash
curl -X POST -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"nom":"Capteur Test","type":"Température","emplacement":"Serre"}' \
  http://20.199.83.120/addcapteur
```

**Réponse :**
```json
{
  "success": true
}
```

### PUT /modifiercapteur
Modifie un capteur existant.

**Requête :**
```bash
curl -X PUT -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"id":1,"nom":"Capteur Modifié","type":"Humidité","emplacement":"Terrarium"}' \
  http://20.199.83.120/modifiercapteur
```

**Réponse :**
```json
{
  "success": true
}
```

### DELETE /deletecapteur
Supprime un capteur.

**Requête :**
```bash
curl -X DELETE -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"id":1}' \
  http://20.199.83.120/deletecapteur
```

**Réponse :**
```json
{
  "success": true
}
```

---

## MESURES

### GET /getallmesures
Récupère toutes les mesures, ou filtre par capteur.

**Requête (toutes) :**
```bash
curl -X GET -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  http://20.199.83.120/getallmesures
```

**Requête (par capteur) :**
```bash
curl -X GET -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  http://20.199.83.120/getallmesures?capteur=1
```

**Réponse :**
```json
[
  {
    "id_mesure": 1,
    "id_capteur": 1,
    "horodatage": "2025-10-15 12:00:00",
    "valeur": 25.5
  }
]
```

### POST /addmesure
Ajoute une nouvelle mesure.

**Requête :**
```bash
curl -X POST -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"id_capteur":1,"date_heure":"2025-10-15 12:00:00","valeur":25.5}' \
  http://20.199.83.120/addmesure
```

**Réponse :**
```json
{
  "success": true
}
```

### PUT /modifiermesure
Modifie une mesure existante.

**Requête :**
```bash
curl -X PUT -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"id":1,"id_capteur":1,"date_heure":"2025-10-15 13:00:00","valeur":26.0}' \
  http://20.199.83.120/modifiermesure
```

**Réponse :**
```json
{
  "success": true
}
```

### DELETE /deletemesure
Supprime une mesure.

**Requête :**
```bash
curl -X DELETE -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"id":1}' \
  http://20.199.83.120/deletemesure
```

**Réponse :**
```json
{
  "success": true
}
```

---

## ÉTATS (Pompe & Lumière)

### GET /etatpompe
Récupère l'état de la pompe.

**Requête :**
```bash
curl -X GET -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  http://20.199.83.120/etatpompe
```

**Réponse :**
```json
{
  "etat": "ON"
}
```

### GET /etatlumiere
Récupère l'état de la lumière.

**Requête :**
```bash
curl -X GET -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  http://20.199.83.120/etatlumiere
```

**Réponse :**
```json
{
  "etat": "OFF"
}
```

---

## UTILISATEURS (LOGIN)

### GET /getalllogin
Récupère tous les utilisateurs, ou filtre par ID.

**Requête (tous) :**
```bash
curl -X GET -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  http://20.199.83.120/getalllogin
```

**Requête (par ID) :**
```bash
curl -X GET -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  http://20.199.83.120/getalllogin?id_user=1
```

**Réponse :**
```json
[
  {
    "id_user": 1,
    "username": "admin",
    "email": "admin@example.com"
  }
]
```

### POST /addlogin
Ajoute un nouvel utilisateur.

**Requête :**
```bash
curl -X POST -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"username":"testuser","password":"testpass","email":"test@example.com"}' \
  http://20.199.83.120/addlogin
```

**Réponse :**
```json
{
  "success": true
}
```

### PUT /modifierlogin
Modifie un utilisateur existant.

**Requête :**
```bash
curl -X PUT -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"id_user":1,"username":"admin","password":"newpass","email":"admin@example.com"}' \
  http://20.199.83.120/modifierlogin
```

**Réponse :**
```json
{
  "success": true
}
```

### DELETE /deletelogin
Supprime un utilisateur.

**Requête :**
```bash
curl -X DELETE -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"id_user":1}' \
  http://20.199.83.120/deletelogin
```

**Réponse :**
```json
{
  "success": true
}
```

---

## FAVORIS

### GET /getfavbyuserid
Récupère les favoris d'un utilisateur.

**Requête :**
```bash
curl -X GET -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  "http://20.199.83.120/getfavbyuserid?id_user=1"
```

**Réponse :**
```json
[
  {
    "id_favori": 1,
    "id_user": 1,
    "nom_plante": "Basilic",
    "description": "Plante aromatique",
    "image_url": "https://example.com/basilic.jpg",
    "date_ajout": "2025-10-15 12:59:12"
  }
]
```

### POST /addfavoris
Ajoute un nouveau favori.

**Requête :**
```bash
curl -X POST -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"id_user":1,"nom_plante":"Basilic","description":"Plante aromatique","image_url":"https://example.com/basilic.jpg"}' \
  http://20.199.83.120/addfavoris
```

**Réponse :**
```json
{
  "success": true
}
```

### PUT /modifierfavoris
Modifie un favori existant.

**Requête :**
```bash
curl -X PUT -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"id_favori":1,"id_user":1,"nom_plante":"Basilic Modifié","description":"Description mise à jour","image_url":"https://example.com/basilic2.jpg"}' \
  http://20.199.83.120/modifierfavoris
```

**Réponse :**
```json
{
  "success": true
}
```

### DELETE /deletefavoris
Supprime un favori.

**Requête :**
```bash
curl -X DELETE -H "Content-Type: application/json" \
  -H "Authorization: Bearer <token>" \
  -d '{"id_favori":1}' \
  http://20.199.83.120/deletefavoris
```

**Réponse :**
```json
{
  "success": true
}
```

---

## Codes d'erreur

- **200** : Succès
- **400** : Requête invalide (paramètres manquants)
- **401** : Non autorisé (token manquant ou invalide)
- **405** : Méthode non autorisée

**Exemple d'erreur :**
```json
{
  "error": "Token invalide"
}
```

---

## Installation

### Prérequis
- PHP 7.4 ou supérieur
- Composer
- MySQL/MariaDB
- Apache avec mod_rewrite

### Installation
```bash
composer install
```

### Configuration
Créer un fichier `.env` avec :
```
JWT_SECRET=votre_secret_jwt
DB_HOST=localhost
DB_NAME=zbeubarium
DB_USER=votre_user
DB_PASS=votre_password
```

### Lancer l'application
```bash
composer start
```
