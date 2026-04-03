FROM php:8.2-apache

# Remove ALL MPM configs completely then enable only prefork
RUN rm -f /etc/apache2/mods-enabled/mpm_* \
    && a2enmod mpm_prefork

# Enable rewrite
RUN a2enmod rewrite

# Install mysqli
RUN docker-php-ext-install mysqli

# Copy project
COPY . /var/www/html/

EXPOSE 80