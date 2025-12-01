#!/bin/bash

# Wrapper script for cron jobs to prevent SSH multiplexing issues

# Disable SSH multiplexing
export GIT_SSH_COMMAND="ssh -o ControlMaster=no -o ControlPath=none"

# Clean up any stale mux sockets
find /var/www/html/storage/app/ssh/mux -type s -delete 2>/dev/null
find /var/www/html/storage/app/ssh/mux -name "mux_*" -delete 2>/dev/null

# Run the command passed as arguments
exec "$@"