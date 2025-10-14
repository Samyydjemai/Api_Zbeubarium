#!/bin/bash

# Script de test complet pour l'API Zbeubarium
BASE_URL="${1:-http://20.199.83.120}"
TOKEN_FILE="/tmp/jwt_token.txt"

# Couleurs
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

# Charger le token s'il existe
if [ -f "$TOKEN_FILE" ]; then
    TOKEN=$(cat "$TOKEN_FILE")
else
    TOKEN=""
fi

# Fonctions utilitaires
print_section() {
    echo -e "\n${BLUE}=== $1 ===${NC}\n"
}

print_success() {
    echo -e "${GREEN}✓ $1${NC}"
}

print_error() {
    echo -e "${RED}✗ $1${NC}"
}

print_info() {
    echo -e "${YELLOW}ℹ $1${NC}"
}

# Test et affichage détaillé
test_api() {
    local method=$1
    local endpoint=$2
    local data="$3"
    local description="$4"
    local auth_required=${5:-true}
    
    local headers=("-H \"Content-Type: application/json\"")
    
    if [ "$auth_required" = true ] && [ -n "$TOKEN" ]; then
        headers+=("-H \"Authorization: Bearer $TOKEN\"")
    fi
    
    echo -e "${YELLOW}Test: $description${NC}"
    echo -e "${BLUE}Endpoint: $method $endpoint${NC}"
    
    if [ -n "$data" ]; then
        echo -e "Data: $data"
        local cmd="curl -s -X $method \"$BASE_URL$endpoint\" ${headers[*]} -d '$data'"
    else
        local cmd="curl -s -X $method \"$BASE_URL$endpoint\" ${headers[*]}"
    fi
    
    echo -e "${YELLOW}Commande: $cmd${NC}"
    
    local response
    if [ -n "$data" ]; then
        response=$(eval "curl -s -X $method \"$BASE_URL$endpoint\" ${headers[*]} -d '$data'")
    else
        response=$(eval "curl -s -X $method \"$BASE_URL$endpoint\" ${headers[*]}")
    fi
    
    local status=$?
    
    if [ $status -ne 0 ]; then
        print_error "Erreur lors de l'appel à l'API (status: $status)"
        return 1
    fi
    
    echo -e "${GREEN}Réponse:${NC}"
    echo "$response" | jq . 2>/dev/null || echo "$response"
    echo ""
    
    # Si c'est une requête de login réussie, on sauvegarde le token
    if [ "$endpoint" = "/login" ] && [ "$method" = "POST" ]; then
        local token=$(echo "$response" | jq -r '.token // empty' 2>/dev/null)
        if [ -n "$token" ]; then
            echo "$token" > "$TOKEN_FILE"
            TOKEN="$token"
            print_success "Token JWT sauvegardé"
        fi
    fi
    
    return 0
}

# Nettoyage au démarrage
rm -f "$TOKEN_FILE"

echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}  Tests Complets - API Zbeubarium${NC}"
echo -e "${BLUE}  Base URL: $BASE_URL${NC}"
echo -e "${BLUE}  Date: $(date)${NC}"
echo -e "${BLUE}========================================${NC}\n"
    local endpoint=$2
    local data=$3
    local description=$4
    local need_auth=$5
    
    echo -e "${YELLOW}${description}${NC}"
    echo -e "  ${method} ${endpoint}"
    
    if [ "$need_auth" = "true" ] && [ -z "$TOKEN" ]; then
        echo -e "  ${RED}✗ SKIP - Pas de token${NC}\n"
        return
    fi
    
    # Construction de la commande curl
    local cmd="curl -s -X $method \"$BASE_URL$endpoint\""
    
    # Ajout du header Content-Type
    cmd+=" -H \"Content-Type: application/json\""
    
    # Ajout du token JWT si nécessaire
    if [ "$need_auth" = "true" ] && [ -n "$TOKEN" ]; then
        cmd+=" -H \"Authorization: Bearer $TOKEN\""
    fi
    
    # Ajout des données pour les requêtes POST/PUT
    if [ -n "$data" ] && { [ "$method" = "POST" ] || [ "$method" = "PUT" ]; }; then
        cmd+=" -d '$data'"
    fi
    
    # Exécution de la commande
    echo -e "  ${BLUE}Commande: $cmd${NC}"
    response=$(eval "$cmd")
    status_code=$(echo "$response" | jq -r '.status // .code // 200' 2>/dev/null || echo "200")
    
    # Affichage de la réponse
    echo -e "  ${GREEN}Réponse (${status_code}):${NC}"
    echo "$response" | jq . 2>/dev/null || echo "$response"
    echo ""
    
    # Sauvegarde du token JWT pour les requêtes de login
    if [ "$endpoint" = "/login" ] && [ "$method" = "POST" ] && [ "$status_code" = "200" ]; then
        token=$(echo "$response" | jq -r '.token // empty' 2>/dev/null)
        if [ -n "$token" ]; then
            TOKEN="$token"
            echo "$token" > "$TOKEN_FILE"
            echo -e "  ${GREEN}✓ Token JWT sauvegardé${NC}\n"
        fi
    fi
}

