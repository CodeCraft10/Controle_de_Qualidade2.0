FROM php:8.4-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libonig-dev libcurl4-openssl-dev \
    && docker-php-ext-install -j2 pdo_pgsql \
    && if ! php -m | grep -qi '^mbstring$'; then docker-php-ext-install -j2 mbstring; fi \
    && if ! php -m | grep -qi '^curl$'; then docker-php-ext-install -j2 curl; fi \
    && php -r 'foreach (["pdo_pgsql","mbstring","curl","openssl","session","json"] as $ext) { if (!extension_loaded($ext)) exit(1); }' \
    && rm -rf /var/lib/apt/lists/*
RUN a2enmod rewrite headers proxy proxy_http setenvif
WORKDIR /var/www/html
COPY src/ ./src/
COPY public/ ./public/
COPY frontend/ ./frontend/
COPY scripts/ ./scripts/
COPY database/ ./database/
COPY deploy/apache.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/php.ini /usr/local/etc/php/conf.d/gp4.ini
COPY deploy/start.sh /usr/local/bin/start-gp4
RUN sed -i 's/\r$//' /usr/local/bin/start-gp4 && chmod 755 /usr/local/bin/start-gp4
ENV PORT=10000 GP4_API_URL=http://127.0.0.1:3000/api
EXPOSE 10000
STOPSIGNAL SIGTERM
CMD ["/usr/local/bin/start-gp4"]
