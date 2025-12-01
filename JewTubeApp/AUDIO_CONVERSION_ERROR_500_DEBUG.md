# Audio Conversion Error 500 - Debugging Guide

**Date:** November 10, 2025
**Error:** `Exception: Error del servidor: 500`
**Status:** 🔧 DEBUGGING IN PROGRESS

---

## 🐛 Error Summary

**What Happened:**
- User clicked "Download Audio"
- Orange conversion progress appeared
- Server returned HTTP 500 error
- Conversion failed

**Stack Trace:**
```
E/flutter: [ERROR:flutter/runtime/dart_vm_initializer.cc(40)] Unhandled Exception:
Exception: Error al convertir el video: Exception: Error del servidor: 500

#0 VideoService.convertVideoToMp3 (video_service.dart:212)
#1 PlayerController.convertVideoToAudio (player_controller.dart:240)
#2 _VideoPlayScreenState.onAudioDownload (video_play_screen.dart:942)
```

---

## 🔍 Root Cause Analysis

### Server Error 500 Possible Causes

The Cloud Run converter service (`https://converttomp3-hxzy4xkzyq-uc.a.run.app`) is failing during processing.

**Potential Issues:**

1. **Video URL Invalid** (Most Likely)
   - CloudFront URL might be expired or malformed
   - Video doesn't exist at the URL
   - Network/firewall blocking the download

2. **FFmpeg Conversion Failure**
   - Video format not supported
   - Corrupted video file
   - FFmpeg binary issues

3. **S3 Upload Failure**
   - AWS credentials invalid (hardcoded in function)
   - S3 bucket permissions
   - S3 bucket doesn't exist

4. **Firestore Update Failure**
   - Video document doesn't exist in Firestore
   - Insufficient permissions
   - Collection name mismatch

---

## ✅ Fixes Applied

### 1. **Enhanced Server Error Handling**
**File:** `Converter server/functions/index.js`

**Changes:**
- Added detailed logging at each step
- Added timeout to video download (60s)
- Better error messages in console logs
- Return JSON error details to client

**New Response Format:**
```json
{
  "error": "Conversion failed",
  "details": "Actual error message here",
  "videoID": "abc123",
  "channelID": "def456"
}
```

### 2. **Enhanced Client Error Parsing**
**File:** `lib/core/services/courses/video_service.dart`

**Changes:**
- Parse server JSON error response
- Extract detailed error messages
- Added debug logging for all parameters
- Shows actual server error instead of generic "500"

**Debug Logs Added:**
```dart
print('====== AUDIO CONVERSION DEBUG ======');
print('Video URL: $videoURL');
print('Video ID: $videoID');
print('Channel ID: $channelID');
print('Converter endpoint: $uri');
print('Response status: ${response.statusCode}');
print('Response body: ${response.body}');
```

---

## 🧪 Testing Instructions

### Step 1: Check Logs
```bash
adb logcat | grep -E "AUDIO CONVERSION|VideoService|convertVideoToMp3"
```

### Step 2: Try Audio Download
1. Open app
2. Navigate to any video
3. Tap download → "Download Audio"
4. Watch the logcat output

### Step 3: Look for These Debug Messages
```
====== AUDIO CONVERSION DEBUG ======
Video URL: https://dpaskz9rj5m2w.cloudfront.net/...
Video ID: abc123
Channel ID: def456
Converter endpoint: https://converttomp3-hxzy4xkzyq-uc.a.run.app?url=...
Sending request to converter...
Response status: 500
Response body: {...}
```

---

## 📊 Expected Debug Output

### Successful Conversion:
```
====== AUDIO CONVERSION DEBUG ======
Video URL: https://dpaskz9rj5m2w.cloudfront.net/channel123/videos/video456.mp4
Video ID: video456
Channel ID: channel123
Converter endpoint: https://converttomp3-hxzy4xkzyq-uc.a.run.app?url=...&videoID=...&channelID=...
Sending request to converter...
Response status: 200
Response body: {"audioURL":"https://dpaskz9rj5m2w.cloudfront.net/channel123/audios/video456.mp3"}
```

