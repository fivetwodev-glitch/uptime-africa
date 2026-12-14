#!/usr/bin/env bash
# Mise à jour d'Uptime Africa sur Hostinger (Business Web Hosting).
# À lancer en SSH depuis le dossier du projet : bash deploy/hostinger/deploy.sh
# Le dossier suit la branche « production » (code + assets compilés par GitHub Actions).
# Prérequis : .env de production rempli à partir de .env.production.example.
set -euo pipefail
cd "$(dirname "$0")/../.."

PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"

[ -f .env ] || { echo "ERREUR : .env de production absent"; exit 1; }
grep -q '^APP_ENV=production' .env || { echo "ERREUR : APP_ENV doit valoir production"; exit 1; }
grep -q '^APP_DEBUG=false' .env || { echo "ERREUR : APP_DEBUG doit valoir false"; exit 1; }
grep -q '^APP_KEY=base64:' .env || { echo "ERREUR : APP_KEY vide, lancez : $PHP_BIN artisan key:generate"; exit 1; }

"$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' \
  || { echo "ERREUR : PHP 8.3 requis (hPanel > Avancé > Configuration PHP)"; exit 1; }

[ "$(git rev-parse --abbrev-ref HEAD)" = "production" ] \
  || { echo "ERREUR : le dossier doit suivre la branche production (git checkout production)"; exit 1; }

FIRST_RUN=0
[ -d vendor ] || FIRST_RUN=1

[ "$FIRST_RUN" = 1 ] || "$PHP_BIN" artisan down --retry=60 || true
trap '"$PHP_BIN" artisan up >/dev/null 2>&1 || true' EXIT

git fetch origin production
git reset --hard origin/production

[ -f public/build/manifest.json ] || { echo "ERREUR : public/build absent, vérifiez l'action GitHub « Branche production »"; exit 1; }

"$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction
"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache
"$PHP_BIN" artisan event:cache

echo "Déploiement terminé."
