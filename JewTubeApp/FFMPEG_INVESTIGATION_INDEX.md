# FFmpeg Investigation - Complete Documentation Index

**Investigation Date**: 2025-11-03  
**Issue**: Unable to load ffprobe and 500 when downloading audio  
**Status**: Complete investigation with actionable solutions

---

## Document Overview

This investigation has produced 4 comprehensive documents to help you understand and fix the FFmpeg issue:

### 1. FFMPEG_QUICK_FIX_GUIDE.md
**Purpose**: Fastest way to fix the immediate issue  
**Time to Read**: 5 minutes  
**Best For**: Developers who want to get audio downloads working NOW  

**What it covers**:
- The exact problem in plain English
- 3-step fix
- How to test it works
- Common error messages and solutions
- What was wrong in the code

**Start here if**: You just need it fixed quickly

---

### 2. FFMPEG_INVESTIGATION_REPORT.md
**Purpose**: Comprehensive technical analysis of the problem  
**Time to Read**: 15-20 minutes  
**Best For**: Understanding the root cause and long-term solutions

**What it covers**:
- Executive summary
- Current implementation details
- Environment configuration issues
- Root causes of the 500 error
- Required dependencies
- Recommended solutions (4 different approaches)
- Testing checklist
- File locations and error mapping
- Implementation priority phases

**Start here if**: You want to understand WHAT went wrong and WHY

---

### 3. FFMPEG_DEPLOYMENT_CONFIG.md
**Purpose**: Environment-specific installation and configuration guides  
**Time to Read**: 10-15 minutes (for your specific environment)  
**Best For**: Setting up FFmpeg correctly in your deployment environment

**What it covers**:
- Local development (macOS with Homebrew)
- Docker deployment
- Coolify deployment
- Linux servers (Ubuntu, CentOS)
- Windows Server
- Kubernetes
- AWS EC2
- Azure Container Instances
- Troubleshooting for each platform
- Security considerations
- Performance tuning
- Monitoring and logging

**Start here if**: You need to deploy this to a specific environment

---

### 4. FFMPEG_INVESTIGATION_INDEX.md (this file)
**Purpose**: Navigation guide for all investigation documents  
**Best For**: Understanding what documentation exists and which to read

---

## Quick Navigation

### I need to...

**Fix the 500 error in 5 minutes**
→ Read: FFMPEG_QUICK_FIX_GUIDE.md

**Understand why it's broken**
→ Read: FFMPEG_INVESTIGATION_REPORT.md (sections 1-4)

**Deploy to Docker**
→ Read: FFMPEG_DEPLOYMENT_CONFIG.md (Docker section)

**Deploy to Coolify**
→ Read: FFMPEG_DEPLOYMENT_CONFIG.md (Coolify section)

**Set up on Linux server**
→ Read: FFMPEG_DEPLOYMENT_CONFIG.md (Linux sections)

**Optimize performance**
→ Read: FFMPEG_DEPLOYMENT_CONFIG.md (Performance tuning section)

**Debug FFmpeg errors**
→ Read: FFMPEG_INVESTIGATION_REPORT.md (Error Message Mapping table)

---

## Key Findings Summary

### The Problem
Audio download feature fails with 500 error because:
1. FFmpeg/FFprobe binary paths not configured
2. Code defaults to `/usr/bin/ffmpeg` and `/usr/bin/ffprobe`
3. These paths don't exist on macOS (Homebrew uses `/opt/homebrew/bin/`)
4. Environment variables `FFMPEG_BINARIES` and `FFPROBE_BINARIES` not set

### The Solution
Add 2 lines to `.env`:
```bash
FFMPEG_BINARIES=/opt/homebrew/bin/ffmpeg
FFPROBE_BINARIES=/opt/homebrew/bin/ffprobe
```

For Docker, use:
```bash
FFMPEG_BINARIES=/usr/bin/ffmpeg
FFPROBE_BINARIES=/usr/bin/ffprobe
```

