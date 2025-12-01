# FFmpeg Deployment Configuration Guide

**Date**: 2025-11-03  
**Scope**: FFmpeg/FFprobe setup for all deployment environments

---

## Local Development (macOS with Homebrew)

### Installation

```bash
# Install FFmpeg with all codecs
brew install ffmpeg

# Verify installation
which ffmpeg
which ffprobe
ffmpeg -version | head -1
```

### Configuration (.env)

```bash
# FFmpeg binary paths for audio conversion
FFMPEG_BINARIES=/opt/homebrew/bin/ffmpeg
FFPROBE_BINARIES=/opt/homebrew/bin/ffprobe
```

### Testing

```bash
# Test basic functionality
ffmpeg -i sample.mp4 -acodec libmp3lame sample.mp3

# Check codec support
ffmpeg -codecs | grep libmp3lame
```

---

## Docker Deployment

### Dockerfile Configuration

Current setup in `/Dockerfile:6` is correct:

```dockerfile
RUN apt update && apt install -y \
    curl unzip git libicu-dev libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libssl-dev tzdata \
    ffmpeg python3 python3-pip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) pcntl opcache pdo pdo_mysql intl zip gd exif ftp bcmath
```

FFmpeg is installed from Debian repositories at `/usr/bin/ffmpeg` and `/usr/bin/ffprobe`.

### Docker .env Configuration

Set environment variables in your Docker environment:

```bash
# For development Docker Compose
FFMPEG_BINARIES=/usr/bin/ffmpeg
FFPROBE_BINARIES=/usr/bin/ffprobe
```

### Docker Compose Example

```yaml
version: '3.8'
services:
  app:
    image: jewtubepanel:latest
    environment:
      - FFMPEG_BINARIES=/usr/bin/ffmpeg
      - FFPROBE_BINARIES=/usr/bin/ffprobe
      # ... other env vars
```

### Verification in Docker

```bash
# Enter container
docker exec -it <container_id> bash

# Test FFmpeg
ffmpeg -version
ffprobe -version

# Check codec
ffmpeg -codecs | grep libmp3lame
```

---

## Coolify Deployment

### Prerequisites

Coolify runs on a Linux host. Ensure FFmpeg is installed:

```bash
# SSH into Coolify host
sudo apt update
sudo apt install -y ffmpeg

# Verify
which ffmpeg
which ffprobe
ffmpeg -version
```

### Coolify Environment Variables

In Coolify Dashboard:

1. Go to your JewTubePanel application
2. Navigate to Environment Variables section
3. Add these two variables:

```
FFMPEG_BINARIES = /usr/bin/ffmpeg
FFPROBE_BINARIES = /usr/bin/ffprobe
```

4. Save and redeploy the application

### Coolify docker-compose Verification

Coolify generates docker-compose files. Verify FFmpeg is available:

```bash
# Check Coolify service configuration
docker ps | grep jewtubepanel

# Enter the container
docker exec -it <coolify_container> bash

# Test
which ffmpeg
ffmpeg -version
```

---

## Linux Server (Ubuntu/Debian)

### Installation

```bash
# Update system
sudo apt update
sudo apt upgrade -y

# Install FFmpeg
sudo apt install -y ffmpeg

# Install MP3 encoding support if missing
sudo apt install -y libmp3lame0

# Verify
ffmpeg -version
which ffmpeg  # Should output /usr/bin/ffmpeg
```

### Configuration

```bash
# In .env
FFMPEG_BINARIES=/usr/bin/ffmpeg
FFPROBE_BINARIES=/usr/bin/ffprobe
```

### Verification

```bash
# Check codec support
ffmpeg -codecs | grep libmp3lame

# Test conversion
ffmpeg -i test.mp4 -acodec libmp3lame -ab 192k test.mp3
```

---

## Linux Server (CentOS/RHEL)

### Installation

```bash
# Enable EPEL repository
sudo dnf install epel-release

# Install FFmpeg
sudo dnf install ffmpeg

# Or with yum
sudo yum install -y ffmpeg

# Verify
ffmpeg -version
which ffmpeg  # May be /usr/bin/ffmpeg
```

### Configuration

Same as Ubuntu/Debian:

```bash
FFMPEG_BINARIES=/usr/bin/ffmpeg
FFPROBE_BINARIES=/usr/bin/ffprobe
```

---

## Windows Server (IIS)

Not recommended for production. If necessary:

### Installation

1. Download FFmpeg from https://ffmpeg.org/download.html
2. Extract to `C:\ffmpeg`
3. Add to System PATH environment variable

### Configuration

```bash
# In .env
FFMPEG_BINARIES=C:\ffmpeg\bin\ffmpeg.exe
FFPROBE_BINARIES=C:\ffmpeg\bin\ffprobe.exe
```

---

## Kubernetes Deployment

### Docker Image Build

Ensure your Docker image has FFmpeg:

```dockerfile
FROM php:8.3-fpm-alpine

RUN apk add --no-cache \
    ffmpeg \
    libmp3lame

# ... rest of Dockerfile
```

### Kubernetes ConfigMap/Secret

```yaml
apiVersion: v1
kind: ConfigMap
metadata:
  name: jewtubepanel-config
data:
  FFMPEG_BINARIES: "/usr/bin/ffmpeg"
  FFPROBE_BINARIES: "/usr/bin/ffprobe"
```

### Pod Deployment

```yaml
apiVersion: v1
kind: Pod
metadata:
  name: jewtubepanel-pod
spec:
  containers:
  - name: jewtubepanel
    image: jewtubepanel:latest
    envFrom:
    - configMapRef:
        name: jewtubepanel-config
```

---

## AWS EC2 Deployment

### Installation

```bash
# Connect to EC2 instance
ssh -i key.pem ec2-user@your-instance

# Install FFmpeg
sudo yum install -y ffmpeg

# Verify
ffmpeg -version
which ffmpeg
```

### Configuration

In your `.env` file:

```bash
FFMPEG_BINARIES=/usr/bin/ffmpeg
FFPROBE_BINARIES=/usr/bin/ffprobe
```

### AWS Parameter Store (Optional)

```bash
# Store in AWS Systems Manager Parameter Store
aws ssm put-parameter \
  --name /jewtubepanel/FFMPEG_BINARIES \
  --value "/usr/bin/ffmpeg" \
  --type String

aws ssm put-parameter \
  --name /jewtubepanel/FFPROBE_BINARIES \
  --value "/usr/bin/ffprobe" \
  --type String
```

---

## Azure Container Instances

### Docker Image

Use same Dockerfile as Docker section above.

### Environment Variables

Set in Azure Portal or via CLI:

```bash
az container create \
  --resource-group myResourceGroup \
  --name jewtubepanel \
  --image jewtubepanel:latest \
  --environment-variables FFMPEG_BINARIES=/usr/bin/ffmpeg FFPROBE_BINARIES=/usr/bin/ffprobe
```

---

## Verification Matrix

| Platform | FFmpeg Path | FFprobe Path | Tested |
|----------|-------------|--------------|--------|
| macOS (Homebrew) | `/opt/homebrew/bin/ffmpeg` | `/opt/homebrew/bin/ffprobe` | ✅ |
| Docker (Debian) | `/usr/bin/ffmpeg` | `/usr/bin/ffprobe` | Should work |
| Ubuntu 20.04+ | `/usr/bin/ffmpeg` | `/usr/bin/ffprobe` | Should work |
| CentOS 7/8 | `/usr/bin/ffmpeg` | `/usr/bin/ffprobe` | Should work |
| Coolify (Any Linux) | `/usr/bin/ffmpeg` | `/usr/bin/ffprobe` | Should work |
| AWS EC2 (Amazon Linux 2) | `/usr/bin/ffmpeg` | `/usr/bin/ffprobe` | Should work |
| Alpine Linux | `/usr/bin/ffmpeg` | `/usr/bin/ffprobe` | Should work |

---

## Troubleshooting by Platform

### macOS Issues

**Problem**: Path not found  
**Solution**: Check if Homebrew installed correctly
```bash
brew --prefix ffmpeg
# Should output: /opt/homebrew/Cellar/ffmpeg/...
# Then use: /opt/homebrew/bin/ffmpeg
```

