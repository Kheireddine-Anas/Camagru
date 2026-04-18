# Use official PHP image with Apache
FROM php:8.2-apache

# Install system dependencies and PHP extensions
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libmagickwand-dev \
    imagemagick \
    zip \
    unzip \
    git \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd pdo pdo_mysql \
    && pecl install imagick \
    && docker-php-ext-enable imagick \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

RUN mkdir -p /etc/apache2/ssl && \
    openssl req -x509 -nodes -days 365 \
    -newkey rsa:2048 \
    -keyout /etc/apache2/ssl/server.key \
    -out /etc/apache2/ssl/server.crt \
    -subj "/C=MA/ST=TETOUANE/L=MED/O=Camagru/OU=Dev/CN=localhost"

# Set working directory
WORKDIR /var/www/html

# Copy application files
COPY . /var/www/html/

# Create necessary directories and set permissions
RUN mkdir -p /var/www/html/uploads/images \
    && mkdir -p /var/www/html/uploads/stickers \
    && mkdir -p /var/www/html/uploads/profile_photos \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

# Configure Apache
COPY docker/apache-config.conf /etc/apache2/sites-available/000-default.conf

# PHP configuration
COPY docker/uploads.ini /usr/local/etc/php/conf.d/uploads.ini

# SSL Configuration
# COPY docker/ssl /etc/apache2/ssl
COPY docker/apache-ssl.conf /etc/apache2/sites-available/000-default-ssl.conf

RUN a2enmod ssl rewrite headers \
    && a2ensite 000-default-ssl

# Expose ports 80 and 443
EXPOSE 80 443

# Start Apache
CMD ["apache2-foreground"]
