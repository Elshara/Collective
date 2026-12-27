#!/bin/bash
# Makes everything ready for working on the program: installs what is missing (Debian, Ubuntu), starts a data base and a web
# server of its own, and shows a network with example contents at http://localhost:8084.
#
#     bash test/bench/start.sh          puts the program there as it is now; the contents stay
#     bash test/bench/start.sh fresh    begins with new example contents
#
# People there: ada, ben, cleo, dina, emil, fumi, cora (moderator) @example.com, "violets and roses"; owner@example.com, "correct horse".
# Everything lives in $BENCH (/tmp/collective-bench) and can be deleted at any time.
set -e
ROOT=$(cd "$(dirname "$0")/../.." && pwd)
export BENCH=${BENCH:-/tmp/collective-bench}
SITE=$BENCH/site
mkdir -p "$BENCH"/{data,logs,shots,out} "$SITE"; chmod 755 "$BENCH"

missing=()
for one in rsync:rsync apache2:apache2 mariadbd:mariadb-server php:php-cli; do command -v "${one%%:*}" > /dev/null || missing+=("${one#*:}"); done
ls /usr/lib/apache2/modules/libphp*.so > /dev/null 2>&1 || missing+=(libapache2-mod-php)
for part in mysql sqlite3 gd mbstring xml curl zip intl; do php -m 2> /dev/null | grep -qi "^${part/mysql/pdo_mysql}$" || missing+=("php-$part"); done
if [ ${#missing[@]} -gt 0 ]; then echo "Installing ${missing[*]}"; (apt-get update && DEBIAN_FRONTEND=noninteractive apt-get install -y "${missing[@]}") > "$BENCH/logs/apt.log" 2>&1 || { tail -5 "$BENCH/logs/apt.log"; exit 1; }; fi

# The data base: port 33306, user "site", password "sitepw"
if ! mariadb-admin --no-defaults --socket="$BENCH/db.sock" ping > /dev/null 2>&1; then
    [ -d "$BENCH/data/mysql" ] || mariadb-install-db --no-defaults --user=root --datadir="$BENCH/data" --auth-root-authentication-method=normal > "$BENCH/logs/db-install.log" 2>&1
    nohup mariadbd --no-defaults --user=root --datadir="$BENCH/data" --socket="$BENCH/db.sock" --port=33306 --bind-address=127.0.0.1 --pid-file="$BENCH/db.pid" --innodb-flush-log-at-trx-commit=2 > "$BENCH/logs/db.log" 2>&1 &
    for _ in $(seq 1 60); do mariadb-admin --no-defaults --socket="$BENCH/db.sock" ping > /dev/null 2>&1 && break; sleep .25; done
    mariadb --no-defaults -uroot --socket="$BENCH/db.sock" -e "CREATE DATABASE IF NOT EXISTS site CHARACTER SET utf8mb4; CREATE USER IF NOT EXISTS 'site'@'127.0.0.1' IDENTIFIED BY 'sitepw'; CREATE USER IF NOT EXISTS 'site'@'localhost' IDENTIFIED BY 'sitepw'; GRANT ALL ON site.* TO 'site'@'127.0.0.1'; GRANT ALL ON site.* TO 'site'@'localhost';"
fi

# The program, and a network in it
rsync -a --delete --exclude=.git --exclude='/files/*' --exclude=/private/config.php --exclude='/private/data-*' "$ROOT/" "$SITE/"
if [ "$1" = fresh ] || [ ! -f "$SITE/private/config.php" ]; then php "$ROOT/test/bench/network.php" "$SITE" && php "$ROOT/test/bench/contents.php" "$SITE"; fi
chown -R www-data:www-data "$SITE"

# The web server
if ! curl -s -o /dev/null --max-time 3 http://localhost:8084/; then
    M=/usr/lib/apache2/modules
    { echo "ServerRoot /etc/apache2"; echo "PidFile $BENCH/web.pid"; echo "Listen 127.0.0.1:8084"; echo "ServerName localhost"; echo "User www-data"; echo "Group www-data"
      for m in mpm_prefork authz_core dir mime rewrite headers filter deflate setenvif env; do echo "LoadModule ${m}_module $M/mod_$m.so"; done
      echo "LoadModule php_module $(ls $M/libphp*.so | tail -1)"
      printf '%s\n' "TypesConfig /etc/mime.types" "ErrorLog $BENCH/logs/web.log" "StartServers 4" "MaxRequestWorkers 40" '<FilesMatch "\.php$">' "SetHandler application/x-httpd-php" "</FilesMatch>" \
          "DirectoryIndex index.php index.html" "DocumentRoot $SITE" "<Directory $SITE>" "Options FollowSymLinks" "AllowOverride All" "Require all granted" "</Directory>"; } > "$BENCH/web.conf"
    apache2 -f "$BENCH/web.conf" -k start
fi
sleep 2 # PHP notices changed files within two seconds
echo "http://localhost:8084 answers with $(curl -s -o /dev/null -w '%{http_code}' --max-time 10 http://localhost:8084/)"