**Problem**: `libmp3lame` not found  
**Solution**: Reinstall with full codec support
```bash
brew reinstall ffmpeg --with-options-from-formula
```

### Docker Issues

**Problem**: FFmpeg not in image  
**Solution**: Rebuild image with apt install
```bash
docker build --no-cache -t jewtubepanel:latest .
```

**Problem**: Permission denied when running ffmpeg  
**Solution**: Check file permissions in container
```bash
docker exec -it <container> ls -l /usr/bin/ffmpeg
docker exec -it <container> chmod +x /usr/bin/ffmpeg
```

### Linux Issues

**Problem**: `ffmpeg: command not found`  
**Solution**: Install FFmpeg
```bash
sudo apt install -y ffmpeg  # Debian/Ubuntu
sudo yum install -y ffmpeg  # CentOS/RHEL
```

**Problem**: MP3 codec not available  
**Solution**: Install libmp3lame
```bash
sudo apt install -y libmp3lame0  # Debian/Ubuntu
sudo yum install -y libmp3lame   # CentOS/RHEL
```

---

## Security Considerations

### File Permissions

Ensure FFmpeg binary is executable:

```bash
# Linux/macOS
ls -l /usr/bin/ffmpeg
chmod +x /usr/bin/ffmpeg  # If needed

# Docker - usually correct by default
```

### Sandbox/Container Permissions

In Docker/Kubernetes, ensure the application user can execute FFmpeg:

```dockerfile
# Run as root for installation
RUN apt install -y ffmpeg

# But don't run application as root
USER www-data
```

### Input Validation

The application already validates video URLs before processing.

### Temporary File Cleanup

Application cleans up temp files at:
- `/app/Http/Controllers/Platform/VideoController.php:351-352`

Verify cleanup happens:
```bash
# Monitor temp directory
ls -la storage/app/temp/

# Should be empty after audio conversion completes
```

---

## Performance Tuning

### Thread Configuration

Current setting: 12 threads (in VideoController.php:314)

For different system specs:

```bash
# Minimal (2-core server)
'ffmpeg.threads' => 2

# Standard (4-core)
'ffmpeg.threads' => 4

# High-performance (8+ cores)
'ffmpeg.threads' => 8
```

### Memory Configuration

Docker/Kubernetes memory limits:

```yaml
# Dockerfile already sets in php.ini
memory_limit=2G
```

For large videos, you may need:
- 2GB+ RAM per conversion
- Monitor with: `docker stats`

### Timeout Configuration

Current setting: 3600 seconds (1 hour)

For large files, may need adjustment:

```php
// In VideoController.php:313
'timeout' => 7200,  // 2 hours for very large files
```

---

## Monitoring & Logging

### Check if FFmpeg is Being Used

```bash
# Monitor active processes
watch -n 1 'ps aux | grep ffmpeg'

# Monitor resource usage
docker stats <container_id>
```

### Log Inspection

```bash
# View Laravel logs for FFmpeg errors
tail -f storage/logs/laravel.log | grep -i ffmpeg

# In container
docker logs -f <container_id> | grep -i ffmpeg
```

---

## Checklist for Each Environment

- [ ] FFmpeg binary installed at expected path
- [ ] FFmpeg binary is executable
- [ ] FFprobe binary installed at expected path
- [ ] FFprobe binary is executable
- [ ] MP3 codec support available
- [ ] Environment variables set (FFMPEG_BINARIES, FFPROBE_BINARIES)
- [ ] Tested audio conversion manually
- [ ] Checked application logs for FFmpeg errors
- [ ] Verified temp file cleanup
- [ ] Monitored resource usage during conversion

---

## Quick Reference

### Copy-Paste Commands

**Test FFmpeg installation:**
```bash
ffmpeg -version && ffprobe -version && echo "OK"
```

**Set environment variables (bash):**
```bash
export FFMPEG_BINARIES=/usr/bin/ffmpeg
export FFPROBE_BINARIES=/usr/bin/ffprobe
```

**Test codec support:**
```bash
ffmpeg -codecs | grep libmp3lame && echo "MP3 support available"
```

**Test file conversion:**
```bash
ffmpeg -i input.mp4 -acodec libmp3lame -ab 192k output.mp3 && echo "Conversion successful"
```

