#!/bin/sh
set -eu

install -d /var/www/html/plugins/SessionReplay
cp -R /opt/matomo-session-replay/. /var/www/html/plugins/SessionReplay/

if [ ! -d /var/lib/mysql/mysql ]; then
    mariadb-install-db --user=mysql --datadir=/var/lib/mysql
fi

mkdir -p /run/mysqld
chown mysql:mysql /run/mysqld
mariadbd --user=mysql --datadir=/var/lib/mysql --bind-address=127.0.0.1 &

attempt=0
until mariadb-admin --user=root ping --silent >/dev/null 2>&1; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 60 ]; then
        echo "MariaDB did not become ready within 60 seconds" >&2
        exit 1
    fi
    sleep 1
done

escaped_password=$(printf '%s' "$MATOMO_DATABASE_PASSWORD" | sed "s/'/''/g")
mariadb --user=root <<SQL
CREATE DATABASE IF NOT EXISTS \`matomo\`;
CREATE USER IF NOT EXISTS 'matomo'@'127.0.0.1' IDENTIFIED BY '$escaped_password';
ALTER USER 'matomo'@'127.0.0.1' IDENTIFIED BY '$escaped_password';
GRANT ALL PRIVILEGES ON \`matomo\`.* TO 'matomo'@'127.0.0.1';
SQL

exec /entrypoint.sh "$@"
