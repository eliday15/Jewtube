#!/bin/bash

echo "Fixing storage permissions and creating necessary directories..."

# Create necessary directories
echo "Creating storage directories..."
mkdir -p storage/app/public/episodes/thumbnails
mkdir -p storage/app/public/episodes/videos
mkdir -p storage/app/public/courses/thumbnails
mkdir -p storage/app/public/courses/inside_thumbnails
mkdir -p storage/app/public/courses/trailers

# Set proper permissions
echo "Setting storage permissions..."
chmod -R 775 storage
chmod -R 775 bootstrap/cache

# Set ownership (adjust 'www-data' to your web server user if different)
# Uncomment and adjust the following line based on your server setup:
# chown -R www-data:www-data storage bootstrap/cache

# Remove existing symlink if it exists
echo "Checking storage symlink..."
if [ -L public/storage ]; then
    echo "Removing existing storage symlink..."
    rm public/storage
fi

# Create storage symlink
echo "Creating storage symlink..."
php artisan storage:link

echo "Storage setup complete!"
echo ""
echo "Note: If you're still getting 403 errors, you may need to:"
echo "1. Adjust the ownership with: sudo chown -R www-data:www-data storage bootstrap/cache"
echo "2. Ensure your web server user has read/write permissions"
echo "3. Check SELinux settings if enabled: sudo semanage fcontext -a -t httpd_sys_rw_content_t '/path/to/storage(/.*)?'"