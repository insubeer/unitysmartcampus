FROM php:8.2-apache

# Copy project files
COPY . /var/www/html/

# Enable mysqli (MySQL support)
RUN docker-php-ext-install mysqli

# Allow .htaccess
RUN a2enmod rewrite

EXPOSE 80