#!/bin/bash

# Post-deployment script for Coolify
# Avoids commands that trigger Firebase initialization

echo "Starting post-deployment tasks..."

# Set environment to force REST transport
export GOOGLE_CLOUD_DISABLE_GRPC=true
export FIREBASE_DISABLE_GRPC=true

# Clear basic caches (these don't trigger Firebase)
php artisan config:clear
php artisan route:clear  
php artisan view:clear

# Skip migrate and optimize as they trigger Firebase
# These can be run manually if needed

echo "✓ Post-deployment tasks completed successfully"
echo "Note: Run 'php artisan migrate --force' manually if database changes are needed"