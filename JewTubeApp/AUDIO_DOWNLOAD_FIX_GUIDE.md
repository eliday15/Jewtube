# Audio Download FFprobe Fix - Implementation Guide

## Problem
Audio download fails with HTTP 500 and error: "Unable to load FFProbe"

## Root Cause
FFmpeg/FFprobe path is hardcoded to `/usr/bin/` but system has them at `/opt/homebrew/bin/` (macOS) or other paths on servers.

---

## IMMEDIATE FIX (5 minutes)

### Step 1: Add Environment Variables to .env

Open `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/.env` and add these lines at the end:

```env
# FFmpeg Configuration
FFMPEG_BINARIES=/opt/homebrew/bin/ffmpeg
FFPROBE_BINARIES=/opt/homebrew/bin/ffprobe
```

**For Linux servers**, use instead:
```env
FFMPEG_BINARIES=/usr/bin/ffmpeg
FFPROBE_BINARIES=/usr/bin/ffprobe
```

### Step 2: Verify Installation

```bash
# Check that binaries exist
which ffmpeg
which ffprobe

# Should output:
# /opt/homebrew/bin/ffmpeg
# /opt/homebrew/bin/ffprobe
```

### Step 3: Test Audio Download

1. Open JewTubePanel in browser
2. Navigate to any video
3. Try downloading audio
4. Should work now!

---

## ENVIRONMENT-SPECIFIC PATHS

### macOS (Homebrew)
```env
FFMPEG_BINARIES=/opt/homebrew/bin/ffmpeg
FFPROBE_BINARIES=/opt/homebrew/bin/ffprobe
```

### macOS (Manual Installation)
```env
FFMPEG_BINARIES=/usr/local/bin/ffmpeg
FFPROBE_BINARIES=/usr/local/bin/ffprobe
```

### Linux (Ubuntu/Debian apt)
```env
FFMPEG_BINARIES=/usr/bin/ffmpeg
FFPROBE_BINARIES=/usr/bin/ffprobe
```

### Linux (snap)
```env
FFMPEG_BINARIES=/snap/bin/ffmpeg
FFPROBE_BINARIES=/snap/bin/ffprobe
```

### Docker Container
```env
FFMPEG_BINARIES=/usr/bin/ffmpeg
FFPROBE_BINARIES=/usr/bin/ffprobe
```

---

## FIND YOUR PATH

If you're not sure where FFmpeg is installed:

```bash
# Find FFmpeg
which ffmpeg
find /opt -name "ffmpeg" 2>/dev/null
find /usr -name "ffmpeg" 2>/dev/null

# Find FFprobe
which ffprobe
find /opt -name "ffprobe" 2>/dev/null
find /usr -name "ffprobe" 2>/dev/null
```

---

## PRODUCTION DEPLOYMENT

### Coolify/Docker Deployment

Before deploying, ensure `.env` includes:
```env
FFMPEG_BINARIES=/usr/bin/ffmpeg
FFPROBE_BINARIES=/usr/bin/ffprobe
```

### Pre-deployment Checklist

```bash
# 1. Verify FFmpeg is installed on server
ssh user@server
which ffmpeg && which ffprobe

# 2. Check FFmpeg version
ffmpeg -version
ffprobe -version

# 3. Update .env with correct paths
# Edit .env on the server

# 4. Test conversion works
ffmpeg -i /tmp/test.mp4 -q:a 0 -map a /tmp/test.mp3

# 5. Check temp directory is writable
ls -la storage/app/
mkdir -p storage/app/temp
chmod 755 storage/app/temp
```

---

## INSTALLATION ON SERVERS

### If FFmpeg is Not Installed

#### Ubuntu/Debian
```bash
sudo apt update
sudo apt install ffmpeg
```

#### CentOS/RedHat
```bash
sudo yum install ffmpeg
```

#### Snap (Universal)
```bash
sudo snap install ffmpeg
# Update .env to use /snap/bin/ffmpeg
```

---

