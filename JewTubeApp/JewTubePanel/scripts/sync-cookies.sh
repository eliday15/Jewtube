#!/bin/bash

# Configuration
KVM_HOST="144.217.17.167"
KVM_USER="root"
KVM_COOKIES_PATH="/root/youtube_cookies.txt"
SSH_KEY="~/.ssh/youtube_key"
COOLIFY_SERVER="your-coolify-server.com"  # Update this
COOLIFY_APP_UUID="your-app-uuid"          # Update this from Coolify dashboard

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

echo -e "${YELLOW}Starting cookies sync from KVM VPS to Coolify...${NC}"

# Step 1: Fetch cookies from KVM VPS
echo -e "${GREEN}[1/3] Fetching cookies from KVM VPS...${NC}"
scp -i "$SSH_KEY" "${KVM_USER}@${KVM_HOST}:${KVM_COOKIES_PATH}" /tmp/youtube_cookies.txt

if [ $? -ne 0 ]; then
    echo -e "${RED}Failed to fetch cookies from KVM VPS${NC}"
    exit 1
fi

# Step 2: Base64 encode the cookies
echo -e "${GREEN}[2/3] Encoding cookies...${NC}"
COOKIES_CONTENT=$(base64 < /tmp/youtube_cookies.txt)

# Step 3: Update Coolify environment variable via API
echo -e "${GREEN}[3/3] Updating Coolify environment...${NC}"

# Option A: Using Coolify CLI (if you have it installed)
# coolify env:set YOUTUBE_COOKIES_CONTENT="$COOKIES_CONTENT" --app="$COOLIFY_APP_UUID"

# Option B: Using Docker directly on Coolify server
ssh root@${COOLIFY_SERVER} << EOF
    # Find the container
    CONTAINER_ID=\$(docker ps | grep ${COOLIFY_APP_UUID} | awk '{print \$1}')
    
    if [ -z "\$CONTAINER_ID" ]; then
        echo "Container not found"
        exit 1
    fi
    
    # Copy cookies directly to container
    echo "$COOKIES_CONTENT" | base64 -d | docker exec -i \$CONTAINER_ID sh -c 'cat > /var/www/html/app/Console/Commands/cookies.txt && chmod 600 /var/www/html/app/Console/Commands/cookies.txt && chown unit:unit /var/www/html/app/Console/Commands/cookies.txt'
    
    echo "Cookies updated in container \$CONTAINER_ID"
EOF

# Clean up
rm -f /tmp/youtube_cookies.txt

echo -e "${GREEN}✓ Cookies sync completed successfully!${NC}"