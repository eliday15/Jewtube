#!/bin/bash

# Change to working directory
cd /var/www/html

# Ensure .env file exists
if [ ! -f .env ]; then
    if [ -f .env.example ]; then
        cp .env.example .env
        php artisan key:generate --force 2>/dev/null || true
    fi
fi

# Clear all caches and bootstrap cache
rm -f bootstrap/cache/packages.php bootstrap/cache/services.php 2>/dev/null || true
php artisan config:clear 2>/dev/null || true
php artisan route:clear 2>/dev/null || true
php artisan view:clear 2>/dev/null || true
php artisan cache:clear 2>/dev/null || true
php artisan clear-compiled 2>/dev/null || true

# Copy cookies file if it exists in the environment (base64 encoded)
if [ -n "$YOUTUBE_COOKIES_CONTENT" ]; then
    echo "$YOUTUBE_COOKIES_CONTENT" | base64 -d > /var/www/html/app/Console/Commands/cookies.txt
    chmod 600 /var/www/html/app/Console/Commands/cookies.txt
    chown unit:unit /var/www/html/app/Console/Commands/cookies.txt
    echo "YouTube cookies file created"
fi

# Clean up any stale SSH mux sockets
if [ -d "/var/www/html/storage/app/ssh/mux" ]; then
    find /var/www/html/storage/app/ssh/mux -type s -delete 2>/dev/null
    find /var/www/html/storage/app/ssh/mux -name "mux_*" -delete 2>/dev/null
fi

# Create required storage directories if they don't exist
mkdir -p storage/framework/cache
mkdir -p storage/framework/sessions
mkdir -p storage/framework/views
mkdir -p storage/logs
chown -R unit:unit storage
chmod -R 775 storage

# Test if PHP is working
echo "Testing PHP..."
php -v

# Check if Laravel can run
echo "Testing Laravel artisan..."
php artisan --version || echo "Artisan failed"

# List files in public directory
echo "Checking public directory..."
ls -la /var/www/html/public/

# Start the application
echo "Starting Unit..."
exec "$@"