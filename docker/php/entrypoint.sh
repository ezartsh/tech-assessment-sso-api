#!/bin/bash
set -e

# Install Composer dependencies if vendor directory is missing (e.g. after volume mount overrides image)
if [ ! -f "/var/www/html/vendor/autoload.php" ]; then
    echo "Installing Composer dependencies..."
    composer install --no-dev --optimize-autoloader --no-interaction
fi

# Fix storage permissions for www-data (required when using volume mounts)
mkdir -p /var/www/html/storage/logs \
         /var/www/html/storage/framework/cache/data \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/views \
         /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Wait for database to be ready (connection check only, not migration state)
echo "Waiting for database connection..."
until php -r "
    try {
        \$pdo = new PDO(
            'pgsql:host=' . getenv('DB_HOST') . ';port=' . getenv('DB_PORT') . ';dbname=' . getenv('DB_DATABASE'),
            getenv('DB_USERNAME'),
            getenv('DB_PASSWORD')
        );
        exit(0);
    } catch (Exception \$e) {
        exit(1);
    }
" > /dev/null 2>&1; do
    echo "Database not ready yet, retrying in 2 seconds..."
    sleep 2
done
echo "Database is ready."

# Generate app key if not set (use openssl to avoid chicken-and-egg with artisan)
if [ -z "$APP_KEY" ]; then
    APP_KEY="base64:$(openssl rand -base64 32)"
    sed -i "s|^APP_KEY=.*|APP_KEY=${APP_KEY}|" /var/www/html/.env
    export APP_KEY
    echo "Generated APP_KEY"
fi

# Generate JWT secret if not set
if [ -z "$JWT_SECRET" ]; then
    JWT_SECRET=$(openssl rand -base64 64 | tr -d '\n')
    sed -i "s|^JWT_SECRET=.*|JWT_SECRET=${JWT_SECRET}|" /var/www/html/.env
    export JWT_SECRET
    echo "Generated JWT_SECRET"
fi

# Run migrations
php artisan migrate --force

# Seed admin user
php artisan db:seed --force

# Cache config for production
php artisan config:cache
php artisan route:cache

exec "$@"
