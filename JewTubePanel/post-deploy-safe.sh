#!/bin/bash

# Post-deployment script for Coolify

echo "Running post-deployment tasks..."

# Clear caches
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear

# Run migrations
php artisan migrate --force

# Optimize
php artisan optimize

echo "✓ Post-deployment completed successfully"