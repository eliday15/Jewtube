# FFmpeg/FFprobe Investigation Report

**Date**: 2025-11-03  
**Issue**: Unable to load ffprobe and 500 when downloading audio  
**Status**: Comprehensive investigation completed

---

## Executive Summary

The audio download feature in JewTubePanel depends on FFmpeg and FFprobe binaries to convert video files to MP3. The system experiences a 500 error because:

1. **Missing environment variables** for binary paths
2. **Incorrect binary path assumptions** (hardcoded to `/usr/bin/`)
3. **Missing FFmpeg installation** in production environments (Docker/Coolify)
4. **No fallback mechanisms** or error recovery

---

## Current Implementation

### 1. Audio Download Flow

**Controller**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Http/Controllers/Platform/VideoController.php`

**Method**: `downloadAudio()` (lines 256-379)

**Process**:
```
1. User clicks "Audio Only (MP3)" button
   ↓
2. Check if audio_url cached in database
   ↓
3. Download video from CloudFront S3
   ↓
4. Create temp storage directory
   ↓
5. Initialize FFMpeg with binary paths (CRITICAL STEP)
   ↓
6. Convert video to MP3 (192 kbps, libmp3lame codec)
   ↓
7. Upload MP3 to S3
   ↓
8. Save audio_url to database
   ↓
9. Return audio URL to frontend
```

### 2. FFMpeg Initialization (VideoController.php:310-315)

```php
$ffmpeg = \FFMpeg\FFMpeg::create([
    'ffmpeg.binaries'  => env('FFMPEG_BINARIES', '/usr/bin/ffmpeg'),
    'ffprobe.binaries' => env('FFPROBE_BINARIES', '/usr/bin/ffprobe'),
    'timeout'          => 3600,
    'ffmpeg.threads'   => 12,
]);
```

**Key Points**:
- Uses environment variables `FFMPEG_BINARIES` and `FFPROBE_BINARIES`
- Defaults to `/usr/bin/ffmpeg` and `/usr/bin/ffprobe` if not set
- 3600-second timeout (1 hour)
- 12 threads for multi-threaded processing

### 3. FFmpeg Package Dependency

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/composer.json`

```json
"php-ffmpeg/php-ffmpeg": "^1.3"
```

- **Package**: `php-ffmpeg/php-ffmpeg`
- **Version**: ^1.3 (1.3.x, compatible with up to 1.99)
- **Type**: PHP wrapper around system FFmpeg binaries
- **Status**: Installed in vendor/php-ffmpeg/php-ffmpeg/

---

## Environment Configuration Issues

### 1. Missing Environment Variables

**Current .env Status**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/.env`

**Missing**:
```
FFMPEG_BINARIES=
FFPROBE_BINARIES=
```

**Impact**: System falls back to hardcoded `/usr/bin/` paths, which may not exist

### 2. .env.example Missing Variables

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/.env.example`

Does not include FFmpeg binary path configuration.

**Action Needed**: Add FFmpeg variables to both files

---

## System Availability Analysis

### Local Development Environment
✅ **FFmpeg installed**: `/opt/homebrew/bin/ffmpeg`  
✅ **FFprobe installed**: `/opt/homebrew/bin/ffprobe`  
✅ **Version**: 7.1.1 (fully featured with MP3 codec support)  
✅ **Codec support**: libmp3lame for MP3 encoding  

**Issue**: Binary path differs from default `/usr/bin/` assumption

### Production Environment (Docker)

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/Dockerfile`

**Line 6**: FFmpeg is installed in Docker
```dockerfile
RUN apt update && apt install -y \
    curl unzip git libicu-dev libzip-dev libpng-dev libjpeg-dev libfreetype6-dev libssl-dev tzdata \
    ffmpeg python3 python3-pip \
    ...
```

**Expected Path**: `/usr/bin/ffmpeg` and `/usr/bin/ffprobe`  
**Status**: Should be available in Docker container

### Coolify/Cloud Deployment

**Documentation**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/COOLIFY_FIREBASE_SETUP.md`

**Issue**: No FFmpeg configuration documented for Coolify deployments

---

## Root Causes of 500 Error

### 1. FFMpeg Exception Not Being Caught Properly

**Code Location**: VideoController.php:308-334

