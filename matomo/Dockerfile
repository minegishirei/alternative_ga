FROM matomo:apache

USER root

RUN apt-get update \
    && apt-get install -y --no-install-recommends mariadb-server mariadb-client \
    && rm -rf /var/lib/apt/lists/* \
    && mkdir -p /run/mysqld \
    && chown mysql:mysql /run/mysqld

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
