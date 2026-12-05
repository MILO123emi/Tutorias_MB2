#!/usr/bin/env bash
# Respaldo de la base MySQL, las fotos y el .env en ~/respaldos.
# Lo corre deploy.sh antes de migrar y el cron cada noche (como el usuario tutorias).
# Restaurar: docs/despliegue.md, paso 10.
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/tutorias}"
DEST="${BACKUP_DIR:-$HOME/respaldos}"
KEEP_DAYS="${KEEP_DAYS:-14}"
ENV_FILE="$APP_DIR/shared/.env"

leer() {
    grep -E "^$1=" "$ENV_FILE" | tail -1 | cut -d= -f2- | sed -E 's/^"(.*)"$/\1/'
}

umask 077
mkdir -p "$DEST"
WORK="$(mktemp -d)"
trap 'rm -rf "$WORK"' EXIT
STAMP="$(date +%Y%m%d-%H%M%S)"
ARCHIVO="$DEST/tutorias-${STAMP}.tar.gz"

# La clave va en un archivo temporal para que no aparezca en la lista de procesos.
cat > "$WORK/my.cnf" <<EOF
[client]
host=$(leer DB_HOST)
port=$(leer DB_PORT)
user=$(leer DB_USERNAME)
password="$(leer DB_PASSWORD)"
EOF

mysqldump --defaults-extra-file="$WORK/my.cnf" --single-transaction --routines --no-tablespaces \
    "$(leer DB_DATABASE)" > "$WORK/base.sql"
[[ -s "$WORK/base.sql" ]] || { echo "El volcado de la base salió vacío" >&2; exit 1; }

tar -czf "$ARCHIVO" -C "$WORK" base.sql -C "$APP_DIR/shared" .env storage/app/public
find "$DEST" -name 'tutorias-*.tar.gz' -mtime +"$KEEP_DAYS" -delete

echo "$(date '+%F %T') respaldo ok: $ARCHIVO ($(du -h "$ARCHIVO" | cut -f1))"