```php
try {
    $ffmpeg = \FFMpeg\FFMpeg::create([...]);
    $videoObj = $ffmpeg->open($tempVideoPath);
    $format = new \FFMpeg\Format\Audio\Mp3();
    $videoObj->save($format, $tempAudioPath);
} catch (\Exception $e) {
    \Log::error('FFMpeg conversion failed: ' . $e->getMessage());
    return response()->json([
        'success' => false,
        'message' => 'Failed to convert video to audio: ' . $e->getMessage()
    ], 500);
}
```

**Problem**: If FFprobe fails to initialize, exception caught but returns 500 instead of meaningful error

### 2. FFprobe Binary Not Found

When php-ffmpeg tries to execute FFprobe at initialization, it fails if:
- Binary path is incorrect
- Binary doesn't exist at specified path
- Binary is not executable
- User doesn't have permission to execute

**Typical Error Message**:
```
FFprobe failed to load: Unable to locate ffprobe
```

### 3. Environment Variable Not Set

Default path `/usr/bin/ffprobe` may not exist:
- On macOS with Homebrew: `/opt/homebrew/bin/ffprobe`
- On different Linux distros: Various paths
- In Docker: Should exist if installed
- In Coolify: Environment variable must be set

---

## Current Code Analysis

### VideoService.php (Alternative Implementation)

**File**: `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/app/Services/Api/VideoService.php`

```php
public function getVideoDuration($filePath)
{
    $command = "ffmpeg -i $filePath 2>&1 | grep Duration | awk '{print $2}' | tr -d ,";
    $durationOutput = shell_exec($command);
    // ... processing
}
```

**Issues**:
- Uses `shell_exec()` directly without binary path
- No error handling
- SQL injection risk in filePath
- No PATH environment variable setup

---

## Deployment-Specific Issues

### 1. Docker Deployment
**Status**: Should work (FFmpeg installed in Dockerfile line 6)  
**Issue**: No environment variables configured  
**Solution**: Add FFMPEG_BINARIES and FFPROBE_BINARIES to Docker .env

### 2. Coolify Deployment
**Status**: Unknown if FFmpeg is installed  
**Issue**: No documentation on FFmpeg setup  
**Solution**: Ensure FFmpeg package is installed; set environment variables

### 3. Unit-Php8.3 Base Image (Used in Docker)
**Image**: `unit:1.34.1-php8.3`  
**FFmpeg**: Installed via apt (line 6)  
**Expected Path**: `/usr/bin/ffmpeg`, `/usr/bin/ffprobe`  
**Status**: Should be available

---

## Required Dependencies

### PHP-FFmpeg (^1.3)
- PHP wrapper for system FFmpeg
- Already installed in composer.json
- Works as intermediary to system binaries

### System-Level Dependencies
1. **ffmpeg** - Video conversion tool
2. **ffprobe** - Media information tool
3. **libmp3lame** - MP3 encoding library (part of ffmpeg)

### Verification Commands
```bash
# Check if binaries exist
which ffmpeg
which ffprobe

# Check version
ffmpeg -version
ffprobe -version

# Test FFmpeg functionality
ffmpeg -i input.mp4 -acodec libmp3lame output.mp3
```

---

## Recommended Solutions

### 1. Immediate Fix: Add Environment Variables

**For Local Development (.env)**:
```bash
FFMPEG_BINARIES=/opt/homebrew/bin/ffmpeg
FFPROBE_BINARIES=/opt/homebrew/bin/ffprobe
```

**For Docker (.env)**:
```bash
FFMPEG_BINARIES=/usr/bin/ffmpeg
FFPROBE_BINARIES=/usr/bin/ffprobe
```

**For Coolify**: Set via Coolify dashboard environment variables panel

### 2. Update .env.example

Add to `/Users/ech/Documents/Programacion/Jewtube/JewTubePanel/.env.example`:
```bash
# FFmpeg binary paths for audio conversion
FFMPEG_BINARIES=/usr/bin/ffmpeg
FFPROBE_BINARIES=/usr/bin/ffprobe
```

### 3. Add Better Error Handling

Enhance VideoController.php to:
1. Check if binaries exist before initialization
2. Provide detailed error messages
3. Log full FFmpeg output
4. Implement fallback mechanisms

### 4. Add Documentation

Create deployment-specific guides:
- Docker FFmpeg setup
- Coolify FFmpeg configuration
- Troubleshooting FFmpeg errors

### 5. Alternative: Use Environment-Aware Configuration

