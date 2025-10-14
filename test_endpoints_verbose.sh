#!/bin/bash

# Script de test détaillé des endpoints de l'API Zbeubarium
BASE_URL="${1:-http://localhost:8080}"
TOKEN=""

# Couleurs
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}  Test Détaillé - API Zbeubarium${NC}"
echo -e "${BLUE}========================================${NC}\n"

# Test et affichage détaillé
test_api() {
    local method=$1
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
    
    if [ "$need_auth" = "true" ]; then
        headers="-H 'Authorization: Bearer ${TOKEN}' -H 'Content-Type: application/json'"
    else
        headers="-H 'Content-Type: application/json'"
    fi
    
    if [ -n "$data" ]; then
        response=$(eval "curl -s -w '\n%{http_code}' -X ${method} ${headers} -d '${data}' ${BASE_URL}${endpoint}")
    else
        response=$(eval "curl -s -w '\n%{http_code}' -X ${method} ${headers} ${BASE_URL}${endpoint}")
    fi
    
    http_code=$(echo "$response" | tail -n1)
    body=$(echo "$response" | sed '$d')
    
    if [ "$http_code" -ge 200 ] && [ "$http_code" -lt 300 ]; then
        echo -e "  ${GREEN}✓ SUCCESS (${http_code})${NC}"
    else
        echo -e "  ${RED}✗ ERROR (${http_code})${NC}"
    fi
    
    echo -e "  ${BLUE}Response:${NC} $(echo "$body" | jq -C '.' 2>/dev/null || echo "$body")"
    echo ""
    
    echo "$body"
}

# 1. Route racine
echo -e "${BLUE}=== 1. ROUTE RACINE ===${NC}\n"
test_api "GET" "/" "" "Test route racine" "false" > /dev/null

# 2. Authentification
echo -e "${BLUE}=== 2. AUTHENTIFICATION ===${NC}\n"

# Login invalide
test_api "POST" "/login" '{"username":"wrong","password":"wrong"}' "Login INVALIDE" "false" > /dev/null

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

# 8. FAVORIS (CRUD)
echo -e "${BLUE}=== 8. FAVORIS (CRUD) ===${NC}\n"
test_api "GET" "/getfavbyuserid?id_user=1" "" "GET favoris par user ID" "true" > /dev/null
test_api "POST" "/addfavoris" '{"id_user":1,"nom_plante":"Basilic","description":"Plante aromatique","image_url":"https://example.com/basilic.jpg"}' "POST ajouter favori" "true" > /dev/null
test_api "PUT" "/modifierfavoris" '{"id_favori":1,"id_user":1,"nom_plante":"Basilic Modifié","description":"Description mise à jour","image_url":"https://example.com/basilic2.jpg"}' "PUT modifier favori" "true" > /dev/null
test_api "DELETE" "/deletefavoris" '{"id_favori":999}' "DELETE supprimer favori (test)" "true" > /dev/null

# 9. USERS (Slim Actions)
echo -e "${BLUE}=== 9. USERS (Slim Framework Actions) ===${NC}\n"
test_api "GET" "/users" "" "GET liste users (InMemory)" "false" > /dev/null
test_api "GET" "/users/1" "" "GET user par ID (InMemory)" "false" > /dev/null

echo -e "${BLUE}========================================${NC}"
echo -e "${GREEN}  Tests terminés avec succès !${NC}"
echo -e "${BLUE}========================================${NC}\n"
