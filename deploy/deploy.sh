#!/usr/bin/env bash
# Despliegue desde la laptop (Git Bash en Windows, macOS o Linux):
#   bash deploy/deploy.sh tutorias@IP-DEL-SERVIDOR             sube una versión nueva
#   bash deploy/deploy.sh tutorias@IP-DEL-SERVIDOR --rollback  vuelve a la versión anterior
#
# Compila los assets aquí, arma un paquete con lo que está en git (HEAD) y lo
# sube como carpeta nueva en releases/. El .env y storage/ viven en shared/ y
# no se tocan. El enlace "current" solo cambia si todo salió bien.
#
# Variables opcionales: APP_DIR, SSH_PORT, KEEP_RELEASES, PHP_FPM_SERVICE (vacío = vacía opcache por HTTP),
# HEALTH_URL (por defecto http://127.0.0.1/up),
# SKIP_TESTS=1, SKIP_BACKUP=1, ALLOW_DIRTY=1, LOCAL_VENDOR=1 (servidor sin internet).
set -euo pipefail

REMOTE="${1:?Uso: bash deploy/deploy.sh usuario@servidor [--rollback]}"
ACCION="${2:-}"
APP_DIR="${APP_DIR:-/var/www/tutorias}"
SSH_PORT="${SSH_PORT:-22}"
KEEP_RELEASES="${KEEP_RELEASES:-5}"
PHP_FPM_SERVICE="${PHP_FPM_SERVICE-php8.4-fpm}"
HEALTH_URL="${HEALTH_URL:-http://127.0.0.1/up}"
SSH=(ssh -p "$SSH_PORT" -o ServerAliveInterval=30)

cd "$(dirname "$0")/.."

if [[ "$ACCION" == "--rollback" ]]; then
    echo "==> Volviendo a la versión anterior en ${REMOTE}"
    "${SSH[@]}" "$REMOTE" "APP_DIR='${APP_DIR}' PHP_FPM_SERVICE='${PHP_FPM_SERVICE}' HEALTH_URL='${HEALTH_URL}' bash -s" <<'REMOTE_SCRIPT'
set -euo pipefail
# Sin sudo no se recarga PHP-FPM: se vacía su opcache con un script temporal servido por el
# propio sitio. Si no, FPM sigue ejecutando la versión anterior a través del enlace "current".
recargar_php() {
    if [[ -n "$PHP_FPM_SERVICE" ]]; then
        sudo /usr/bin/systemctl reload "$PHP_FPM_SERVICE"
        return
    fi
    # Nombre y clave aleatorios de un solo uso; el archivo vive solo durante esta llamada.
    local nombre clave archivo
    nombre="opcache-$(openssl rand -hex 16).php"
    clave="$(openssl rand -hex 16)"
    archivo="$1/public/$nombre"
    printf '<?php if (($_GET["k"] ?? "") !== "%s") { http_response_code(404); exit; } echo function_exists("opcache_reset") && opcache_reset() ? "ok" : "sin opcache";' "$clave" > "$archivo"
    echo "Opcache de PHP-FPM: $(curl -s --max-time 15 "${HEALTH_URL%/up}/$nombre?k=$clave" || echo 'sin respuesta')"
    rm -f "$archivo"
}
cd "$APP_DIR"
ACTUAL="$(readlink -f current)"
ANTERIOR="$(ls -1d releases/*/ | sed 's#/$##' | sort | while read -r r; do
    [[ "$(readlink -f "$r")" == "$ACTUAL" ]] && break
    echo "$r"
done | tail -1)"
if [[ -z "$ANTERIOR" ]]; then
    echo "No hay una versión anterior a $(basename "$ACTUAL")." >&2
    exit 1
fi
ln -sfn "$APP_DIR/$ANTERIOR" current.tmp && mv -Tf current.tmp current
recargar_php "$APP_DIR/current"
php current/artisan queue:restart
echo "Activa: $(basename "$ANTERIOR") ($(cat current/REVISION 2>/dev/null || echo 'sin revisión'))"
echo "Ojo: las migraciones no se revierten. Si la versión nueva cambió tablas, revisalo antes de seguir."
REMOTE_SCRIPT
    exit 0
fi

for cmd in git php node npm tar ssh; do
    command -v "$cmd" >/dev/null || { echo "Falta '$cmd' en esta computadora (ver docs/despliegue.md, paso 1)." >&2; exit 1; }
done
[[ -f vendor/autoload.php ]] || { echo "Falta vendor/. Corré 'composer install' primero: el build lo necesita para Wayfinder." >&2; exit 1; }

# El paquete sale de HEAD, pero el build sale de la carpeta de trabajo: tienen que coincidir.
if [[ "${ALLOW_DIRTY:-0}" != "1" && -n "$(git status --porcelain --untracked-files=no)" ]]; then
    echo "Hay cambios sin commit. Hacé commit o 'git stash' antes de desplegar (o ALLOW_DIRTY=1)." >&2
    git status --short --untracked-files=no >&2
    exit 1
fi

RAMA="$(git rev-parse --abbrev-ref HEAD)"
COMMIT="$(git rev-parse --short HEAD)"
echo "==> Desplegando ${RAMA} @ ${COMMIT} en ${REMOTE}:${APP_DIR}"
[[ "$RAMA" == "main" ]] || echo "    Aviso: no estás en main."

if [[ "${SKIP_TESTS:-0}" != "1" ]]; then
    echo "==> Tests"
    php artisan test --compact
fi

echo "==> Compilando assets"
[[ -d node_modules ]] || npm ci
# El título de las pestañas sale de VITE_APP_NAME al compilar; no debe depender del .env de la laptop.
VITE_APP_NAME="${VITE_APP_NAME:-Magnus Academy}" npm run build

