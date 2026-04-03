FROM php:8.2-apache

# Disable conflicting MPMs and enable prefork
RUN a2dismod mpm_event || true \
    && a2dismod mpm_worker || true \
    && a2enmod mpm_prefork

# Enable rewrite
RUN a2enmod rewrite

# Install mysqli
RUN docker-php-ext-install mysqli

# Copy files
COPY . /var/www/html/

EXPOSE 80