### What Was Already Working
- PHP-FFmpeg package installed (v1.3) in composer.json
- Docker has FFmpeg installed (line 6 of Dockerfile)
- S3 upload functionality working
- Database caching of audio URLs
- Audio conversion logic correct

### What Was Missing
- Environment variable configuration
- Documentation for FFmpeg setup
- Fallback error handling
- Binary path existence checks

---

## Code Locations

### Main Audio Download Implementation
**File**: `app/Http/Controllers/Platform/VideoController.php`  
**Method**: `downloadAudio()` (lines 256-379)  
**Key Lines**: 310-315 (FFmpeg initialization)

### Alternative FFmpeg Usage
**File**: `app/Services/Api/VideoService.php`  
**Method**: `getVideoDuration()` (lines 9-24)  
**Status**: Uses shell_exec directly (less reliable)

### Docker Setup
**File**: `Dockerfile`  
**Line**: 6 (FFmpeg installation)  
**Status**: Already correct

### Package Dependency
**File**: `composer.json`  
**Line**: 14  
**Package**: `php-ffmpeg/php-ffmpeg: ^1.3`

---

## Testing Workflow

### 1. Verify Local Installation
```bash
which ffmpeg
which ffprobe
ffmpeg -version | head -1
```

### 2. Update Configuration
Edit `.env` and add FFmpeg paths

### 3. Test Audio Download
- Open any video page
- Click Download button
- Select "Audio Only (MP3)"
- Should download MP3 file

### 4. Verify in Logs
```bash
tail -f storage/logs/laravel.log
# Should NOT show FFmpeg errors
```

### 5. Check Resource Usage
```bash
ls -la storage/app/temp/
# Should be empty (files cleaned up after conversion)
```

---

## Environment Checklist

### macOS Development
- [ ] FFmpeg installed via Homebrew
- [ ] FFMPEG_BINARIES set to `/opt/homebrew/bin/ffmpeg`
- [ ] FFPROBE_BINARIES set to `/opt/homebrew/bin/ffprobe`
- [ ] Verified with `which ffmpeg`
- [ ] Audio download tested

### Docker
- [ ] Dockerfile installs FFmpeg (line 6)
- [ ] Docker build completed
- [ ] Environment variables set in .env
- [ ] Container tested with audio download

### Coolify
- [ ] SSH to Coolify host and run `sudo apt install ffmpeg`
- [ ] Set environment variables in Coolify dashboard
- [ ] Application redeployed
- [ ] Audio download tested

### Linux Server
- [ ] Run `sudo apt install ffmpeg`
- [ ] Set environment variables in .env
- [ ] PHP-FPM service restarted
- [ ] Audio download tested

---

## Performance Considerations

### Memory Usage
- Large video downloads require significant RAM
- Current Docker limit: 2GB (set in Dockerfile)
- Monitor with: `docker stats`

### Processing Time
- Timeout set to 3600 seconds (1 hour)
- For very large files, may need increase
- Configure in VideoController.php:313

### Thread Configuration
- Current setting: 12 threads
- Adjust based on server CPU cores
- Configure in VideoController.php:314

### Temporary File Storage
- Files stored in `storage/app/temp/`
- Should be cleaned up automatically
- Recommend monitoring with cron job

---

## Security Notes

### File Permissions
Ensure FFmpeg binary is executable:
```bash
ls -l /usr/bin/ffmpeg
chmod +x /usr/bin/ffmpeg  # If needed
```

### Temporary Files
Application cleans up temp files after use (lines 351-352).
Consider adding periodic cleanup cron job for orphaned files.

### Input Validation
Video URLs validated before processing (already implemented).

### Execution Context
FFmpeg runs with same permissions as PHP-FPM user.
Ensure user has execute permissions on FFmpeg binary.

---

## Common Issues & Solutions

