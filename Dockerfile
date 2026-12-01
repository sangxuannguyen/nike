FROM php:8.2-apache
RUN docker-php-ext-install pdo pdo_mysql \
    && (a2dismod -f mpm_event mpm_worker || true) \
    && a2enmod mpm_prefork rewrite \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf
COPY . /var/www/html/
RUN mkdir -p /opt/seed_uploads /var/www/html/public/uploads/products /var/www/html/storage/outbox \
    && cp -r /var/www/html/public/uploads/products/. /opt/seed_uploads/ \
    && chown -R www-data:www-data /var/www/html/public/uploads /var/www/html/storage
CMD ["sh", "-c", "cp -rn /opt/seed_uploads/. /var/www/html/public/uploads/products/ 2>/dev/null || true; chown -R www-data:www-data /var/www/html/public/uploads /var/www/html/storage 2>/dev/null || true; exec apache2-foreground"]