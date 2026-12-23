#!/bin/sh
# Génère le fichier .env avec des mots de passe aléatoires :  ./docker/init-env.sh [email-admin]
set -e
cd "$(dirname "$0")/.."
[ -f .env ] && { echo ".env existe déjà : aucune modification."; exit 0; }
rnd() { head -c 24 /dev/urandom | base64 | tr -d '/+=' | head -c "${1:-20}"; }
EMAIL="${1:-admin@example.org}"
cat > .env <<EOT
# Généré par docker/init-env.sh
DB_NAME=casp
DB_USER=casp
DB_PASS=$(rnd 24)
DB_ROOT_PASS=$(rnd 24)
ADMIN_EMAIL=$EMAIL
ADMIN_NAME=Administrateur
ADMIN_PASSWORD=$(rnd 18)
HTTP_PORT=8080
# Production avec HTTPS automatique (docker compose --profile prod up -d)
DOMAIN=localhost
EOT
chmod 600 .env
echo ".env créé. Identifiants administrateur : $EMAIL / (voir ADMIN_PASSWORD dans .env)"
