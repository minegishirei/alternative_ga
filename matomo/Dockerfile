FROM node:22-alpine AS session-replay-assets

WORKDIR /build
COPY session-replay/package.json session-replay/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY session-replay/src ./src
RUN npm run build

FROM matomo:apache

USER root

RUN apt-get update \
    && apt-get install -y --no-install-recommends mariadb-server mariadb-client \
    && rm -rf /var/lib/apt/lists/* \
    && mkdir -p /run/mysqld \
    && chown mysql:mysql /run/mysqld

COPY session-replay/plugin.json /opt/matomo-session-replay/plugin.json
COPY session-replay/Plugin.php /opt/matomo-session-replay/Plugin.php
COPY session-replay/Controller.php /opt/matomo-session-replay/Controller.php
COPY session-replay/tracker.js /opt/matomo-session-replay/tracker.js
COPY session-replay/Updates /opt/matomo-session-replay/Updates
COPY session-replay/templates /opt/matomo-session-replay/templates
COPY session-replay/assets/watch.js /opt/matomo-session-replay/assets/watch.js
COPY --from=session-replay-assets /build/dist /opt/matomo-session-replay/assets

ENV MATOMO_DATABASE_HOST=127.0.0.1 \
    MATOMO_DATABASE_ADAPTER=mysql \
    MATOMO_DATABASE_USERNAME=matomo \
    MATOMO_DATABASE_PASSWORD=matomo-local-only \
    MATOMO_DATABASE_DBNAME=matomo

COPY docker-entrypoint-local.sh /usr/local/bin/docker-entrypoint-local.sh
RUN chmod +x /usr/local/bin/docker-entrypoint-local.sh

VOLUME ["/var/lib/mysql"]
EXPOSE 80

ENTRYPOINT ["/usr/local/bin/docker-entrypoint-local.sh"]
CMD ["apache2-foreground"]
