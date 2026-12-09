# syntax=docker/dockerfile:1

FROM node:24.22.1-bookworm-slim AS build

ARG RYBBIT_REF=333fd111385d265c6cc7784b97a0aa3aa3e39f45
ARG NEXT_PUBLIC_BACKEND_URL=http://localhost:8090

ENV NEXT_TELEMETRY_DISABLED=1
ENV NODE_OPTIONS=--max-old-space-size=2048

RUN apt-get update \
    && apt-get install -y --no-install-recommends ca-certificates git python3 make g++ \
    && rm -rf /var/lib/apt/lists/*

RUN corepack enable \
    && git clone --no-checkout https://github.com/rybbit-io/rybbit.git /src \
    && git -C /src fetch --depth=1 origin "${RYBBIT_REF}" \
    && git -C /src checkout --detach FETCH_HEAD

WORKDIR /src

RUN --mount=type=cache,id=rybbit-pnpm,target=/root/.local/share/pnpm/store \
    pnpm --filter rybbit-backend... install --frozen-lockfile --store-dir /root/.local/share/pnpm/store \
    && pnpm store prune \
    && pnpm run build:server \
    && pnpm --filter rybbit-backend deploy --legacy --prod /opt/rybbit/server

ENV NEXT_PUBLIC_BACKEND_URL=${NEXT_PUBLIC_BACKEND_URL}
ENV NEXT_PUBLIC_DISABLE_SIGNUP=false
ENV NEXT_PUBLIC_LITE_DASHBOARD=false
ENV NEXT_PUBLIC_CLOUD=false

RUN --mount=type=cache,id=rybbit-pnpm,target=/root/.local/share/pnpm/store \
    pnpm --filter client... install --frozen-lockfile --store-dir /root/.local/share/pnpm/store \
    && pnpm store prune \
    && pnpm run build:client

FROM clickhouse/clickhouse-server:26.3.62.3

ENV NODE_ENV=production \
    BASE_URL=http://localhost:8090 \
    POSTGRES_HOST=127.0.0.1 \
    POSTGRES_PORT=5432 \
    POSTGRES_DB=analytics \
    POSTGRES_USER=rybbit \
    CLICKHOUSE_HOST=http://127.0.0.1:8123 \
    CLICKHOUSE_DB=analytics \
    REDIS_HOST=127.0.0.1 \
    REDIS_PORT=6379 \
    CLUSTER_WORKERS=1 \
    DASHBOARD_CACHE_TTL_SECONDS=5 \
    PGDATA=/var/lib/postgresql/data

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends ca-certificates curl gnupg postgresql-common redis-server supervisor nginx libstdc++6 libgcc-s1 libssl3 zlib1g libatomic1; \
    install -d /usr/share/postgresql-common/pgdg; \
    curl -fsSL https://www.postgresql.org/media/keys/ACCC4CF8.asc \
      | gpg --dearmor -o /usr/share/postgresql-common/pgdg/apt.postgresql.org.gpg; \
    echo "deb [signed-by=/usr/share/postgresql-common/pgdg/apt.postgresql.org.gpg] https://apt.postgresql.org/pub/repos/apt jammy-pgdg main" \
      > /etc/apt/sources.list.d/pgdg.list; \
    apt-get update; \
    apt-get install -y --no-install-recommends postgresql-17 postgresql-client-17 postgresql-contrib-17; \
    if pg_lsclusters --no-header | grep -q '^17 main'; then pg_dropcluster --stop 17 main; fi; \
    apt-get purge -y --auto-remove gnupg dirmngr; \
    rm -rf /var/lib/apt/lists/* /var/cache/apt/archives/* /usr/share/doc/* /usr/share/man/* /usr/share/locale/* /tmp/*

COPY --from=build /usr/local/bin/node /usr/local/bin/node
COPY --from=build /opt/rybbit/server /opt/rybbit/server
COPY --from=build /src/client/.next/standalone /opt/rybbit/client
COPY --from=build /src/client/public /opt/rybbit/client/client/public
COPY --from=build /src/client/.next/static /opt/rybbit/client/client/.next/static

RUN set -eux; \
    groupadd --system --gid 1001 rybbit; \
    useradd --system --uid 1001 --gid 1001 --home-dir /nonexistent --shell /usr/sbin/nologin rybbit; \
    install -d -o postgres -g postgres /var/lib/postgresql/data /var/run/postgresql; \
    install -d -o redis -g redis /var/lib/redis; \
    install -d -o clickhouse -g clickhouse /var/lib/clickhouse; \
    chown -R rybbit:rybbit /opt/rybbit; \
    rm -f /etc/nginx/sites-enabled/default

COPY <<'EOF' /usr/local/bin/start-postgres
#!/bin/sh
set -eu

install -d -o postgres -g postgres "$PGDATA" /var/run/postgresql

if [ ! -s "$PGDATA/PG_VERSION" ]; then
    setpriv --reuid=postgres --regid=postgres --init-groups \
        /usr/lib/postgresql/17/bin/initdb -D "$PGDATA" \
        --username=postgres --encoding=UTF8 \
        --auth-local=trust --auth-host=scram-sha-256
fi

setpriv --reuid=postgres --regid=postgres --init-groups \
    /usr/lib/postgresql/17/bin/pg_ctl -D "$PGDATA" \
    -o "-h 127.0.0.1 -k /var/run/postgresql -c shared_buffers=64MB -c effective_cache_size=256MB -c work_mem=2MB -c max_connections=20" -w start

if ! setpriv --reuid=postgres --regid=postgres --init-groups \
    /usr/bin/psql --no-psqlrc --tuples-only --no-align --dbname=postgres \
    --command="SELECT 1 FROM pg_roles WHERE rolname='rybbit'" | grep -q '^1$'; then
    setpriv --reuid=postgres --regid=postgres --init-groups \
        /usr/bin/psql --no-psqlrc --set ON_ERROR_STOP=1 --dbname=postgres \
        --command="CREATE ROLE rybbit WITH LOGIN PASSWORD '$TRIAL_DB_PASSWORD'"
else
    setpriv --reuid=postgres --regid=postgres --init-groups \
        /usr/bin/psql --no-psqlrc --set ON_ERROR_STOP=1 --dbname=postgres \
        --command="ALTER ROLE rybbit WITH LOGIN PASSWORD '$TRIAL_DB_PASSWORD'"
fi

if ! setpriv --reuid=postgres --regid=postgres --init-groups \
    /usr/bin/psql --no-psqlrc --tuples-only --no-align --dbname=postgres \
    --command="SELECT 1 FROM pg_database WHERE datname='analytics'" | grep -q '^1$'; then
    setpriv --reuid=postgres --regid=postgres --init-groups \
        /usr/lib/postgresql/17/bin/createdb --owner=rybbit analytics
fi

setpriv --reuid=postgres --regid=postgres --init-groups \
    /usr/lib/postgresql/17/bin/pg_ctl -D "$PGDATA" -m fast -w stop

exec setpriv --reuid=postgres --regid=postgres --init-groups \
    /usr/lib/postgresql/17/bin/postgres -D "$PGDATA" \
    -c listen_addresses=127.0.0.1 \
    -c unix_socket_directories=/var/run/postgresql \
    -c shared_buffers=64MB \
    -c effective_cache_size=256MB \
    -c work_mem=2MB \
    -c max_connections=20
EOF

COPY <<'EOF' /usr/local/bin/init-clickhouse
#!/bin/sh
set -eu

attempt=0
until clickhouse-client --host=127.0.0.1 --user=default \
    --password="$TRIAL_DB_PASSWORD" --query="SELECT 1" >/dev/null 2>&1; do
    attempt=$((attempt + 1))
    if [ "$attempt" -ge 180 ]; then
        echo "ClickHouse did not become ready within 180 seconds" >&2
        exit 1
    fi
    sleep 1
done

clickhouse-client --host=127.0.0.1 --user=default \
    --password="$TRIAL_DB_PASSWORD" \
    --query="CREATE DATABASE IF NOT EXISTS analytics"
EOF

COPY <<'EOF' /usr/local/bin/start-backend
#!/bin/sh
set -eu

wait_for() {
    name="$1"
    shift
    attempt=0
    echo "Waiting for $name..."
    until "$@"; do
        attempt=$((attempt + 1))
        if [ "$attempt" -ge 180 ]; then
            echo "$name did not become ready within 180 seconds" >&2
            exit 1
        fi
        sleep 1
    done
    echo "$name is ready."
}

wait_for PostgreSQL pg_isready -q -h 127.0.0.1 -p 5432 -U "$POSTGRES_USER" -d "$POSTGRES_DB"
wait_for ClickHouse clickhouse-client --host=127.0.0.1 --user=default --password="$TRIAL_DB_PASSWORD" --query="SELECT 1"
wait_for Redis env REDISCLI_AUTH="$TRIAL_DB_PASSWORD" redis-cli -h 127.0.0.1 ping

export POSTGRES_PASSWORD="$TRIAL_DB_PASSWORD"
export CLICKHOUSE_PASSWORD="$TRIAL_DB_PASSWORD"
export CLICKHOUSE_QUERY_PASSWORD="$TRIAL_DB_PASSWORD"
export REDIS_PASSWORD="$TRIAL_DB_PASSWORD"
cd /opt/rybbit/server
exec sh ./docker-entrypoint.sh node dist/cluster.js
EOF

COPY <<'START_RYBBIT' /usr/local/bin/start-rybbit
#!/bin/sh
set -eu

: "${BETTER_AUTH_SECRET:?Set BETTER_AUTH_SECRET to a random secret}"
: "${TRIAL_DB_PASSWORD:?Set TRIAL_DB_PASSWORD to a random hexadecimal password}"

if ! printf '%s' "$TRIAL_DB_PASSWORD" | grep -Eq '^[A-Fa-f0-9]{32,}$'; then
    echo "TRIAL_DB_PASSWORD must be at least 32 hexadecimal characters" >&2
    exit 1
fi

cat > /etc/clickhouse-server/users.d/rybbit-user.xml <<EOF
<clickhouse>
    <users>
        <default>
            <password>${TRIAL_DB_PASSWORD}</password>
            <access_management>1</access_management>
            <networks>
                <ip>127.0.0.1</ip>
                <ip>::1</ip>
            </networks>
        </default>
    </users>
</clickhouse>
EOF

cat > /etc/redis/rybbit.conf <<EOF
bind 127.0.0.1
port 6379
protected-mode yes
requirepass ${TRIAL_DB_PASSWORD}
dir /var/lib/redis
appendonly yes
appendfsync everysec
maxmemory 64mb
maxmemory-policy noeviction
daemonize no
logfile ""
EOF

exec /usr/bin/supervisord -n -c /etc/supervisor/supervisord.conf
START_RYBBIT

COPY <<'EOF' /etc/clickhouse-server/config.d/rybbit.xml
<clickhouse>
    <listen_host>127.0.0.1</listen_host>
    <logger>
        <level>warning</level>
    </logger>
    <max_server_memory_usage_to_ram_ratio>0.18</max_server_memory_usage_to_ram_ratio>
    <max_concurrent_queries>10</max_concurrent_queries>
</clickhouse>
EOF

COPY <<'EOF' /etc/clickhouse-server/users.d/rybbit-profile.xml
<clickhouse>
    <profiles>
        <default>
            <enable_json_type>1</enable_json_type>
            <async_insert>1</async_insert>
            <wait_for_async_insert>1</wait_for_async_insert>
            <log_queries>0</log_queries>
            <log_query_threads>0</log_query_threads>
            <max_memory_usage>268435456</max_memory_usage>
            <max_threads>2</max_threads>
        </default>
    </profiles>
</clickhouse>
EOF

COPY <<'EOF' /etc/redis/rybbit.conf
bind 127.0.0.1
port 6379
protected-mode yes
requirepass rybbit-local-only
dir /var/lib/redis
appendonly yes
appendfsync everysec
maxmemory 64mb
maxmemory-policy noeviction
daemonize no
logfile ""
EOF

COPY <<'EOF' /etc/nginx/sites-available/rybbit
server {
    listen 3000;
    server_name _;
    client_max_body_size 50m;

    location /api/ {
        proxy_pass http://127.0.0.1:3001;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }

    location /.well-known/oauth- {
        proxy_pass http://127.0.0.1:3001;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-Proto $scheme;
    }

    location /.well-known/openid-configuration {
        proxy_pass http://127.0.0.1:3001;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-Proto $scheme;
    }

    location / {
        proxy_pass http://127.0.0.1:3002;
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
EOF

COPY <<'EOF' /etc/supervisor/supervisord.conf
[supervisord]
nodaemon=true
user=root
logfile=/dev/null
logfile_maxbytes=0
pidfile=/run/supervisord.pid

[program:postgres]
command=/usr/local/bin/start-postgres
priority=10
autostart=true
autorestart=true
startsecs=5
stopsignal=TERM
stopwaitsecs=30
stdout_logfile=/dev/fd/1
stdout_logfile_maxbytes=0
stderr_logfile=/dev/fd/2
stderr_logfile_maxbytes=0

[program:redis]
command=/usr/bin/redis-server /etc/redis/rybbit.conf
user=redis
priority=10
autostart=true
autorestart=true
stopsignal=TERM
stopwaitsecs=15
stdout_logfile=/dev/fd/1
stdout_logfile_maxbytes=0
stderr_logfile=/dev/fd/2
stderr_logfile_maxbytes=0

[program:clickhouse]
command=/usr/bin/clickhouse-server --config-file=/etc/clickhouse-server/config.xml
user=clickhouse
priority=10
autostart=true
autorestart=true
stopsignal=TERM
stopwaitsecs=30
stdout_logfile=/dev/fd/1
stdout_logfile_maxbytes=0
stderr_logfile=/dev/fd/2
stderr_logfile_maxbytes=0

[program:clickhouse-init]
command=/usr/local/bin/init-clickhouse
priority=15
autostart=true
autorestart=false
startsecs=0
startretries=1
stdout_logfile=/dev/fd/1
stdout_logfile_maxbytes=0
stderr_logfile=/dev/fd/2
stderr_logfile_maxbytes=0

[program:backend]
command=/usr/local/bin/start-backend
directory=/opt/rybbit/server
priority=20
autostart=true
autorestart=true
startsecs=10
startretries=3
stopasgroup=true
killasgroup=true
stopsignal=TERM
stopwaitsecs=45
stdout_logfile=/dev/fd/1
stdout_logfile_maxbytes=0
stderr_logfile=/dev/fd/2
stderr_logfile_maxbytes=0

[program:client]
command=/usr/local/bin/node /opt/rybbit/client/client/server.js
directory=/opt/rybbit/client
user=rybbit
environment=NODE_ENV="production",PORT="3002",HOSTNAME="127.0.0.1"
priority=30
autostart=true
autorestart=true
startsecs=10
startretries=3
stopsignal=TERM
stopwaitsecs=30
stdout_logfile=/dev/fd/1
stdout_logfile_maxbytes=0
stderr_logfile=/dev/fd/2
stderr_logfile_maxbytes=0

[program:nginx]
command=/usr/sbin/nginx -g "daemon off;"
priority=40
autostart=true
autorestart=true
startsecs=1
stopsignal=QUIT
stopwaitsecs=10
stdout_logfile=/dev/fd/1
stdout_logfile_maxbytes=0
stderr_logfile=/dev/fd/2
stderr_logfile_maxbytes=0
EOF

RUN chmod +x /usr/local/bin/start-postgres /usr/local/bin/init-clickhouse \
    /usr/local/bin/start-backend /usr/local/bin/start-rybbit \
    && ln -s /etc/nginx/sites-available/rybbit /etc/nginx/sites-enabled/rybbit \
    && mkdir -p /var/lib/postgresql/data /var/lib/redis \
    && chown -R postgres:postgres /var/lib/postgresql \
    && chown -R redis:redis /var/lib/redis \
    && chown -R clickhouse:clickhouse /var/lib/clickhouse

VOLUME ["/var/lib/postgresql/data", "/var/lib/clickhouse", "/var/lib/redis"]

EXPOSE 3000

HEALTHCHECK --interval=30s --timeout=5s --start-period=150s --retries=6 \
    CMD curl -fsS http://127.0.0.1:3000/api/health >/dev/null || exit 1

ENTRYPOINT ["/usr/local/bin/start-rybbit"]
