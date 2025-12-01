# Audio Conversion Server Error - Diagnosis & Fix

**Date:** November 10, 2025
**Issue:** Audio conversion stays at 10% then fails with "Internal Server Error"
**Status:** 🔍 DIAGNOSING

---

## 🐛 Problem Summary

### **Reported Issues:**

1. **Progress Issue:**
   - Audio conversion progress shows 10%
   - Then immediately shows "fully converted" (jumps to completion)
   - Actually fails with server error

2. **Server Error:**
   ```
   Exception: Error al convertir el video: Exception: Server error: Internal Server Error
   ```

3. **Stack Trace:**
   - Error originates in `VideoService.convertVideoToMp3` (line 239)
   - Called from `PlayerController.convertVideoToAudio` (line 240)
   - Triggered by user tapping "Download Audio"

---

## 🔍 Root Cause Analysis

### **Progress Tracking Behavior:**

Looking at `video_service.dart:171-216`:

```dart
Future<String> convertVideoToMp3(...) async {
  try {
    // Progress: 0% - Starting
    onConversionProgress?.call(videoID, 0, 'starting');

    // Progress: 10% - Request sent
    onConversionProgress?.call(videoID, 10, 'sending_request');

    final response = await http.get(uri).timeout(Duration(minutes: 5));

    // Progress: 50% - Only if response is 200 ❌
    onConversionProgress?.call(videoID, 50, 'converting');

    if (response.statusCode == 200) {
      // Progress: 100% - Complete
      onConversionProgress?.call(videoID, 100, 'complete');
      return audioURL;
    } else {
      // ERROR: No progress update before throwing
      throw Exception('Server error: ...');
    }
  }
}
```

**Problem:** The `50%` progress update happens AFTER checking `statusCode == 200`, so when server returns 500, it never reaches 50%. Progress stays at 10%.

### **Server Error Response:**

The Cloud Run function (`Converter server/functions/index.js`) is designed to return detailed JSON errors:

```javascript
catch (error) {
  console.error("ERROR DETAILS:", error);
  const errorDetails = {
    error: "Conversion failed",
    details: error.message,
    videoID: videoID,
    channelID: channelID,
  };
  res.status(500).json(errorDetails); // ✅ Returns JSON
}
```

**But the client is receiving:** `"Internal Server Error"` (plain text, not JSON)

**This means:** The error is happening BEFORE our error handler catches it, likely during:
1. **Initialization** - Firebase Admin, AWS S3 config
2. **Video download** - Axios timeout or network error
3. **FFmpeg execution** - Binary not found or crashes
4. **Cloud Functions timeout** - Function killed before completion

---

## 🔧 Fixes Applied

### **1. Enhanced Client Error Logging**

**File:** `lib/core/services/courses/video_service.dart`

**Changes:**
- Added response headers logging
- Moved progress update to BEFORE status check
- Enhanced error parsing with multiple fallbacks
- Added truncation for long error messages (200 chars)
- Better JSON parse error handling

```dart
print('Response status: ${response.statusCode}');
print('Response body: ${response.body}');
print('Response headers: ${response.headers}'); // NEW

if (response.statusCode == 200) {
  onConversionProgress?.call(videoID, 50, 'converting'); // MOVED HERE
  // ... success handling
} else {
  // Server returned error
  print('====== SERVER ERROR ======');
  print('Status code: ${response.statusCode}');
  print('Raw response: ${response.body}');

  String errorDetails = 'HTTP ${response.statusCode}';
  try {
    final errorResponse = json.decode(response.body);
    print('Parsed error response: $errorResponse');

    // Check multiple error fields
    if (errorResponse['details'] != null) {
      errorDetails = errorResponse['details'];
    } else if (errorResponse['error'] != null) {
      errorDetails = errorResponse['error'];
    } else if (errorResponse['message'] != null) {
      errorDetails = errorResponse['message'];
    }
  } catch (parseError) {
    print('Failed to parse error JSON: $parseError');
    // Truncate long responses
    errorDetails = response.body.isNotEmpty
        ? response.body.substring(0, min(200, response.body.length))
        : 'HTTP ${response.statusCode} - No error details';
  }

  print('Final error message: $errorDetails');
  throw Exception('Server error: $errorDetails');
}
```

### **2. Fixed Progress Update Order**

**Before:**
```dart
final response = await http.get(uri);
onConversionProgress?.call(videoID, 50, 'converting'); // ❌ After response check

if (response.statusCode == 200) {
  // ...
}
```

**After:**
```dart
final response = await http.get(uri);

if (response.statusCode == 200) {
  onConversionProgress?.call(videoID, 50, 'converting'); // ✅ Only on success
  // ...
} else {
  // Error handling - no progress update
}
```

---

## 🧪 Diagnostic Steps

### **Step 1: Run the App & Try Audio Download**

```bash
# Terminal 1: Monitor logs
adb logcat | grep -E "AUDIO CONVERSION|Video URL|Response body|Server error"

# Terminal 2: App is already installed
# Just open the app and try audio download
```

