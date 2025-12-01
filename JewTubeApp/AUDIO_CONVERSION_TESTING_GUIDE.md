# Audio Conversion Testing Guide - Laravel Migration

**Version:** 1.0 (November 10, 2025)
**APK Status:** ✅ Installed on device
**Endpoint:** Laravel V1 API

---

## 🎯 Quick Test Steps

### 1. Open App and Login
- Launch JewTube app on device/emulator
- Login with Firebase credentials
- Ensure you're authenticated

### 2. Navigate to Video with Audio Support
- Go to any video that supports audio conversion
- Look for videos from TorahAnytime (lectures/shiurim)
- Or any video marked as audio-compatible

### 3. Trigger Audio Conversion
- Tap the "Download Audio" or "Convert to Audio" button
- Watch for progress indicator showing:
  - **10%** - "Sending Request" (orange)
  - **50%** - "Converting" (orange)
  - **100%** - "Complete" (green)

### 4. Monitor Logs

**Flutter App Logs (Logcat):**
```bash
adb logcat | grep -E "(AUDIO|CONVERSION|video_service)"
```

**Look for:**
```
I/flutter: ====== AUDIO CONVERSION DEBUG ======
I/flutter: Video URL: https://...
I/flutter: Video ID: abc123
I/flutter: Converter endpoint: https://mercadoprotest.bluemango.com.mx/api/v1/videos/abc123/download-audio
I/flutter: Firebase auth token retrieved: eyJhbGciOiJSUzI1NiI...
I/flutter: Sending request to converter...
I/flutter: Response status: 200
I/flutter: Audio URL received: https://cdn.example.com/channel/audios/video.mp3
I/flutter: Cached: false
```

**Laravel Server Logs:**
```bash
cd /Users/ech/Documents/Programacion/Jewtube/JewTubePanel
tail -f storage/logs/laravel.log
```

**Look for:**
```
[2025-11-10 ...] local.INFO: API Request: POST /api/v1/videos/{id}/download-audio
[2025-11-10 ...] local.INFO: Authenticated user: {firebaseUid}
[2025-11-10 ...] local.INFO: Starting audio conversion for video: {videoId}
[2025-11-10 ...] local.INFO: Cache check: audio_url not found
[2025-11-10 ...] local.INFO: Downloading video from CloudFront
[2025-11-10 ...] local.INFO: Video downloaded: 45.3 MB
[2025-11-10 ...] local.INFO: Converting to MP3 with FFmpeg
[2025-11-10 ...] local.INFO: Conversion complete: 12.1 MB
[2025-11-10 ...] local.INFO: Uploading to S3: channel123/audios/video456.mp3
[2025-11-10 ...] local.INFO: S3 upload complete
[2025-11-10 ...] local.INFO: Database updated with audio_url
[2025-11-10 ...] local.INFO: Returning audio URL to client
```

---

## ✅ Success Indicators

### App UI Shows:
- ✅ Progress bar animates from 10% → 50% → 100%
- ✅ Button changes to "Play Audio" or "Download Audio"
- ✅ Audio player controls appear
- ✅ Audio plays successfully

### Logs Show:
- ✅ Firebase token retrieved
- ✅ HTTP 200 response from Laravel
- ✅ `audioUrl` field in response
- ✅ S3 upload successful
- ✅ Database updated

### Second Attempt (Cache Test):
- ✅ Progress jumps directly to 100%
- ✅ Response shows `"cached": true`
- ✅ No FFmpeg conversion in logs
- ✅ Instant audio playback

---

## ❌ Error Scenarios to Test

### 1. No Internet Connection
**Expected:**
- Error message: "No internet connection"
- Progress resets to 0%
- Button returns to "Convert to Audio"

### 2. Invalid Video URL
**Expected:**
- Laravel returns 404 or 400
- Error message: "Video not found"
- Logs show: `Video not found: {videoId}`

### 3. FFmpeg Failure
**Expected:**
- Laravel returns 500
- Error message: "Audio conversion failed"
- Logs show: `FFmpeg error: ...`

### 4. S3 Upload Failure
**Expected:**
- Laravel returns 500
- Error message: "Upload failed"
- Logs show: `S3 upload error: ...`

### 5. Unauthorized (No Firebase Token)
**Expected:**
- Laravel returns 401
- Error message: "Authentication required"
- Logs show: `Unauthenticated`

---

## 🔍 Debugging Common Issues

### Issue: Progress Stays at 10%

**Possible Causes:**
1. Laravel server not accessible from device network
2. Firebase token invalid/expired
3. Network timeout

**Debugging:**
```bash
# Test server accessibility from device
adb shell curl -I https://mercadoprotest.bluemango.com.mx

# Check Firebase token expiry
# Look for "Firebase auth token retrieved" in logcat
# Token should not be empty or show error
```

### Issue: 401 Unauthorized

**Possible Causes:**
1. Firebase token expired
2. Token not sent in header
3. Middleware rejecting token

**Debugging:**
```bash
# Check Laravel logs for auth error
tail -f storage/logs/laravel.log | grep -i "auth"

# Verify token is sent
# Look in logcat for "Authorization: Bearer ..."
```

