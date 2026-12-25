FROM php:8.2-apache

# Install required PHP extensions (mysqli, gd for CAPTCHA, curl for Razorpay)
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpng-dev \
        libjpeg-dev \
        libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install mysqli gd \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache mod_rewrite
RUN a2enmod rewrite

# Copy application source
COPY . /var/www/html/

# Ensure runtime upload and log directories exist and are writable
RUN mkdir -p /var/www/html/uploads/complaints /var/www/html/uploads/profiles /var/www/html/logs \
    && chown -R www-data:www-data /var/www/html/uploads /var/www/html/logs \
    && chmod -R 775 /var/www/html/uploads /var/www/html/logs

# Support dynamic PORT environment variable used by Railway / Render
ENV PORT=80
CMD ["sh", "-c", "sed -i \"s/80/${PORT}/g\" /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf && apache2-foreground"]