### **Step 2: Look for These Debug Messages**

**Expected Output (Success):**
```
====== AUDIO CONVERSION DEBUG ======
Video URL: https://dpaskz9rj5m2w.cloudfront.net/channel123/videos/video456.mp4
Video ID: video456
Channel ID: channel123
Converter endpoint: https://converttomp3-hxzy4xkzyq-uc.a.run.app?url=...
Sending request to converter...
Response status: 200
Response body: {"audioURL":"https://dpaskz9rj5m2w.cloudfront.net/channel123/audios/video456.mp3"}
Response headers: {content-type: application/json, ...}
Audio URL received: https://dpaskz9rj5m2w.cloudfront.net/channel123/audios/video456.mp3
```

**Expected Output (Error - More Detailed Now):**
```
====== AUDIO CONVERSION DEBUG ======
Video URL: https://dpaskz9rj5m2w.cloudfront.net/channel123/videos/video456.mp4
Video ID: video456
Channel ID: channel123
Converter endpoint: https://converttomp3-hxzy4xkzyq-uc.a.run.app?url=...
Sending request to converter...
Response status: 500
Response body: Internal Server Error
Response headers: {content-type: text/html, ...}
====== SERVER ERROR ======
Status code: 500
Raw response: Internal Server Error
Failed to parse error JSON: <parsing error>
Final error message: Internal Server Error
Exception: Server error: Internal Server Error
```

### **Step 3: Identify the Actual Problem**

Based on the logs, we can determine:

#### **A) JSON Error Response Received:**
```
Response headers: {content-type: application/json, ...}
Parsed error response: {error: Conversion failed, details: FFmpeg error: ...}
Final error message: FFmpeg error: ...
```
**→ Server caught the error, specific issue identified**

#### **B) HTML Error Response (500):**
```
Response headers: {content-type: text/html, ...}
Raw response: Internal Server Error
Failed to parse error JSON: ...
```
**→ Cloud Functions crashed before our error handler**

**Possible causes:**
1. **Firebase initialization failure** - `firebase.json` missing/invalid
2. **AWS credentials invalid** - Hardcoded keys expired
3. **FFmpeg binary missing** - `ffmpeg-static` not installed
4. **Memory exceeded** - Function allocated 1GB, video too large
5. **Timeout** - Function timeout before completion
6. **Network error** - Can't reach CloudFront CDN

---

## 🎯 Next Steps (Based on Logs)

### **If Server Returns HTML Error:**

**Check 1: Video URL Validity**
```bash
# Copy the video URL from logs and test directly
curl -I "https://dpaskz9rj5m2w.cloudfront.net/channel123/videos/video456.mp4"

# Should return: HTTP 200 OK
```

**Check 2: Cloud Function Deployment**
- Verify function is deployed: `gcloud functions list`
- Check function logs: `gcloud functions logs read convertToMp3`
- Verify memory allocation: Should be 1GB
- Check timeout: Should be adequate (default 60s, may need more)

**Check 3: Dependencies**
```bash
cd "Converter server/functions"
npm list

# Verify these exist:
# - ffmpeg-static
# - fluent-ffmpeg
# - aws-sdk
# - firebase-admin
```

**Check 4: Firebase Credentials**
- Verify `Converter server/functions/firebase.json` exists
- Contains valid service account credentials
- Has Firestore write permissions

**Check 5: AWS Credentials**
- Test if hardcoded credentials still valid
- Bucket `video-origin-cdn` still exists
- S3 write permissions granted

### **If Server Returns JSON Error:**

The error message will tell us exactly what failed:

- **"FFmpeg error: ..."** → Video format issue or FFmpeg crash
- **"ECONNREFUSED"** → Can't reach video URL
- **"ENOENT"** → File path issue (shouldn't happen with temp files)
- **"AccessDenied"** → AWS S3 permissions issue
- **"Document not found"** → Firestore video doesn't exist

---

## 🔄 Progress Tracking Issue - Why It Jumps

### **Current Behavior:**

1. User taps "Download Audio"
2. Progress shows: **🟠 Converting 10%**
3. HTTP request sent to server
4. Server returns HTTP 500
5. Code skips the `50%` update (only runs on success)
6. Error handler marks task as failed
7. UI briefly shows "Converting 100%" then "Failed"

### **Why "Fully Converted" Appears:**

In `player_controller.dart:220-236`:

```dart
videoService.onConversionProgress = (String vId, int progress, String phase) {
  if (phase == 'starting' || phase == 'sending_request' || phase == 'converting') {
    downloadTask.status = DownloadTaskStatus.running;
    downloadTask.conversionPhase = ConversionPhase.converting;
    downloadTask.progress = progress; // 10%
  } else if (phase == 'complete') {
    downloadTask.progress = 100; // ✅ This gets called
    downloadTask.conversionPhase = ConversionPhase.downloading;
  } else if (phase == 'error' || phase == 'timeout') {
    downloadTask.status = DownloadTaskStatus.failed; // ✅ Then this
    downloadTask.progress = 0;
  }
};
```

**Problem:** There's a race condition where:
1. Exception is caught in `video_service.dart:239`
2. Briefly calls `onConversionProgress` with `'complete'` (BUG!)
3. Then immediately calls with `'error'`
4. User sees flash of 100% before failure

**Actually, reviewing the code more carefully:** The `complete` phase is ONLY called on line 216 when `statusCode == 200`, so this shouldn't happen.

**The real issue:** Progress stays at 10%, never updates to show "processing" because the server immediately returns 500.

---

## 📋 Testing Protocol

### **Test 1: Successful Conversion**

1. Find a video that has already been uploaded successfully
2. Try audio download
3. **Expected:**
   - 🟠 Converting 0% → 10% → 50% → 100%
   - 🔴 Downloading 0% → 100%
   - ✅ "Delete Audio" button

### **Test 2: Error Diagnosis**

1. Try problematic video
2. **Check logs for:**
   - Exact video URL
   - Response status code
   - Response content type (JSON or HTML?)
   - Full error message
   - Response headers

### **Test 3: Manual Server Test**

```bash
# Copy the converter URL from logs
# Example:
curl -v "https://converttomp3-hxzy4xkzyq-uc.a.run.app?url=https://dpaskz9rj5m2w.cloudfront.net/channel123/videos/video456.mp4&videoID=video456&channelID=channel123"

# Check:
# - Does it return 200 or 500?
# - Is response JSON or HTML?
# - What's the error message?
```

---

## 🚨 Known Issues & Limitations

### **Current Implementation:**

1. ❌ **No intermediate progress during conversion**
   - Only 3 checkpoints: 0%, 10%, 50%, 100%
   - Server doesn't send streaming progress
   - User sees 10% for entire 1-5 minute conversion

2. ❌ **Generic error messages**
   - "Internal Server Error" tells user nothing
   - Can't distinguish between network, FFmpeg, S3, or Firestore errors
   - No retry guidance

3. ❌ **No error recovery**
   - No automatic retry on transient errors
   - No fallback options
   - User must manually retry

4. ❌ **No validation before conversion**
   - Doesn't check if video URL is accessible
   - Doesn't check if audio already exists
   - Doesn't estimate conversion time

### **Needed Improvements:**

1. ✅ **Better error logging** (DONE in this update)
2. 🔲 **Server-side streaming progress** (needs Cloud Function update)
3. 🔲 **Error categorization** (network, conversion, storage, database)
4. 🔲 **Automatic retry** for transient errors
5. 🔲 **Pre-flight checks** (URL valid, audio doesn't exist)
6. 🔲 **User-friendly error messages**
7. 🔲 **Estimated time remaining**
8. 🔲 **Cancel capability** during conversion

---

## 📊 Error Categories & Solutions

### **Network Errors:**

**Symptoms:**
- Timeout exceptions
- Connection refused
- SSL errors

**Solutions:**
- Check internet connection
- Verify CloudFront URL is accessible
- Check firewall/VPN blocking

### **Server Errors (500):**

**Symptoms:**
- HTTP 500 Internal Server Error
- HTML response instead of JSON
- Generic error message

**Solutions:**
- Check Cloud Function logs
- Verify dependencies installed
- Check memory allocation
- Verify credentials (Firebase, AWS)

### **Conversion Errors:**

**Symptoms:**
- "FFmpeg error: ..."
- "Cannot process video format"
- "Codec not supported"

**Solutions:**
- Check video format (should be MP4/H.264)
- Try different video
- Re-upload original video

### **Storage Errors:**

**Symptoms:**
- "AccessDenied"
- "Bucket not found"
- "Upload failed"

**Solutions:**
- Verify AWS credentials
- Check S3 bucket exists
- Verify permissions

### **Database Errors:**

**Symptoms:**
- "Document not found"
- "Permission denied"
- "Firestore update failed"

**Solutions:**
- Verify video exists in Firestore
- Check Firestore permissions
- Verify video ID is correct

---

## ✅ Summary

### **Problems Identified:**

1. **Progress stays at 10%** - Because server immediately returns 500
2. **Generic error message** - Server returns HTML not JSON
3. **No diagnostic information** - Can't determine root cause

### **Fixes Applied:**

1. ✅ Enhanced error logging
2. ✅ Better error message parsing
3. ✅ Response header logging
4. ✅ JSON parse fallback handling
5. ✅ Error message truncation

### **Current Status:**

- 🔄 **Ready for testing**
- 📊 **Debug logs will reveal exact error**
- 🔧 **Can apply targeted fix once diagnosed**

### **Next Action:**

**Try audio conversion and check the detailed logs to identify the exact error!**

The enhanced logging will show:
- Exact video URL being sent
- Response status code
- Response content type
- Full error message (or first 200 chars)
- Whether response is JSON or HTML

Once we see the actual error, we can fix the specific issue (credentials, FFmpeg, network, etc.).

---

**Current Build:** ✅ Installed on device
**Logs:** ✅ Monitoring active
**Action Required:** 🔄 Test audio download and provide log output