# ========================================
# 1. Tests d'authentification
# ========================================
print_section "1. TESTS D'AUTHENTIFICATION"

# 1.1 Test de connexion avec des identifiants valides
test_api "POST" "/login" '{"username":"admin","password":"admin"}' "Connexion avec admin/admin" "false"

# 1.2 Test de connexion avec des identifiants invalides
test_api "POST" "/login" '{"username":"fake","password":"fake"}' "Tentative de connexion avec des identifiants invalides" "false"

# Vérification que nous avons un token
if [ -z "$TOKEN" ]; then
    echo -e "${RED}✗ Échec de l'authentification, les tests suivants seront ignorés${NC}\n"
    exit 1
fi

# ========================================
# 2. Tests des capteurs
# ========================================
print_section "2. TESTS DES CAPTEURS"

# 2.1 Récupération de tous les capteurs
test_api "GET" "/allcapteurs" "" "Récupération de tous les capteurs" "true"

# 2.2 Ajout d'un nouveau capteur
TEST_CAPTEUR_ID=$RANDOM
test_api "POST" "/addcapteur" "{\"id\":$TEST_CAPTEUR_ID,\"nom\":\"Capteur Test $TEST_CAPTEUR_ID\",\"type\":\"test\",\"emplacement\":\"Salle de test\"}" "Ajout d'un nouveau capteur" "true"

# 2.3 Récupération du capteur ajouté
test_api "GET" "/getcapteur/$TEST_CAPTEUR_ID" "" "Récupération du capteur $TEST_CAPTEUR_ID" "true"

# ========================================
# 3. Tests des mesures
# ========================================
print_section "3. TESTS DES MESURES"

# 3.1 Ajout d'une mesure de test
test_api "POST" "/addmesure" "{\"id_capteur\":$TEST_CAPTEUR_ID,\"valeur\":25.5,\"type_mesure\":\"temperature\",\"unite\":\"°C\"}" "Ajout d'une mesure de température" "true"

# 3.2 Récupération des mesures du capteur
test_api "GET" "/getmesures/$TEST_CAPTEUR_ID" "" "Récupération des mesures du capteur $TEST_CAPTEUR_ID" "true"

# ========================================
# 4. Tests des états des pompes
# ========================================
print_section "4. TESTS DES ÉTATS DES POMPES"

# 4.1 Récupération de l'état actuel des pompes
test_api "GET" "/allpompes" "" "Récupération de l'état des pompes" "true"

# 4.2 Mise à jour de l'état d'une pompe
test_api "POST" "/updatepompe" "{\"id_pompe\":1,\"etat\":1}" "Activation de la pompe 1" "true"

# ========================================
# 5. Tests des états des lumières
# ========================================
print_section "5. TESTS DES ÉTATS DES LUMIÈRES"

# 5.1 Récupération de l'état actuel des lumières
test_api "GET" "/alllumieres" "" "Récupération de l'état des lumières" "true"

# 5.2 Mise à jour de l'état d'une lumière
test_api "POST" "/updatelumiere" "{\"id_lumiere\":1,\"etat\":1}" "Activation de la lumière 1" "true"

# ========================================
# 6. Nettoyage
# ========================================
print_section "6. NETTOYAGE"

# 6.1 Suppression du capteur de test
if [ -n "$TEST_CAPTEUR_ID" ]; then
    test_api "DELETE" "/deletecapteur" "{\"id\":$TEST_CAPTEUR_ID}" "Suppression du capteur de test $TEST_CAPTEUR_ID" "true"