### Issue: 500 Server Error

**Possible Causes:**
1. FFmpeg not installed on server
2. Video download failed
3. S3 credentials invalid
4. Insufficient memory/disk space

**Debugging:**
```bash
# Test FFmpeg on server
ssh your-server
ffmpeg -version

# Check disk space
df -h

# Test S3 credentials
php artisan tinker
>>> $s3 = new \App\Services\Api\S3Service();
>>> $s3->uploadFile('test', 'test/test.txt', 'text/plain');
```

### Issue: Audio Doesn't Play

**Possible Causes:**
1. S3 URL not accessible
2. CloudFront distribution issue
3. Audio file corrupted

**Debugging:**
```bash
# Test S3 URL directly
curl -I "https://cdn.example.com/channel/audios/video.mp3"

# Download and verify audio file
curl -o test.mp3 "https://cdn.example.com/channel/audios/video.mp3"
ffprobe test.mp3
```

---

## 📊 Performance Benchmarks

**Expected Conversion Times** (on Laravel server):

| Video Size | Download Time | Conversion Time | S3 Upload Time | Total Time |
|------------|---------------|-----------------|----------------|------------|
| 10 MB      | ~5 seconds    | ~3 seconds      | ~2 seconds     | ~10 sec    |
| 50 MB      | ~20 seconds   | ~10 seconds     | ~5 seconds     | ~35 sec    |
| 100 MB     | ~40 seconds   | ~20 seconds     | ~10 seconds    | ~70 sec    |
| 500 MB     | ~3 minutes    | ~1.5 minutes    | ~30 seconds    | ~5 min     |

**Note:** Times vary based on:
- Server CPU speed
- Network bandwidth
- Video quality/codec
- S3 region proximity

---

## 🎯 Test Cases Checklist

- [ ] **First-time conversion** (cache miss)
  - [ ] Progress shows 10% → 50% → 100%
  - [ ] Takes expected time for video size
  - [ ] Audio plays successfully
  - [ ] Database updated with audio_url

- [ ] **Second conversion** (cache hit)
  - [ ] Progress jumps to 100% immediately
  - [ ] Response shows `"cached": true`
  - [ ] No FFmpeg logs
  - [ ] Audio URL returned instantly

- [ ] **Large video (>100MB)**
  - [ ] Doesn't timeout
  - [ ] Progress updates correctly
  - [ ] Memory doesn't spike on server
  - [ ] Conversion completes

- [ ] **Network interruption**
  - [ ] Shows proper error message
  - [ ] Doesn't crash app
  - [ ] Allows retry

- [ ] **Invalid video ID**
  - [ ] Returns 404 from Laravel
  - [ ] Shows "Video not found"
  - [ ] Logs error properly

- [ ] **Concurrent conversions**
  - [ ] Multiple users can convert simultaneously
  - [ ] No race conditions
  - [ ] Each gets correct audio URL

- [ ] **Authentication edge cases**
  - [ ] Token refresh works
  - [ ] Logout/login maintains functionality
  - [ ] Expired token handled gracefully

---

## 🚀 Load Testing (Optional)

### Test Multiple Conversions
```bash
# Simulate 10 concurrent conversion requests
for i in {1..10}; do
  curl -X POST \
    -H "Authorization: Bearer YOUR_FIREBASE_TOKEN" \
    -H "Content-Type: application/json" \
    "https://mercadoprotest.bluemango.com.mx/api/v1/videos/VIDEO_ID_${i}/download-audio" &
done
```

**Monitor:**
- Server CPU usage: `top`
- Memory usage: `free -m`
- Laravel logs: `tail -f storage/logs/laravel.log`
- Response times

---

## 📞 Reporting Issues

If you encounter errors, collect:

1. **Flutter Logs:**
   ```bash
   adb logcat -d > flutter_logs.txt
   ```

2. **Laravel Logs:**
   ```bash
   tail -n 1000 storage/logs/laravel.log > laravel_logs.txt
   ```

3. **Network Trace (optional):**
   - Use Charles Proxy or similar
   - Capture full request/response

4. **Screenshots:**
   - Error messages
   - Progress bar stuck state
   - Any UI anomalies

5. **System Info:**
   - Device model
   - Android version
   - Network type (WiFi/4G)
   - Server CPU/memory at time of error

---

## ✅ Sign-Off Criteria

Migration is considered successful when:

1. ✅ At least 5 successful audio conversions
2. ✅ Cache hit works on second attempt
3. ✅ No 500 errors from Laravel
4. ✅ No app crashes during conversion
5. ✅ Progress indicators work correctly
6. ✅ Audio plays after conversion
7. ✅ Large videos (>100MB) complete
8. ✅ Error handling works for edge cases

---

## 🎉 Ready to Test!

**App Status:** Installed on device (emulator-5554)
**Laravel Endpoint:** https://mercadoprotest.bluemango.com.mx/api/v1/videos/{id}/download-audio
**Authentication:** Firebase Bearer token (automatic)

**Start testing by:**
1. Opening the app
2. Navigating to a video
3. Tapping "Convert to Audio" or "Download Audio"
4. Watching the progress bar and checking logs

**Good luck! 🚀**
