#!/bin/bash
# =================================================================
# Instalasi IT Asset Management System di AlmaLinux 10.2+ (tanpa Docker)
# PHP 8.5 (Remi) + Apache + PostgreSQL 16. Aman dijalankan ulang.
#
#   sudo ./setup.sh              database baru dari init_db.sql
#   sudo ./setup.sh dump.sql     database dari hasil pg_dump server lama
# =================================================================

set -euo pipefail

die() {
    echo "❌ $*" >&2
    exit 1
}

APP_DIR="$(cd "$(dirname "$0")" && pwd)"
SQL_FILE="$(realpath "${1:-$APP_DIR/init_db.sql}")"

# shellcheck disable=SC1091
. /etc/os-release
[ "$(id -u)" -eq 0 ] || die "Jalankan sebagai root: sudo ./setup.sh"
[ "${PLATFORM_ID:-}" = "platform:el10" ] || die "Skrip ini khusus AlmaLinux 10 (terdeteksi: ${PRETTY_NAME:-?})."
[[ "$APP_DIR" == /var/www/* ]] || die "Taruh project di bawah /var/www, SELinux memblokir Apache membaca folder lain."
[ -r "$SQL_FILE" ] || die "File SQL tidak bisa dibaca: $SQL_FILE"
cd "$APP_DIR"

echo "📦 Memasang paket..."
dnf -y install epel-release
dnf -y install https://rpms.remirepo.net/enterprise/remi-release-10.rpm
dnf -y module reset php
dnf -y module enable php:remi-8.5
dnf -y install httpd php-fpm php-cli php-pgsql php-intl php-mbstring php-xml php-gd php-pecl-zip composer \
    postgresql-server policycoreutils-python-utils openssl
php -r 'exit(PHP_VERSION_ID >= 80500 ? 0 : 1);' || die "PHP aktif masih $(php -r 'echo PHP_VERSION;'). Jalankan: dnf distro-sync 'php*'"

echo "📚 Memasang dependency PHP..."
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction

echo "⚙️  Menyiapkan .env..."
if [ ! -f .env ]; then
    cat > .env <<EOF
CI_ENVIRONMENT=production

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=asset_db
DB_USERNAME=asset_app
DB_PASSWORD=$(openssl rand -hex 24)
EOF
fi
chown root:apache .env
chmod 640 .env

env_get() { sed -n "s/^$1=//p" .env | tail -n 1 | tr -d "\r\"'"; }
DB_HOST="$(env_get DB_HOST)"
DB_PORT="$(env_get DB_PORT)"
DB_NAME="$(env_get DB_DATABASE)"
DB_USER="$(env_get DB_USERNAME)"
DB_PASS="$(env_get DB_PASSWORD)"
[ "$(env_get CI_ENVIRONMENT)" = production ] || die ".env yang ada belum CI_ENVIRONMENT=production. Betulkan atau hapus, lalu ulangi."
[ "$(env_get DB_CONNECTION)" = pgsql ] || die ".env yang ada belum DB_CONNECTION=pgsql. Betulkan atau hapus, lalu ulangi."
[ "$DB_HOST" = 127.0.0.1 ] || die "Skrip ini hanya menyiapkan PostgreSQL lokal, DB_HOST harus 127.0.0.1."
[ -n "$DB_PASS" ] || die "DB_PASSWORD di .env masih kosong."

echo "🗄️  Menyiapkan PostgreSQL..."
[ -f /var/lib/pgsql/data/PG_VERSION ] || postgresql-setup --initdb
systemctl enable --now postgresql

# Bawaan EL memakai ident untuk 127.0.0.1, sedangkan aplikasi login dengan password.
HBA=/var/lib/pgsql/data/pg_hba.conf
RULE="host $DB_NAME $DB_USER 127.0.0.1/32 scram-sha-256"
if ! grep -qxF "$RULE" "$HBA"; then
    HBA_LAMA="$(cat "$HBA")"
    printf '%s\n%s\n' "$RULE" "$HBA_LAMA" > "$HBA"
    systemctl reload postgresql
fi

DB_PASS="$DB_PASS" runuser -u postgres -- psql -q -p "$DB_PORT" -v ON_ERROR_STOP=1 -v db="$DB_NAME" -v usr="$DB_USER" <<'SQL'
\getenv pw DB_PASS
SELECT format('CREATE ROLE %I LOGIN', :'usr') WHERE NOT EXISTS (SELECT FROM pg_roles WHERE rolname = :'usr') \gexec
ALTER ROLE :"usr" PASSWORD :'pw';
SELECT format('CREATE DATABASE %I OWNER %I ENCODING ''UTF8'' TEMPLATE template0', :'db', :'usr')
 WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = :'db') \gexec
SQL

db() { PGPASSWORD="$DB_PASS" psql -h "$DB_HOST" -p "$DB_PORT" -U "$DB_USER" -d "$DB_NAME" -v ON_ERROR_STOP=1 "$@"; }
if [ -z "$(db -tAc "SELECT to_regclass('public.users')")" ]; then
    echo "   Mengisi database dari $SQL_FILE"
    db -q --single-transaction -f "$SQL_FILE" > /dev/null
else
    echo "   Database sudah berisi, tidak diubah."
fi

echo "🔐 Hak akses dan SELinux..."
chown -R apache:apache writable
runuser -u apache -- test -r public/index.php || die "User apache tidak bisa membaca $APP_DIR, periksa permission folder."
if selinuxenabled; then
    semanage fcontext -a -t httpd_sys_rw_content_t "$APP_DIR/writable(/.*)?" 2> /dev/null \
        || semanage fcontext -m -t httpd_sys_rw_content_t "$APP_DIR/writable(/.*)?"
    restorecon -RF "$APP_DIR"
    setsebool -P httpd_can_network_connect_db on
fi

echo "🌐 Apache..."
cat > /etc/httpd/conf.d/asset-manajemen.conf <<EOF
<VirtualHost *:80>
    DocumentRoot "$APP_DIR/public"
    <Directory "$APP_DIR/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
EOF
httpd -t
systemctl enable php-fpm httpd
systemctl restart php-fpm httpd
if systemctl is-active --quiet firewalld; then
    firewall-cmd --quiet --permanent --add-service=http
    firewall-cmd --quiet --reload
fi

curl -fsS -o /dev/null http://127.0.0.1/login || die "Aplikasi belum merespons. Cek $APP_DIR/writable/logs dan /var/log/httpd/error_log"

echo ""
echo "🎉 Instalasi selesai: http://$(hostname -I | awk '{print $1}')"
if [ "$SQL_FILE" = "$APP_DIR/init_db.sql" ]; then
    echo "🔑 Database baru: login admin / admin123, LANGSUNG ganti lewat menu Settings."
fi
