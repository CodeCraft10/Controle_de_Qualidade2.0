#!/bin/bash
set -Eeuo pipefail
export PORT="${PORT:-10000}"
if [[ ! "$PORT" =~ ^[0-9]{1,5}$ ]]; then
    echo 'PORT inválida.' >&2; exit 1
fi
PORT=$((10#$PORT))
export PORT
if (( PORT < 1 || PORT > 65535 || PORT == 3000 )); then
    echo 'PORT inválida ou reservada.' >&2; exit 1
fi
# O arquivo padrão do Debian pode consultar variáveis não definidas.
set +u
source /etc/apache2/envvars
set -u
FRONTEND_DIR=/run/gp4/frontend
BACKEND_DIR=/run/gp4/backend
mkdir -p "$FRONTEND_DIR" "$BACKEND_DIR"
rm -f "$FRONTEND_DIR/apache.pid" "$BACKEND_DIR/apache.pid"
export APACHE_PID_FILE="$FRONTEND_DIR/apache.pid"
export APACHE_RUN_DIR="$FRONTEND_DIR"
export APACHE_LOCK_DIR="$FRONTEND_DIR"
printf 'Listen 0.0.0.0:%s\n' "$PORT" > /etc/apache2/ports.conf
cat > /etc/apache2/mods-enabled/mpm_prefork.conf <<'CONF'
StartServers 1
MinSpareServers 1
MaxSpareServers 2
MaxRequestWorkers 4
MaxConnectionsPerChild 500
CONF
if [[ ! -r /etc/mime.types ]]; then
    echo "Arquivo /etc/mime.types indisponível." >&2
    exit 1
fi

cat > "$BACKEND_DIR/apache.conf" <<'CONF'
ServerRoot /etc/apache2
ServerName localhost
Listen 127.0.0.1:3000
PidFile /run/gp4/backend/apache.pid
DefaultRuntimeDir /run/gp4/backend
Mutex file:/run/gp4/backend default
IncludeOptional mods-enabled/*.load
TypesConfig /etc/mime.types
User www-data
Group www-data
StartServers 1
MinSpareServers 1
MaxSpareServers 2
MaxRequestWorkers 3
MaxConnectionsPerChild 500
ServerTokens Prod
ServerSignature Off
DocumentRoot /var/www/html/public
DirectoryIndex index.php
<Directory />
    AllowOverride None
    Require all denied
</Directory>
<Directory /var/www/html/public>
    Options -Indexes +FollowSymLinks
    AllowOverride None
    Require all granted
    CGIPassAuth On
    RewriteEngine On
    RewriteRule ^ index.php [END]
</Directory>
<FilesMatch "\.php$">
    SetHandler application/x-httpd-php
</FilesMatch>
ErrorLog /dev/stderr
CustomLog /dev/stdout "%h %m %U %>s %b"
CONF
apache2 -t -f "$BACKEND_DIR/apache.conf"
apache2 -t
backend_pid=''
frontend_pid=''
encerrar() {
    for pid in "$frontend_pid" "$backend_pid"; do
        if [[ -n "$pid" ]]; then kill -TERM "$pid" 2>/dev/null || true; fi
    done
    wait 2>/dev/null || true
}
trap encerrar EXIT
trap 'exit 143' TERM
trap 'exit 130' INT
apache2 -f "$BACKEND_DIR/apache.conf" -DFOREGROUND &
backend_pid=$!
apache2 -DFOREGROUND &
frontend_pid=$!
status=0
wait -n "$backend_pid" "$frontend_pid" || status=$?
echo 'Uma das instâncias do Apache foi encerrada.' >&2
if (( status == 0 )); then status=1; fi
exit "$status"
