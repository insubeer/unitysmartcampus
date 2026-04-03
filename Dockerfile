FROM php:8.2-apache

# Disable all MPM modules explicitly, then enable only prefork
RUN a2dismod mpm_event mpm_worker mpm_itk mpm_prefork || true \
    && a2enmod mpm_prefork

# Enable rewrite
RUN a2enmod rewrite

# Install mysqli
RUN docker-php-ext-install mysqli

# Copy project
COPY . /var/www/html/

EXPOSE 80