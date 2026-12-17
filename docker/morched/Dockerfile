# Morched shop image: one image for legal.morched.tn (MORCHED_MODE=central) and every shop (MORCHED_MODE=tenant).
# Build from the project root:  docker build -f docker/morched/Dockerfile -t morched/ltd-shop .
FROM serversideup/php:8.4-fpm-nginx

USER root
RUN install-php-extensions intl gd bcmath zip calendar exif pdo_mysql redis

ENV AUTORUN_ENABLED=false \
    PHP_OPCACHE_ENABLE=1 \
    PHP_UPLOAD_MAX_FILE_SIZE=20M \
    PHP_POST_MAX_SIZE=25M \
    PHP_MEMORY_LIMIT=512M \
    SSL_MODE=off

WORKDIR /var/www/html
COPY --chown=www-data:www-data . /var/www/html
COPY --chmod=644 docker/morched/entrypoint.d/ /etc/entrypoint.d/

USER www-data
# Bagisto checks that a .env file exists; real settings come from container environment variables.
RUN touch .env && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && rm -rf /var/www/html/.git /var/www/html/tests /var/www/html/node_modules

# serversideup unprivileged images serve HTTP on 8080
EXPOSE 8080
