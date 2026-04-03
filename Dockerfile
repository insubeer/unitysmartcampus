FROM php:8.2-apache

# Aggressively remove all MPM modules and configs
RUN rm -rf /etc/apache2/mods-enabled/mpm_* /etc/apache2/mods-available/mpm_* && \
    rm -f /etc/apache2/conf-enabled/*mpm* /etc/apache2/conf-available/*mpm* && \
    a2enmod mpm_prefork

# Enable rewrite
RUN a2enmod rewrite

# Install mysqli
RUN docker-php-ext-install mysqli

# Copy project
COPY . /var/www/html/

EXPOSE 80