FROM php:8.3-apache
ARG RESPONSE_DELAY=0
ENV RESPONSE_DELAY=${RESPONSE_DELAY}
RUN docker-php-ext-install mysqli && a2enmod rewrite
COPY index.php /var/www/html/index.php
EXPOSE 80
HEALTHCHECK --interval=10s --timeout=8s --retries=8 CMD php -r 'exit(@file_get_contents("http://127.0.0.1/") === false ? 1 : 0);'
