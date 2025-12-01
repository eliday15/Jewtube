#!/bin/bash

# Clean up stale SSH multiplexing sockets
# This should be run before cron jobs

SSH_MUX_DIR="/var/www/html/storage/app/ssh/mux"

if [ -d "$SSH_MUX_DIR" ]; then
    echo "Cleaning up SSH multiplexing sockets in $SSH_MUX_DIR"
    find "$SSH_MUX_DIR" -type s -delete 2>/dev/null
    find "$SSH_MUX_DIR" -name "mux_*" -delete 2>/dev/null
    echo "Cleanup completed"
else
    echo "SSH mux directory not found, skipping cleanup"
fi