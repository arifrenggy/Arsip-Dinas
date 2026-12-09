#!/bin/bash
set -euo pipefail

DB_HOST="${MYSQLHOST:-localhost}"
DB_PORT="${MYSQLPORT:-3306}"
DB_USER="${MYSQLUSER:-root}"
DB_PASS="${MYSQLPASSWORD:-}"
DB_NAME="${ARSIP_DB:-arsip_dinas}"

args=(--skip-ssl -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USER")
if [ -n "$DB_PASS" ]; then args+=("-p$DB_PASS"); fi

echo "[entrypoint] menunggu database $DB_HOST:$DB_PORT (user $DB_USER, db $DB_NAME)"
for i in $(seq 1 60); do
  if mysqladmin "${args[@]}" ping --silent >/dev/null 2>&1; then
    echo "[entrypoint] database siap"
    break
  fi
  if [ "$i" = "1" ] || [ $((i % 15)) -eq 0 ]; then
    echo "[entrypoint] percobaan $i: $(mysqladmin "${args[@]}" ping 2>&1 | tail -1)"
    echo "[entrypoint] host $(getent hosts "$DB_HOST" 2>/dev/null | head -1 || echo 'tidak dapat diresolusi')"
  fi
  sleep 2
done

mysql "${args[@]}" -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

ADA=$(mysql "${args[@]}" -N -B -e "SHOW TABLES LIKE 'berkas';" "$DB_NAME" 2>/dev/null || true)
if [ -z "$ADA" ]; then
  echo "[entrypoint] mengimpor arsip_dinas.sql"
  mysql "${args[@]}" "$DB_NAME" < /var/www/html/arsip_dinas.sql
  echo "[entrypoint] impor selesai"
fi

php /var/www/html/docker/seed_files.php || echo "[entrypoint] penyiapan berkas contoh dilewati"

exec apache2-foreground
