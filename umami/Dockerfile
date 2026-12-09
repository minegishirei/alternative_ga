FROM docker.umami.is/umami-software/umami:latest

USER root

RUN apk add --no-cache postgresql18 postgresql18-client postgresql18-contrib su-exec \
    && mkdir -p /var/lib/postgresql/data \
    && chown -R postgres:postgres /var/lib/postgresql

ENV PGDATA=/var/lib/postgresql/data

COPY <<'EOF' /usr/local/bin/start-umami
#!/bin/sh
set -eu

: "${APP_SECRET:?Set APP_SECRET to a random value}"
export DATABASE_URL=postgresql://umami:umami-local-only@127.0.0.1:5432/umami

mkdir -p /run/postgresql
chown postgres:postgres /run/postgresql

if [ ! -s "$PGDATA/PG_VERSION" ]; then
    su-exec postgres initdb -D "$PGDATA" --no-locale --encoding=UTF8 --auth-local=trust --auth-host=scram-sha-256
fi

su-exec postgres pg_ctl -D "$PGDATA" -o "-h 127.0.0.1" -w start

if su-exec postgres psql --no-psqlrc --tuples-only --no-align --dbname=postgres --command="SELECT 1 FROM pg_roles WHERE rolname='umami'" | grep -q '^1$'; then
    su-exec postgres psql --no-psqlrc --set ON_ERROR_STOP=1 --dbname=postgres --command="ALTER ROLE umami WITH LOGIN PASSWORD 'umami-local-only'"
else
    su-exec postgres psql --no-psqlrc --set ON_ERROR_STOP=1 --dbname=postgres --command="CREATE ROLE umami WITH LOGIN PASSWORD 'umami-local-only'"
fi

if ! su-exec postgres psql --no-psqlrc --tuples-only --no-align --dbname=postgres --command="SELECT 1 FROM pg_database WHERE datname='umami'" | grep -q '^1$'; then
    su-exec postgres createdb --owner=umami umami
fi

exec su-exec nextjs sh scripts/start-docker.sh
EOF

RUN chmod +x /usr/local/bin/start-umami

VOLUME ["/var/lib/postgresql/data"]
EXPOSE 3000

ENTRYPOINT ["/usr/local/bin/start-umami"]
