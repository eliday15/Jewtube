# Cron Jobs Setup for Coolify

## Available Cron Jobs

### 1. Torah Anytime Content Fetcher
Fetches the latest content from TorahAnytime.

**Cron Expression:**
```bash
# Run every hour
0 * * * * cd /var/www/html && /usr/local/bin/cron-wrapper.sh /usr/local/bin/php artisan torahanytime:fetch-latest >> storage/logs/torahanytime-cron.log 2>&1
```

### 2. YouTube Latest Videos Fetcher
Fetches the latest YouTube videos.

**Cron Expression:**
```bash
# Run every 30 minutes
*/30 * * * * cd /var/www/html && /usr/local/bin/cron-wrapper.sh /usr/local/bin/php artisan youtube:fetch-latest >> storage/logs/youtube-cron.log 2>&1
```

### 3. Cache Warmup for Users
Keeps the user cache warm for fast loading.

**Cron Expression:**
```bash
# Run every 4 minutes
*/4 * * * * cd /var/www/html && /usr/local/bin/cron-wrapper.sh /usr/local/bin/php artisan cache:warmup-users >> storage/logs/cache-warmup.log 2>&1
```

## How to Add in Coolify

1. Go to your application in Coolify
2. Navigate to the "Scheduled Tasks" or "Cron Jobs" section
3. Add a new cron job
4. Paste the cron expression from above
5. Save

## Important Notes

- The `cron-wrapper.sh` script prevents SSH multiplexing issues
- Logs are saved to `storage/logs/` directory
- Make sure the container has write permissions to the logs directory
- The wrapper script is automatically included in the Docker image

## Testing Commands

You can test these commands manually by running:

```bash
docker exec <container-id> /usr/local/bin/cron-wrapper.sh /usr/local/bin/php artisan torahanytime:fetch-latest
docker exec <container-id> /usr/local/bin/cron-wrapper.sh /usr/local/bin/php artisan youtube:fetch-latest
docker exec <container-id> /usr/local/bin/cron-wrapper.sh /usr/local/bin/php artisan cache:warmup-users
```

Replace `<container-id>` with your actual container ID.