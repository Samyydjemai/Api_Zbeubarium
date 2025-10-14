#!/bin/bash

# Script de test complet pour l'API Zbeubarium
BASE_URL="${1:-http://20.199.83.120}"
TOKEN=""

# Couleurs
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m'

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

# Fonction de test API
test_api() {
    local method=$1
    local endpoint=$2
    local data="$3"
    local description="$4"
    local auth_required=${5:-true}
    
    echo -e "${YELLOW}Test: $description${NC}"
    echo -e "${BLUE}Endpoint: $method $endpoint${NC}"
    
    # Construction de la commande curl
    local curl_cmd="curl -s -X $method \"$BASE_URL$endpoint\" -H 'Content-Type: application/json'"
    
    # Ajout du token si nécessaire
    if [ "$auth_required" = "true" ] && [ -n "$TOKEN" ]; then
        curl_cmd="curl -s -X $method \"$BASE_URL$endpoint\" -H 'Content-Type: application/json' -H 'Authorization: Bearer $TOKEN'"
    fi
    
    # Ajout des données
    if [ -n "$data" ]; then
        curl_cmd="$curl_cmd -d '$data'"
    fi
    
    # Exécution
    local response=$(eval "$curl_cmd")
    
    # Affichage de la réponse
    echo -e "${GREEN}Réponse:${NC}"
    echo "$response" | jq . 2>/dev/null || echo "$response"
    echo ""
    
    # Sauvegarde du token pour les requêtes de login
    if [ "$endpoint" = "/login" ] && [ "$method" = "POST" ]; then
        local token=$(echo "$response" | jq -r '.token // empty' 2>/dev/null)
        if [ -n "$token" ] && [ "$token" != "null" ]; then
            TOKEN="$token"
            print_success "Token JWT récupéré et sauvegardé"
            echo ""
        fi
    fi
}

# Début des tests
echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}  Tests API Zbeubarium${NC}"
echo -e "${BLUE}  Base URL: $BASE_URL${NC}"
echo -e "${BLUE}  Date: $(date)${NC}"
echo -e "${BLUE}========================================${NC}"

# 1. Tests d'authentification
print_section "1. AUTHENTIFICATION"

test_api "POST" "/login" '{"username":"admin","password":"admin"}' "Connexion avec admin/admin" "false"

if [ -z "$TOKEN" ]; then
    print_error "Échec de l'authentification, arrêt des tests"
    exit 1
fi

test_api "POST" "/login" '{"username":"fake","password":"fake"}' "Tentative de connexion invalide" "false"

# 2. Tests des capteurs
print_section "2. CAPTEURS"

test_api "GET" "/getallcapteurs" "" "Récupération de tous les capteurs" "true"

# Génération d'un ID unique pour le test
TEST_CAPTEUR_ID=$RANDOM
test_api "POST" "/addcapteur" "{\"nom\":\"Capteur Test $TEST_CAPTEUR_ID\",\"type\":\"test\",\"emplacement\":\"Salle de test\"}" "Ajout d'un nouveau capteur" "true"

test_api "GET" "/getallcapteurs?type=test" "" "Récupération des capteurs de type test" "true"

# 3. Tests des mesures
print_section "3. MESURES"

# Récupération de la date actuelle au format ISO
CURRENT_DATE=$(date -u +"%Y-%m-%d %H:%M:%S")
test_api "POST" "/addmesure" "{\"id_capteur\":1,\"date_heure\":\"$CURRENT_DATE\",\"valeur\":25.5}" "Ajout d'une mesure de température" "true"

test_api "GET" "/getallmesures?capteur=1" "" "Récupération des mesures du capteur 1" "true"

test_api "GET" "/getallmesures" "" "Récupération de toutes les mesures" "true"

# 4. Tests des états des pompes
print_section "4. POMPES"

test_api "GET" "/etatpompe" "" "Récupération de l'état de la pompe" "true"

# 5. Tests des états des lumières
print_section "5. LUMIÈRES"

test_api "GET" "/etatlumiere" "" "Récupération de l'état de la lumière" "true"

# 6. Nettoyage
print_section "6. NETTOYAGE"

if [ -n "$TEST_CAPTEUR_ID" ]; then
    test_api "DELETE" "/deletecapteur" "{\"id\":$TEST_CAPTEUR_ID}" "Suppression du capteur de test $TEST_CAPTEUR_ID" "true"
fi

# Résumé final
echo -e "${GREEN}========================================${NC}"
echo -e "${GREEN}  Tous les tests sont terminés${NC}"
echo -e "${GREEN}========================================${NC}\n"