## TESTING THE FIX

### Via Laravel Tinker
```bash
cd JewTubePanel
php artisan tinker
```

```php
> $ffmpeg = \FFMpeg\FFMpeg::create([
    'ffmpeg.binaries'  => env('FFMPEG_BINARIES'),
    'ffprobe.binaries' => env('FFPROBE_BINARIES'),
]);
// If no error, binaries are found!

> exit
```

### Via cURL
```bash
# Assuming you have a video with ID 1
curl -X POST http://localhost:8081/platform/videos/1/download-audio \
  -H "Accept: application/json" \
  -H "Cookie: XSRF-TOKEN=...; platform_session=..."
```

### Manually
```bash
# Test FFmpeg directly
/opt/homebrew/bin/ffmpeg -i input.mp4 -q:a 0 -map a output.mp3
# Should output processing info if successful
```

---

## TROUBLESHOOTING

### Error: "Unable to load FFProbe"

**Check 1:** Is FFmpeg installed?
```bash
which ffmpeg
# If empty, install FFmpeg first
```

**Check 2:** Is the path correct in .env?
```bash
grep FFPROBE_BINARIES JewTubePanel/.env
# Should match output of: which ffprobe
```

**Check 3:** Are binaries executable?
```bash
ls -la /opt/homebrew/bin/ffmpeg
# Should have 'x' permission
```

**Check 4:** Can PHP execute them?
```bash
# Run as PHP's user (usually www-data on servers)
sudo -u www-data /opt/homebrew/bin/ffmpeg -version
```

### Error: "Failed to download video file"

- Check CloudFront URL is accessible
- Verify AWS credentials
- Check temp directory exists: `storage/app/temp/`

### Error: "Failed to upload audio to storage"

- Verify AWS_VIDEOS credentials
- Check S3 bucket permissions
- Ensure disk space available

### Error: "Insufficient disk space"

- Check available disk: `df -h`
- Clear temp files: `rm -f storage/app/temp/*`
- Monitor log file size: `ls -lh storage/logs/laravel.log`

---

## LOGS TO CHECK

### Laravel Error Log
```bash
tail -f JewTubePanel/storage/logs/laravel.log | grep -i "audio\|ffmpeg\|ffprobe"
```

### Recent Errors
```bash
tail -100 JewTubePanel/storage/logs/laravel.log | grep "ERROR"
```

### Specific Error
```bash
grep "FFMpeg conversion failed" JewTubePanel/storage/logs/laravel.log
```

---

## NEXT STEPS (Permanent Solution)

Once immediate fix works:

1. **Update .env.example** - Add FFmpeg variables for future installations
2. **Create FFmpeg service** - Auto-detect paths
3. **Improve error messages** - Distinguish error types
4. **Add startup validation** - Check binaries exist on app start
5. **Document in deployment** - Add to deployment checklist

See `AUDIO_DOWNLOAD_FFPROBE_ANALYSIS.md` for detailed recommendations.

---

## TESTING CHECKLIST

- [ ] Added FFMPEG_BINARIES and FFPROBE_BINARIES to .env
- [ ] Paths verified with `which ffmpeg` and `which ffprobe`
- [ ] Temp directory exists: `storage/app/temp/`
- [ ] AWS S3 credentials working
- [ ] Downloaded sample video to test
- [ ] Audio download returns CloudFront URL
- [ ] Audio plays correctly
- [ ] Multiple concurrent downloads work
- [ ] Cached audio_url works on second download

---

## QUICK REFERENCE

| Issue | Solution |
|-------|----------|
| FFprobe not found | Add FFMPEG_BINARIES and FFPROBE_BINARIES to .env |
| Wrong path | Run `which ffmpeg` and update .env |
| S3 upload fails | Check AWS credentials in .env |
| Disk full | Clear temp files: `rm -f storage/app/temp/*` |
| Slow conversion | Reduce bitrate in VideoController line 320 |
| Cache not working | Clear database: Check if audio_url saved |

