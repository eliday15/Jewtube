# FFmpeg Quick Fix Guide

**Last Updated**: 2025-11-03  
**For Issue**: "Unable to load ffprobe and 500 when downloading audio"

---

## The Problem (TL;DR)

Audio download fails with 500 error because FFmpeg/FFprobe binary paths are not configured.

---

## Quick Fix (5 minutes)

### Step 1: Update .env file

Open `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/.env`

Add these lines:
```bash
# FFmpeg binary paths for audio conversion
FFMPEG_BINARIES=/opt/homebrew/bin/ffmpeg
FFPROBE_BINARIES=/opt/homebrew/bin/ffprobe
```

### Step 2: Test FFmpeg Availability

Run in terminal:
```bash
which ffmpeg
which ffprobe
ffmpeg -version | head -1
```

Should output:
```
/opt/homebrew/bin/ffmpeg
/opt/homebrew/bin/ffprobe
ffmpeg version 7.1.1
```

### Step 3: Test Audio Download

1. Go to any video watch page
2. Click "Download" button
3. Select "Audio Only (MP3)"
4. Should work now!

---

## For Docker Deployment

Set in your Docker .env or Coolify:
```bash
FFMPEG_BINARIES=/usr/bin/ffmpeg
FFPROBE_BINARIES=/usr/bin/ffprobe
```

Dockerfile already installs FFmpeg at line 6.

---

## For Other Environments

Find your FFmpeg path:
```bash
which ffmpeg
which ffprobe
```

Set those paths in .env:
```bash
FFMPEG_BINARIES=/path/to/ffmpeg
FFPROBE_BINARIES=/path/to/ffprobe
```

---

## Verify the Fix

### Check if binaries exist:
```bash
ls -l /opt/homebrew/bin/ffmpeg
ls -l /opt/homebrew/bin/ffprobe
```

Should show the files exist and are executable.

### Test FFmpeg directly:
```bash
ffmpeg -codecs | grep libmp3lame
```

Should show MP3 codec support.

---

## If Still Not Working

Check server logs:
```bash
# View Laravel logs
tail -f storage/logs/laravel.log

# Look for errors starting with "FFMpeg"
```

Common error messages and fixes:

| Error | Fix |
|-------|-----|
| `Unable to locate ffprobe` | Wrong path - verify with `which ffprobe` |
| `command not found: ffmpeg` | FFmpeg not installed - use `brew install ffmpeg` |
| `libmp3lame not found` | FFmpeg built without MP3 support - reinstall |
| `Permission denied` | File not executable - run `chmod +x /path/to/ffmpeg` |

---

## What Was Wrong

The code has:
```php
'ffmpeg.binaries'  => env('FFMPEG_BINARIES', '/usr/bin/ffmpeg'),
'ffprobe.binaries' => env('FFPROBE_BINARIES', '/usr/bin/ffprobe'),
```

Default paths `/usr/bin/` don't exist on macOS (use Homebrew paths instead).

Environment variables weren't set, so it defaulted to wrong paths and crashed.

---

## Testing Checklist

- [ ] Added FFMPEG_BINARIES to .env
- [ ] Added FFPROBE_BINARIES to .env
- [ ] Verified paths with `which` command
- [ ] Tested `ffmpeg -version`
- [ ] Tested audio download on a video
- [ ] Checked storage/logs/laravel.log for errors

---

## Next Steps

1. **Short-term**: Add these variables to .env.example so they're documented
2. **Medium-term**: Add binary existence checks before conversion
3. **Long-term**: Move to config/ffmpeg.php for better management

---

## Related Documentation

Full investigation: `FFMPEG_INVESTIGATION_REPORT.md`  
Code location: `app/Http/Controllers/Platform/VideoController.php:256-379`  
Docker setup: `Dockerfile:6`