Create `config/ffmpeg.php`:
```php
return [
    'binaries' => [
        'ffmpeg'  => env('FFMPEG_BINARIES', '/usr/bin/ffmpeg'),
        'ffprobe' => env('FFPROBE_BINARIES', '/usr/bin/ffprobe'),
    ],
    'timeout'   => 3600,
    'threads'   => 12,
];
```

Then use in controller:
```php
$ffmpeg = \FFMpeg\FFMpeg::create(config('ffmpeg.binaries'));
```

---

## Testing Checklist

### Local Development
- [ ] Verify FFmpeg installed: `which ffmpeg`
- [ ] Verify FFprobe installed: `which ffprobe`
- [ ] Test with default paths
- [ ] Test with custom paths via .env
- [ ] Verify audio download works end-to-end
- [ ] Check temp file cleanup

### Docker Testing
- [ ] Build Docker image
- [ ] Verify FFmpeg installed in container
- [ ] Set environment variables
- [ ] Test audio download
- [ ] Monitor temp file usage
- [ ] Check S3 upload works

### Coolify Testing
- [ ] Verify FFmpeg in host system
- [ ] Set environment variables in Coolify
- [ ] Test audio download
- [ ] Monitor for temporary file accumulation
- [ ] Verify S3 upload succeeds

---

## Important Notes

### Temporary File Management
- Temp files created in `storage/app/temp/`
- Should be cleaned up after use (lines 351-352)
- Risk: If errors occur mid-process, files may persist
- **Recommendation**: Add periodic cleanup cron job

### Memory Considerations
- Large video downloads consume memory
- 3600-second timeout may not be enough for very large files
- Monitor server resources during audio conversion

### S3 Upload Fallback
- If S3 upload fails, temp files still cleaned
- But audio_url not saved to database
- User gets "Failed to upload audio to storage" error

---

## File Locations Summary

| Component | Path | Status |
|-----------|------|--------|
| Audio Controller | `app/Http/Controllers/Platform/VideoController.php:256-379` | Active |
| Video Service | `app/Services/Api/VideoService.php` | Uses shell_exec (risky) |
| Composer Config | `composer.json:14` | php-ffmpeg v1.3 |
| .env Example | `.env.example` | Missing FFmpeg vars |
| .env (Local) | `.env` | Missing FFmpeg vars |
| Dockerfile | `Dockerfile:6` | FFmpeg installed |
| Documentation | `WATCH_PAGE_BUTTONS_COMPLETE.md:146-150` | Partial info |

---

## Error Message Mapping

| Error Message | Likely Cause | Solution |
|---------------|-------------|----------|
| "Unable to locate ffprobe" | Binary path wrong or not installed | Set FFPROBE_BINARIES or install FFmpeg |
| "Failed to convert video to audio: ..." | FFmpeg command failed | Check FFmpeg version, codec support |
| "Failed to download video file" | CloudFront URL invalid or network issue | Verify S3 video URL accessible |
| "Failed to upload audio to storage" | S3 upload failed | Check AWS credentials, bucket permissions |
| 500 Internal Server Error | General exception not caught properly | Check server logs, validate all configs |

---

## Implementation Priority

### Phase 1 (Immediate - Fixes the 500 error)
1. Add FFMPEG_BINARIES and FFPROBE_BINARIES to .env and .env.example
2. Update .env with correct paths for local environment
3. Document Docker environment variables

### Phase 2 (Short-term - Better error handling)
1. Add binary existence checks before initialization
2. Improve error messages with actual FFmpeg output
3. Add logging for debugging

### Phase 3 (Medium-term - Robustness)
1. Create config/ffmpeg.php for centralized config
2. Add temp file cleanup cron job
3. Implement video size checks before conversion
4. Add memory limit warnings

### Phase 4 (Long-term - Optimization)
1. Consider async conversion (queue jobs)
2. Cache more aggressively
3. Add format conversion for unsupported codecs
4. Implement bandwidth limiting for downloads

---

## Conclusion

The 500 error when downloading audio is caused by missing or incorrect FFmpeg/FFprobe binary paths. The application has the right dependencies installed (php-ffmpeg ^1.3) and the Docker environment should have FFmpeg available, but the configuration variables are not being set properly.

**Quick Fix**: Add FFmpeg binary paths to .env files and ensure they match your deployment environment.

**Proper Fix**: Implement environment-aware configuration with proper error handling and documentation.

