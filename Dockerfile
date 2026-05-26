FROM php:8.2-apache

# Enable rewrite (useful for clean URLs later)
RUN a2enmod rewrite

# Copy your PHP files into the server folder
COPY . /var/www/html/

# Set permissions
RUN chown -R www-data:www-data /var/www/html

# Expose port 80 (web traffic)
EXPOSE 80
