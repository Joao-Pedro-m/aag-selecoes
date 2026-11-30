FROM php:8.2-cli-alpine

LABEL maintainer="AAG Seleções — Engenharia de Requisitos (CEUB)"
LABEL description="Protótipo funcional local do sistema AAG Seleções (PHP 8.2 + SQLite PDO)"

# Configura fuso horário oficial de Brasília e verifica extensões SQLite nativas
RUN apk add --no-cache tzdata sqlite-libs \
    && cp /usr/share/zoneinfo/America/Sao_Paulo /etc/localtime \
    && echo "America/Sao_Paulo" > /etc/timezone \
    && php -m | grep -i pdo_sqlite

WORKDIR /var/www/html

COPY docker/entrypoint.sh /usr/local/bin/docker-entrypoint-aag
RUN chmod +x /usr/local/bin/docker-entrypoint-aag

COPY public ./public
COPY src ./src
COPY views ./views
COPY storage ./storage

ENV TZ=America/Sao_Paulo
ENV SQLITE_DB_PATH=/var/www/html/storage/database.sqlite

EXPOSE 8000

HEALTHCHECK --interval=15s --timeout=3s --start-period=5s --retries=3 \
    CMD php -r "exit(@file_get_contents('http://127.0.0.1:8000/') !== false ? 0 : 1);"

ENTRYPOINT ["/usr/local/bin/docker-entrypoint-aag"]
CMD ["php", "-S", "0.0.0.0:8000", "-t", "public"]
