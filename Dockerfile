# A network in a container, with everything it can use:
#
#   docker compose up -d
#
# Then open http://localhost:8000 and answer four questions. The settings, the data and the uploaded files are in /data;
# everything else can be thrown away and built again. More about it is in docs/DEPLOY.md.

FROM php:8.4-cli AS package
COPY . /source
RUN php /source/build/package.php /package

FROM php:8.4-apache
RUN set -e; apt-get update; \
    apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libwebp-dev libavif-dev libfreetype-dev libicu-dev; \
    docker-php-ext-configure gd --with-jpeg --with-webp --with-avif --with-freetype; \
    docker-php-ext-install -j"$(nproc)" gd intl pdo_mysql opcache; \
    rm -rf /var/lib/apt/lists/* /var/www/html; \
    mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"; \
    printf 'memory_limit = 256M\nupload_max_filesize = 64M\npost_max_size = 72M\nmax_input_vars = 5000\nexpose_php = Off\n' > "$PHP_INI_DIR/conf.d/collective.ini"; \
    printf 'ServerName localhost\nServerTokens Prod\n<Directory /var/www/html>\nAllowOverride All\n</Directory>\n' > /etc/apache2/conf-enabled/collective.conf; \
    a2enmod rewrite headers deflate expires > /dev/null
COPY --from=package /package /var/www/html

# The settings, the data and the uploads are kept outside, and the web server reads its rules from a file
RUN set -e; cd /var/www/html; cp -r private /usr/local/share/private; rm -r private files; ln -s /data/private private; ln -s /data/files files; \
    php -r 'define("NF_APP_BASE", getcwd()); require "runtime/bootstrap.php"; require "collective/start.php"; file_put_contents(".htaccess", Collective\Servers::get("apache")->rules() . "\n");'
VOLUME /data

COPY --chmod=755 <<'START' /usr/local/bin/network
#!/bin/sh
# Prepares the place for the data, does what is due every five minutes, and starts the web server
mkdir -p /data/files /data/private
cp -rn /usr/local/share/private/. /data/private/
chown www-data /data /data/files /data/private
(while :; do su www-data -s /bin/sh -c 'php /var/www/html/cron.php' > /dev/null && sleep 300 || sleep 10; done) &
exec apache2-foreground
START
CMD ["network"]
EXPOSE 80
HEALTHCHECK --interval=1m --timeout=5s --start-period=20s CMD curl -fs http://localhost/collective-rewrite-test || exit 1