### Failed Conversion (with new error details):
```
====== AUDIO CONVERSION DEBUG ======
Video URL: https://dpaskz9rj5m2w.cloudfront.net/channel123/videos/video456.mp4
Video ID: video456
Channel ID: channel123
Converter endpoint: https://converttomp3-hxzy4xkzyq-uc.a.run.app?url=...
Sending request to converter...
Response status: 500
Response body: {"error":"Conversion failed","details":"FFmpeg error: Cannot process video format","videoID":"video456","channelID":"channel123"}
Exception: Server error: FFmpeg error: Cannot process video format
```

---

## 🔧 Troubleshooting Steps

### Issue 1: "Video URL not accessible"

**Cause:** CloudFront URL invalid or video doesn't exist

**Fix:**
1. Check if video URL is valid in browser
2. Verify video exists in S3 bucket
3. Check CloudFront distribution status

### Issue 2: "FFmpeg cannot process video"

**Cause:** Video format not supported or corrupted

**Fix:**
1. Check video format (should be MP4/H.264)
2. Try re-uploading the video
3. Use different video for testing

### Issue 3: "S3 upload failed"

**Cause:** AWS credentials or permissions

**Fix:**
1. Verify AWS credentials in Cloud Function
2. Check S3 bucket exists: `video-origin-cdn`
3. Verify S3 permissions

### Issue 4: "Firestore update failed"

**Cause:** Video document doesn't exist

**Fix:**
1. Verify video exists in Firestore `all_videos` collection
2. Check video ID matches exactly
3. Verify Firestore permissions

---

## 🚨 Known Limitations

### Current Implementation:
- ❌ Server logs not accessible from client
- ❌ No retry mechanism on failure
- ❌ Generic error UI (just shows "Failed")

### Needed Improvements:
- ✅ **DONE:** Better error parsing
- ✅ **DONE:** Debug logging added
- 🔲 **TODO:** Deploy updated Cloud Function
- 🔲 **TODO:** Add retry mechanism
- 🔲 **TODO:** Better error UI with specific messages

---

## 📝 Next Steps

### Immediate (Now):
1. ✅ Enhanced error handling in client
2. ✅ Added debug logging
3. ✅ Built and installed APK
4. 🔄 **Test conversion and check logs**
5. 🔄 **Identify exact failure point**

### Short-term (After diagnosis):
1. Deploy updated Cloud Function (needs access to GCP)
2. Fix specific issue based on logs
3. Add retry mechanism
4. Improve error UI

### Long-term:
1. Structured logging with Cloud Logging
2. Error monitoring/alerting
3. Progress tracking from server
4. Graceful degradation

---

## 🎯 How to Use This Debug Info

### Run the app and try audio download:
```bash
# Terminal 1: Watch logs
adb logcat | grep -E "AUDIO CONVERSION|VideoService|Error"

# Terminal 2: Run app
# (App should already be installed)

# Then:
# 1. Navigate to a video
# 2. Tap download → "Download Audio"
# 3. Watch Terminal 1 for debug output
```

### What to Look For:
1. **Video URL** - Is it a valid CloudFront URL?
2. **Response status** - Still 500 or different?
3. **Response body** - What's the actual error message?
4. **At which step does it fail?** - Download? Convert? Upload? Firestore?

---

## 📚 Related Files

**Modified Files:**
1. `Converter server/functions/index.js` - Enhanced server logging
2. `lib/core/services/courses/video_service.dart` - Enhanced client logging & error parsing

**Related Documentation:**
- `AUDIO_CONVERSION_PROGRESS_COMPLETE.md` - Main implementation doc
- `AUDIO_CONVERSION_QUICK_REFERENCE.md` - Quick reference
- `AUDIO_CONVERSION_FEATURE_SUMMARY.md` - Feature overview

---

## ✅ Summary

**Problem:**
- ❌ Audio conversion failing with HTTP 500
- ❌ No detailed error information
- ❌ Can't diagnose the actual issue

**Solution Applied:**
- ✅ Enhanced server error logging (in index.js)
- ✅ Enhanced client error parsing
- ✅ Added comprehensive debug logs
- ✅ Built and installed updated APK

**Current Status:**
- 🔄 **Ready for testing with debug logs**
- 📊 **Debug output will reveal exact failure point**
- 🔧 **Can fix specific issue once identified**

---

**Next Action:**
**Try audio conversion again and check the debug logs to identify the exact error!**

Then we can apply a targeted fix based on the actual failure point.
