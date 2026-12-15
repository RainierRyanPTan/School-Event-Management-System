FROM php:8.2-apache

# Install mysqli and pdo_mysql extensions for database connectivity
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Enable Apache mod_rewrite if your app uses clean URLs
RUN a2enmod rewrite

# Copy your project files into the Apache web root
COPY . /var/www/html/

# Set proper permissions for the web server
RUN chown -R www-data:www-data /var/www/html
