#!/usr/bin/env bash
set -euo pipefail

APP_DIR="$(cd "$(dirname "$0")/../../../.." && pwd)"
SSH_KEY="${SSH_KEY:-$HOME/.ssh/id_ed25519}"
REMOTE="root@31.97.246.80"
DEST="/var/www/life-pong"
SSH=(ssh -o BatchMode=yes -o IdentitiesOnly=yes -i "$SSH_KEY")

cd "$APP_DIR"

if [[ ! -f artisan || ! -f package.json ]]; then
    echo "Não achei o Laravel em $APP_DIR" >&2
    exit 1
fi

echo "Compilando assets"
npm run build

echo "Enviando código para $REMOTE:$DEST"
rsync -az --delete \
    --exclude node_modules \
    --exclude vendor \
    --exclude .git \
    --exclude .env \
    --exclude .env.* \
    --exclude .phpunit.result.cache \
    --exclude .phpunit.cache \
    --exclude .cursor \
    --exclude database/database.sqlite \
    --exclude 'database/*.sqlite' \
    --exclude public/hot \
    --exclude public/fonts-manifest.dev.json \
    --exclude public/storage \
    --exclude storage/logs \
    --exclude storage/app \
    --exclude storage/framework/cache \
    --exclude storage/framework/sessions \
    --exclude storage/framework/views \
    --exclude storage/pail \
    --exclude 'bootstrap/cache/*.php' \
    --exclude bootstrap/cache/filament \
    -e "${SSH[*]}" \
    "$APP_DIR/" "$REMOTE:$DEST/"

echo "Instalando dependências e migrando"
"${SSH[@]}" "$REMOTE" "bash -s" << 'EOF'
set -euo pipefail
cd /var/www/life-pong
mkdir -p storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views storage/app/public bootstrap/cache
composer install --no-dev --optimize-autoloader --no-interaction
php artisan storage:link --no-interaction
php artisan filament:assets --no-interaction
php artisan migrate --force --no-interaction
php artisan optimize --no-interaction
chown -R www-data:www-data storage bootstrap/cache database
chmod -R ug+rwx storage bootstrap/cache database
systemctl reload php8.4-fpm
EOF

echo "Publicado em http://31.97.246.80"
