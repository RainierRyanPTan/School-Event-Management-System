FROM php:8.2-apache

# pdo is already built in, so don't install it again
RUN docker-php-ext-install mysqli pdo_mysql

# hide error details from visitors (they still go to the logs)
RUN echo "display_errors=Off" > /usr/local/etc/php/conf.d/errors.ini

# silences the AH00558 ServerName message
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf

RUN docker-php-ext-install pdo_mysql
RUN printf "log_errors=On\nerror_log=/dev/stderr\n" > /usr/local/etc/php/conf.d/logging.ini

#visible URL only changes where the code sends people to /login 
RUN a2enmod rewrite && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf 

RUN a2enmod rewrite
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html
