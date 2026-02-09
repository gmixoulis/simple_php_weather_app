FROM php:8.2-alpine

# Install MySQLi extension
RUN docker-php-ext-install mysqli

WORKDIR /var/www/html

# Copy source code
COPY src/ src/

# Expose port 80
EXPOSE 80

# Use PHP's built-in server
CMD ["php", "-S", "0.0.0.0:80", "-t", "src/"]
