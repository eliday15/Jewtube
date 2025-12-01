# Download Filename Format Update

**Date:** November 10, 2025
**Status:** ✅ COMPLETE

---

## 📋 Change Summary

Updated download filename format to include channel name for both video and audio downloads.

### Old Format
```
{videoId}_{type}_{videoTitle}.{ext}
```
**Example:** `abc123_video_My_Video_Title.mp4`

### New Format
```
{channelName}_{videoId}_{type}_{videoTitle}.{ext}
```
**Example:** `Rabbi_Mizrachi_abc123_video_My_Video_Title.mp4`

---

## 🔧 Implementation Details

### 1. Updated Method Signatures

**File:** `lib/core/viewmodels/video_download_provider.dart`

Added optional `channelName` parameter to both download methods:

```dart
// Video download
Future<bool> downloadVideo(
  String videoId,
  String videoUrl,
  String videoTitle,
  {String? channelName}  // ← New parameter
) async

// Audio download
Future<bool> downloadAudio(
  String videoId,
  String audioUrl,
  String videoTitle,
  {String? channelName}  // ← New parameter
) async
```

### 2. Updated Filename Construction

**Lines 135-139 (Video) and 205-209 (Audio):**

```dart
final sanitizedTitle = _sanitizeFileName(videoTitle);
final sanitizedChannel = channelName != null ? _sanitizeFileName(channelName) : '';
final fileName = channelName != null
    ? '${sanitizedChannel}_${videoId}_${type}_$sanitizedTitle.{ext}'
    : '${videoId}_${type}_$sanitizedTitle.{ext}';  // Fallback for backward compatibility
```

### 3. Stored Channel Name in Task Info

**Lines 166-171 (Video) and 237-242 (Audio):**

```dart
_taskIdToVideoInfo[taskId] = {
  'videoId': videoId,
  'type': type,
  'title': videoTitle,
  'channelName': channelName,  // ← Added to task metadata
};
```

### 4. Updated Completion Callback

**Lines 443-465:**

```dart
final videoId = videoInfo['videoId'];
final type = videoInfo['type'];
final title = videoInfo['title'];
final channelName = videoInfo['channelName'];  // ← Retrieved from task info

final sanitizedTitle = _sanitizeFileName(title);
final sanitizedChannel = channelName != null ? _sanitizeFileName(channelName) : '';
final extension = type == 'video' ? 'mp4' : 'mp3';
final fileName = channelName != null
    ? '${sanitizedChannel}_${videoId}_${type}_$sanitizedTitle.$extension'
    : '${videoId}_${type}_$sanitizedTitle.$extension';
```

### 5. Updated Method Calls

**File:** `lib/screens/video_player_2/player/player_controller.dart`

**Lines 316-330:**

```dart
if (type == DownloadType.video) {
  success = await downloadProvider.downloadVideo(
    video.id!,
    url,
    video.videoTitle,
    channelName: channel.channelName,  // ← Passing channel name
  );
} else if (type == DownloadType.audio) {
  success = await downloadProvider.downloadAudio(
    video.id!,
    url,
    video.videoTitle,
    channelName: channel.channelName,  // ← Passing channel name
  );
}
```

---

## 🎯 Features

### Backward Compatibility
- Channel name parameter is **optional**
- If not provided, falls back to old format
- Existing code without channel name still works

### File Name Sanitization
- Channel name goes through same `_sanitizeFileName()` as video title
- Removes invalid characters: `< > : " / \ | ? *`
- Replaces spaces with underscores
- Truncates to 50 characters max

### Examples

**Video with Channel:**
```
Input:
- Channel: "Rabbi Yaron Reuven"
- Video ID: "abc123"
- Title: "Torah Shiur on Shabbat Laws"

Output: Rabbi_Yaron_Reuven_abc123_video_Torah_Shiur_on_Shabbat_Laws.mp4
```

**Audio with Channel:**
```
Input:
- Channel: "Torah Anytime"
- Video ID: "xyz789"
- Title: "Daily Mussar - Episode 5"

Output: Torah_Anytime_xyz789_audio_Daily_Mussar_-_Episode_5.mp3
```

**Without Channel (Legacy):**
```
Input:
- Channel: null
- Video ID: "def456"
- Title: "Learning Session"

Output: def456_video_Learning_Session.mp4
```

---

## 📁 Files Modified

1. **lib/core/viewmodels/video_download_provider.dart**
   - Added `channelName` parameter to `downloadVideo()` (line 120)
   - Added `channelName` parameter to `downloadAudio()` (line 190)
   - Updated filename construction logic (lines 135-139, 205-209)
   - Stored channel name in task metadata (lines 166-171, 237-242)
   - Updated completion callback filename reconstruction (lines 443-465)

2. **lib/screens/video_player_2/player/player_controller.dart**
   - Passed `channel.channelName` to download methods (lines 321, 328)

---

## 🧪 Testing

### Test Download with Channel Name

1. Open JewTube app
2. Navigate to any video
3. Tap "Download Video" or "Download Audio"
4. Check downloaded file in:
   - Android: `/storage/emulated/0/Android/data/com.sevensynco.jewtube/files/`
   - iOS: App documents directory

**Expected filename format:**
```
{ChannelName}_{VideoID}_{type}_{VideoTitle}.{ext}
```

### Verify File Naming

**Check notification:**
- Notification should show the full filename including channel name

**Check file system:**
```bash
# Android
adb shell ls -la /storage/emulated/0/Android/data/com.sevensynco.jewtube/files/

# Should see files like:
# Rabbi_Mizrachi_abc123_video_Torah_Class.mp4
# Torah_Anytime_xyz789_audio_Daily_Lesson.mp3
```

**Check logs:**
```bash
adb logcat | grep -E "(Download|fileName|Save path)"

# Expected output:
# I/flutter: Save path: .../Rabbi_Mizrachi_abc123_video_Torah_Class.mp4
# I/flutter: Download completed for video: abc123
```

---

## ✅ Benefits

1. **Better Organization:** Files sorted by channel name in file manager
2. **Easier Identification:** Know which channel a download is from without opening
3. **Improved Search:** File managers can search by channel name
4. **Consistent Naming:** Same pattern for both audio and video
5. **Backward Compatible:** Works with and without channel name

---

## 🚀 Deployment

### Build Status
- **Code Changes:** Complete ✅
- **APK Build:** Pending (per user request)
- **Testing:** Ready for testing

### Next Steps
1. Build Flutter APK when ready
2. Install and test downloads
3. Verify filenames include channel name
4. Check backward compatibility with old downloads

---

## 📝 Example File Names

### Before Update
```
abc123_video_Torah_Shiur_on_Shabbat.mp4
xyz789_audio_Daily_Lesson.mp3
def456_video_Learning_Session.mp4
```

### After Update
```
Rabbi_Mizrachi_abc123_video_Torah_Shiur_on_Shabbat.mp4
Torah_Anytime_xyz789_audio_Daily_Lesson.mp3
Shlomo_Katz_def456_video_Learning_Session.mp4
```

---

## 🎉 Summary

**Filename format successfully updated to include channel name for better file organization and identification.**

New format: `{ChannelName}_{VideoID}_{type}_{VideoTitle}.{ext}`

All changes are backward compatible and ready for testing! 📂
