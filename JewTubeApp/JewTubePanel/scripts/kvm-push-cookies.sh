#!/bin/bash

# Script to run on KVM VPS to push cookies to Coolify
# Place this on your KVM VPS at /root/push-cookies.sh

COOLIFY_APP_URL="https://your-app.coolify.domain"  # Update with your Coolify app URL
SYNC_SECRET="your-secure-secret-here"              # Match with COOKIES_SYNC_SECRET env var
COOKIES_FILE="/root/youtube_cookies.txt"

# Check if cookies file exists
if [ ! -f "$COOKIES_FILE" ]; then
    echo "Error: Cookies file not found at $COOKIES_FILE"
    exit 1
fi

# Base64 encode the cookies
COOKIES_CONTENT=$(base64 -w 0 < "$COOKIES_FILE")

# Send to Coolify app via webhook
echo "Sending cookies to Coolify application..."
RESPONSE=$(curl -s -X POST "$COOLIFY_APP_URL/api/sync-cookies" \
    -H "X-Sync-Secret: $SYNC_SECRET" \
    -H "Content-Type: application/json" \
    -d "{\"cookies\": \"$COOKIES_CONTENT\", \"encoded\": true}")

# Check response
if echo "$RESPONSE" | grep -q '"success":true'; then
    echo "✓ Cookies successfully synced to Coolify"
    echo "Response: $RESPONSE"
else
    echo "✗ Failed to sync cookies"
    echo "Response: $RESPONSE"
    exit 1
fi