fi

echo -e "${GREEN}✓ Tous les tests sont terminés${NC}\n"

# Login valide
login_response=$(test_api "POST" "/login" '{"username":"admin","password":"admin"}' "Login VALIDE (admin/admin)" "false")
TOKEN=$(echo "$login_response" | jq -r '.token' 2>/dev/null)

if [ -n "$TOKEN" ] && [ "$TOKEN" != "null" ]; then
    echo -e "${GREEN}✓ Token récupéré: ${TOKEN:0:50}...${NC}\n"
else
    echo -e "${RED}✗ Échec récupération token${NC}\n"
    exit 1
fi

# 3. Protection JWT
echo -e "${BLUE}=== 3. PROTECTION JWT ===${NC}\n"
test_api "GET" "/protected" "" "Endpoint protégé avec token" "true" > /dev/null

# Test sans token
echo -e "${YELLOW}Test sans token${NC}"
no_auth=$(curl -s -w '\n%{http_code}' -X GET "${BASE_URL}/protected")
code=$(echo "$no_auth" | tail -n1)
if [ "$code" = "401" ]; then
    echo -e "  ${GREEN}✓ Refuse correctement (401)${NC}\n"
else
    echo -e "  ${RED}✗ Devrait retourner 401 (reçu: ${code})${NC}\n"
fi

# 4. CAPTEURS
echo -e "${BLUE}=== 4. CAPTEURS (CRUD) ===${NC}\n"
test_api "GET" "/getallcapteurs" "" "GET tous les capteurs" "true" > /dev/null
test_api "GET" "/getallcapteurs?type=Humidité" "" "GET capteurs par type" "true" > /dev/null
test_api "GET" "/getallcapteurs?id=1" "" "GET capteur par ID" "true" > /dev/null
test_api "POST" "/addcapteur" '{"nom":"Test Script","type":"Test","emplacement":"Lab"}' "POST ajouter capteur" "true" > /dev/null
test_api "PUT" "/modifiercapteur" '{"id":1,"nom":"Capteur Modifié","type":"Humidité","emplacement":"Serre"}' "PUT modifier capteur" "true" > /dev/null

# 5. MESURES
echo -e "${BLUE}=== 5. MESURES (CRUD) ===${NC}\n"
test_api "GET" "/getallmesures" "" "GET toutes les mesures" "true" > /dev/null
test_api "GET" "/getallmesures?capteur=1" "" "GET mesures par capteur" "true" > /dev/null
test_api "POST" "/addmesure" '{"id_capteur":1,"date_heure":"2025-10-07 11:30:00","valeur":25.5}' "POST ajouter mesure" "true" > /dev/null
test_api "PUT" "/modifiermesure" '{"id":1,"id_capteur":1,"date_heure":"2025-10-07 12:00:00","valeur":26.0}' "PUT modifier mesure" "true" > /dev/null

# 6. ÉTATS
echo -e "${BLUE}=== 6. ÉTATS (Pompe & Lumière) ===${NC}\n"
test_api "GET" "/etatpompe" "" "GET état pompe" "true" > /dev/null
test_api "GET" "/etatlumiere" "" "GET état lumière" "true" > /dev/null

# 7. LOGIN (Gestion utilisateurs)
echo -e "${BLUE}=== 7. GESTION UTILISATEURS ===${NC}\n"
test_api "GET" "/getalllogin" "" "GET tous les utilisateurs" "true" > /dev/null
test_api "GET" "/getalllogin?id_user=1" "" "GET utilisateur par ID" "true" > /dev/null
test_api "POST" "/addlogin" '{"username":"testuser","password":"testpass","email":"test@example.com"}' "POST ajouter utilisateur" "true" > /dev/null

# 8. USERS (Slim Actions)
echo -e "${BLUE}=== 8. USERS (Slim Framework Actions) ===${NC}\n"
test_api "GET" "/users" "" "GET liste users (InMemory)" "false" > /dev/null
test_api "GET" "/users/1" "" "GET user par ID (InMemory)" "false" > /dev/null

echo -e "${BLUE}========================================${NC}"
echo -e "${GREEN}  Tests terminés avec succès !${NC}"
echo -e "${BLUE}========================================${NC}\n"