| Issue | Cause | Solution |
|-------|-------|----------|
| 500 Error | FFmpeg binary not found | Set FFMPEG_BINARIES in .env |
| "Unable to locate ffprobe" | FFprobe path wrong | Verify path with `which ffprobe` |
| MP3 not created | Codec not available | Ensure FFmpeg built with libmp3lame |
| Permission denied | Binary not executable | Run `chmod +x /path/to/ffmpeg` |
| Timeout error | File too large | Increase timeout in VideoController |
| Temp files accumulate | Error during conversion | Add cleanup cron job |

---

## Implementation Roadmap

### Phase 1 (Immediate - 30 minutes)
1. Add FFMPEG_BINARIES to .env
2. Add FFPROBE_BINARIES to .env
3. Test audio download
4. Verify it works

### Phase 2 (Short-term - 1 hour)
1. Update .env.example with FFmpeg variables
2. Add documentation to CLAUDE.md
3. Create deployment guide (Coolify specific)

### Phase 3 (Medium-term - 2-3 hours)
1. Create config/ffmpeg.php for centralized config
2. Add binary existence checks in controller
3. Improve error messages
4. Add comprehensive logging

### Phase 4 (Long-term - Future)
1. Implement async conversion (queue jobs)
2. Add caching for frequently converted videos
3. Implement bandwidth limiting for downloads
4. Add format conversion for unsupported codecs

---

## Related Documentation

### Existing Project Docs
- `WATCH_PAGE_BUTTONS_COMPLETE.md` - Contains partial FFmpeg info
- `COOLIFY_FIREBASE_SETUP.md` - Coolify deployment guide
- `Dockerfile` - Docker configuration
- `CLAUDE.md` - Project overview

### External References
- FFmpeg Documentation: https://ffmpeg.org/documentation.html
- PHP-FFmpeg GitHub: https://github.com/PHP-FFmpeg/PHP-FFmpeg
- Laravel Documentation: https://laravel.com/docs

---

## Questions & Answers

### Q: Does this affect production?
A: Yes, audio download feature won't work until FFmpeg paths configured.

### Q: Do I need to reinstall anything?
A: No, just update .env with correct binary paths.

### Q: Will this affect video uploads?
A: No, uploads use different mechanism (S3 direct).

### Q: What about downloads on iOS/Android?
A: This is backend code, affects web downloads only.

### Q: Can I disable audio downloads?
A: Yes, comment out the audio conversion code in VideoController.

### Q: What's the performance impact?
A: ~5-10 minutes per 1-hour video on standard server (MP3 encoding).

### Q: How much disk space needed?
A: Temp files deleted after use, final MP3 stored on S3.

---

## Support & Troubleshooting

### Getting Help
1. Read FFMPEG_INVESTIGATION_REPORT.md section "Root Causes"
2. Check error message in "Error Message Mapping" table
3. Follow troubleshooting steps in FFMPEG_DEPLOYMENT_CONFIG.md
4. Check application logs: `tail -f storage/logs/laravel.log`

### Debugging FFmpeg
```bash
# Test FFmpeg directly
ffmpeg -i /path/to/video.mp4 -acodec libmp3lame /tmp/test.mp3

# Check codec availability
ffmpeg -codecs | grep libmp3lame

# Monitor process
watch -n 1 'ps aux | grep ffmpeg'
```

### Getting Detailed Logs
```bash
# Clear cache first
php artisan cache:clear
php artisan config:clear

# Enable debug mode in .env
APP_DEBUG=true

# Try audio download again
# Check logs
tail -f storage/logs/laravel.log | grep -i ffmpeg
```

---

## Document Maintenance

**Last Updated**: 2025-11-03  
**Next Review**: When FFmpeg version updated or Dockerfile changes  
**Maintainer**: Development Team

---

## Summary

You have 3 main documents to help fix this issue:

1. **Quick Fix** (5 min read) - Just fix it
2. **Investigation Report** (15-20 min read) - Understand it
3. **Deployment Config** (10-15 min read) - Deploy it correctly

Start with the Quick Fix guide, then refer to Investigation Report for deep understanding, and use Deployment Config for your specific environment setup.

