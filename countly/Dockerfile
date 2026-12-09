FROM countly/countly-server:latest

ENV COUNTLY_CONFIG_API_API_WORKERS=1 \
    NODE_OPTIONS="--max-old-space-size=2048 --no-node-snapshot"

VOLUME ["/var/lib/mongodb"]
EXPOSE 80

HEALTHCHECK --interval=30s --timeout=10s --start-period=180s --retries=5 \
    CMD curl -fsS -o /dev/null http://127.0.0.1/ || exit 1