echo "==> Armando el paquete"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
STAGE="$TMP/app"
mkdir -p "$STAGE"
git -c core.autocrlf=false archive --format=tar HEAD | tar -xf - -C "$STAGE"
cp -R public/build "$STAGE/public/build"
rm -rf "$STAGE/tests" "$STAGE/.github" "$STAGE/storage" "$STAGE/public/storage"
rm -f "$STAGE"/bootstrap/cache/*.php
echo "${RAMA}@${COMMIT} $(date '+%Y-%m-%d %H:%M')" > "$STAGE/REVISION"

if [[ "${LOCAL_VENDOR:-0}" == "1" ]]; then
    echo "==> Instalando dependencias de producción aquí (LOCAL_VENDOR=1)"
    composer install --working-dir="$STAGE" --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts
fi

tar -czf "$TMP/release.tgz" -C "$STAGE" .
RELEASE="$(date +%Y%m%d-%H%M%S)"

echo "==> Subiendo ($(du -h "$TMP/release.tgz" | cut -f1))"
"${SSH[@]}" "$REMOTE" "mkdir -p '${APP_DIR}/releases/${RELEASE}' && tar -xzf - -C '${APP_DIR}/releases/${RELEASE}'" < "$TMP/release.tgz"

echo "==> Activando la versión ${RELEASE} en el servidor"
"${SSH[@]}" "$REMOTE" "APP_DIR='${APP_DIR}' RELEASE='${RELEASE}' KEEP_RELEASES='${KEEP_RELEASES}' PHP_FPM_SERVICE='${PHP_FPM_SERVICE}' LOCAL_VENDOR='${LOCAL_VENDOR:-0}' HEALTH_URL='${HEALTH_URL}' SKIP_BACKUP='${SKIP_BACKUP:-0}' bash -s" <<'REMOTE_SCRIPT'
set -euo pipefail
# Sin sudo no se recarga PHP-FPM: se vacía su opcache con un script temporal servido por el
# propio sitio. Si no, FPM sigue ejecutando la versión anterior a través del enlace "current".
recargar_php() {
    if [[ -n "$PHP_FPM_SERVICE" ]]; then
        sudo /usr/bin/systemctl reload "$PHP_FPM_SERVICE"
        return
    fi
    # Nombre y clave aleatorios de un solo uso; el archivo vive solo durante esta llamada.
    local nombre clave archivo
    nombre="opcache-$(openssl rand -hex 16).php"
    clave="$(openssl rand -hex 16)"
    archivo="$1/public/$nombre"
    printf '<?php if (($_GET["k"] ?? "") !== "%s") { http_response_code(404); exit; } echo function_exists("opcache_reset") && opcache_reset() ? "ok" : "sin opcache";' "$clave" > "$archivo"
    echo "Opcache de PHP-FPM: $(curl -s --max-time 15 "${HEALTH_URL%/up}/$nombre?k=$clave" || echo 'sin respuesta')"
    rm -f "$archivo"
}
SHARED="$APP_DIR/shared"
REL="$APP_DIR/releases/$RELEASE"

mkdir -p "$SHARED"/storage/app/{public,private,firebase} \
         "$SHARED"/storage/framework/{cache/data,sessions,views} \
         "$SHARED"/storage/logs
cd "$REL"
ln -sfn "$SHARED/storage" storage
ln -sfn "$SHARED/.env" .env
ln -sfn ../storage/app/public public/storage
# Límites de PHP por sitio (hosting sin acceso al pool de PHP-FPM).
if [[ -f "$SHARED/.user.ini" ]]; then ln -sfn "$SHARED/.user.ini" public/.user.ini; fi
mkdir -p bootstrap/cache
chmod +x deploy/*.sh

if [[ "$LOCAL_VENDOR" != "1" ]]; then
    composer install --no-dev --optimize-autoloader --no-interaction --no-progress --quiet
fi

if [[ ! -f "$SHARED/.env" ]]; then
    ln -sfn "$REL" "$APP_DIR/current.tmp" && mv -Tf "$APP_DIR/current.tmp" "$APP_DIR/current"
    echo "Código subido en $REL y enlazado como current."
    echo "Falta crear $SHARED/.env (guía, paso 5). Después volvé a correr el despliegue."
    exit 0
fi

php artisan package:discover --ansi >/dev/null

# Respaldo antes de migrar, salvo en la primera instalación.
if [[ "$SKIP_BACKUP" != "1" && -L "$APP_DIR/current" ]]; then
    "$REL/deploy/backup.sh"
fi

php artisan migrate --force
php artisan optimize

ln -sfn "$REL" "$APP_DIR/current.tmp" && mv -Tf "$APP_DIR/current.tmp" "$APP_DIR/current"
recargar_php "$REL"
php artisan queue:restart

ESTADO="$(curl -s -o /dev/null -w '%{http_code}' "$HEALTH_URL" || true)"
if [[ "$ESTADO" == "200" ]]; then
    echo "Salud: /up responde 200."
else
    echo "AVISO: /up respondió '${ESTADO}'. Revisá storage/logs. Para volver atrás: deploy.sh ... --rollback" >&2
fi

# Borra versiones viejas, nunca la activa.
ACTIVA="$(readlink -f "$APP_DIR/current")"
ls -1d "$APP_DIR"/releases/*/ | sed 's#/$##' | sort | head -n -"$KEEP_RELEASES" | while read -r r; do
    [[ "$(readlink -f "$r")" == "$ACTIVA" ]] || rm -rf "$r"
done

echo "Activa: $(cat REVISION)"
REMOTE_SCRIPT

echo "==> Listo"
