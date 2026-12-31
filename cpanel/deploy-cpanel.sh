#!/usr/bin/env bash
set -euo pipefail

# Deploy helper untuk cPanel (/home/<user>/ggstore_app + /home/<user>/public_html)
# Jalankan dari Terminal cPanel:
#   cd ~/ggstore_app && bash deploy-cpanel.sh
# Untuk database kosong pertama kali (seeding role, permission, setting, user awal):
#   cd ~/ggstore_app && bash deploy-cpanel.sh --seed

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PUBLIC_DIR="$(cd "$APP_DIR/../public_html" && pwd)"
PHP_BIN="${PHP_BIN:-$(command -v php)}"
COMPOSER_BIN="${COMPOSER_BIN:-$(command -v composer || true)}"
RUN_SEED=false

if [[ "${1:-}" == "--seed" ]]; then
    RUN_SEED=true
fi

echo "==> APP_DIR    : $APP_DIR"
echo "==> PUBLIC_DIR : $PUBLIC_DIR"
echo "==> PHP        : $($PHP_BIN -v | head -n 1)"

cd "$APP_DIR"

# 1. Pastikan .env sudah dibuat
if [[ ! -f ".env" ]]; then
    cp .env.cpanel.example .env
    echo ""
    echo "[!] File .env baru saja dibuat dari .env.cpanel.example."
    echo "[!] Isi dulu DB_DATABASE, DB_USERNAME, DB_PASSWORD, MIDTRANS_*, DIGIFLAZZ_*, MAIL_* di $APP_DIR/.env"
    echo "[!] Setelah selesai edit .env, jalankan ulang: bash deploy-cpanel.sh${RUN_SEED:+ --seed}"
    exit 1
fi

# 2. Pastikan direktori writable tersedia
mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache
chmod 600 .env
chmod -R 755 storage bootstrap/cache

# 3. Install dependency PHP (production)
if [[ -n "$COMPOSER_BIN" ]]; then
    echo "==> Menjalankan composer install --no-dev..."
    "$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction
elif [[ -f "composer.phar" ]]; then
    "$PHP_BIN" composer.phar install --no-dev --optimize-autoloader --no-interaction
else
    echo "[!] Composer tidak ditemukan di PATH. Pastikan vendor/ sudah terinstall."
fi

# 4. Generate APP_KEY jika masih kosong
if ! grep -q "^APP_KEY=base64:" .env; then
    echo "==> Generating APP_KEY..."
    "$PHP_BIN" artisan key:generate --force
fi

# 5. Build frontend Vite + Wayfinder hanya jika public/build/manifest.json belum tersedia
if [[ -f "$APP_DIR/public/build/manifest.json" ]]; then
    echo "==> Aset Vite (public/build) sudah pre-built, menyalin ke $PUBLIC_DIR/build ..."
    rm -rf "$PUBLIC_DIR/build"
    cp -r "$APP_DIR/public/build" "$PUBLIC_DIR/build"
elif command -v npm >/dev/null 2>&1; then
    echo "==> Generating Wayfinder routes & building frontend assets..."
    "$PHP_BIN" artisan wayfinder:generate --with-form || true
    NODE_OPTIONS="--max-old-space-size=1024" npm ci --no-audit --no-fund
    NODE_OPTIONS="--max-old-space-size=1024" npm run build
    echo "==> Menyalin hasil build ke $PUBLIC_DIR/build ..."
    rm -rf "$PUBLIC_DIR/build"
    cp -r "$APP_DIR/public/build" "$PUBLIC_DIR/build"
else
    echo "[!] public/build tidak ditemukan dan npm tidak tersedia di Terminal cPanel."
    echo "    Upload folder public/build/ hasil npm run build lokal ke $PUBLIC_DIR/build."
fi

# 6. Symlink storage ke public_html/storage
echo "==> Membuat symlink storage..."
rm -rf "$PUBLIC_DIR/storage"
ln -s "$APP_DIR/storage/app/public" "$PUBLIC_DIR/storage"

# 7. Migrasi database (+ optional seed)
echo "==> Menjalankan migrasi database..."
"$PHP_BIN" artisan migrate --force --no-interaction

if [[ "$RUN_SEED" == "true" ]]; then
    echo "==> Menjalankan database seeder..."
    "$PHP_BIN" artisan db:seed --force --no-interaction
    echo "[!] PENTING: Segera login ke /cms dan GANTI password default akun superadmin@superadmin.com & admin@admin.com!"
fi

# 8. Optimize caches
echo "==> Membangun cache Laravel..."
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan optimize

echo ""
echo "✓ Deploy cPanel selesai!"
echo "  - Cek situs: https://ggstore.biz.id"
echo "  - Pastikan Cron Job cPanel aktif untuk scheduler & queue:"
echo "    * * * * * $PHP_BIN $APP_DIR/artisan schedule:run >> /dev/null 2>&1"
echo "    * * * * * $PHP_BIN $APP_DIR/artisan queue:work --stop-when-empty --tries=3 --timeout=60 >> /dev/null 2>&1"
