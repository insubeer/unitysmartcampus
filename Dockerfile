FROM php:8.2-fpm-alpine

# Install nginx and mysqli extension
RUN apk add --no-cache nginx \
    && docker-php-ext-install mysqli

# Configure nginx
COPY docker/nginx.conf /etc/nginx/nginx.conf

# Copy entrypoint
COPY docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

# Copy project
COPY . /var/www/html/

# Ensure correct ownership
RUN chown -R www-data:www-data /var/www/html \
    && mkdir -p /run/nginx

EXPOSE 80

CMD ["/entrypoint.sh"]