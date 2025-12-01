# Audio-Only Download Implementation - Quick Reference

## Core Concept
Audio-only content is identified when `videoURL` is null/empty AND `audioURL` is present.

```dart
bool get isAudioOnly => 
  (videoURL == null || videoURL!.isEmpty) && 
  (audioURL != null && audioURL!.isNotEmpty);
```

---

## 1. Audio-Only Content Sources

### TorahAnytime API
- **Endpoint**: `https://api.torahanytime.com/lectures/latest-list`
- **Data**: Hebrew lectures with `video_url` (optional), `audio_url` (optional)
- **Import Command**: `php artisan torahanytime:fetch-latest-mysql`
- **Auto-matching**: Lecturer name → Channel mapping (40+ Hebrew names)

---

## 2. Database Fields

### Laravel PlatformVideo
```php
'audio_url'      // String: CloudFront URL to audio file
'is_audio_only'  // Boolean: True if audio-only
'is_mp4'         // Boolean: True if video, False if audio-only
```

### Flutter Video Model
```dart
String? audioURL;  // Audio file URL
bool get isAudioOnly;  // Computed property
```

---

## 3. Download Flow

```
User taps download → Check if audio exists
                    ↓
                    No → Convert video to audio (Cloud Function)
                    ↓ Yes
                    Start download with progress tracking
                    ↓
                    Save to Documents directory
                    ↓
                    User can pause/resume/delete
```

### Download Types
```dart
enum DownloadType { video, audio }
enum DownloadTaskStatus { 
  undefined, enqueued, running, complete, failed, canceled, paused 
}
```

---

## 4. Key Methods

### Flutter - Start Audio Download
```dart
playerController.startDownload(
  DownloadType.audio,           // Type
  id,                          // Unique ID
  AWSPath.audioUrlFromVideo(video),  // URL
  video.id! + '.mp3',          // Filename
  video,                       // Video object
  widget.channel,              // Channel object
);
```

### Flutter - Video to Audio Conversion
```dart
String audioURL = await playerController.convertVideoToAudio(
  video, 
  channel
);
// Calls Cloud Function: converttomp3-hxzy4xkzyq-uc.a.run.app
// Returns: MP3 audio URL on CloudFront
```

### Flutter - Play Downloaded Audio
```dart
final dir = await getApplicationDocumentsDirectory();
final file = File('${dir.path}/${task.fileName}');
await OpenFile.open(file.path);  // Native audio player
```

### Laravel - Import TorahAnytime
```bash
php artisan torahanytime:fetch-latest-mysql --limit=200
# Automatically:
# 1. Fetches from TorahAnytime API
# 2. Matches lecturers to channels
# 3. Sets is_audio_only flag
# 4. Imports to MySQL
```

---

## 5. API Response Example

```json
{
  "id": 123,
  "video_url": null,
  "audio_url": "https://dpaskz9rj5m2w.cloudfront.net/audio/ta_5678.mp3",
  "is_audio_only": true,
  "is_mp4": false,
  "title": "Torah Class",
  "duration_ms": 3600000,
  "language": "Hebrew"
}
```

---

## 6. Storage Paths

### CloudFront CDN
```
https://dpaskz9rj5m2w.cloudfront.net/audio/videoId.mp3
https://dpaskz9rj5m2w.cloudfront.net/lectures/lectureId.mp3
```

### Local Device (Flutter)
```
{ApplicationDocumentsDirectory}/videoId_audio.mp3
```

### AWS S3 → CloudFront Auto-rewrite
```php
// S3 URL
https://bucket.s3-us-west-2.amazonaws.com/audio/file.mp3

// Automatically converted to CloudFront
https://dpaskz9rj5m2w.cloudfront.net/audio/file.mp3
```

---

## 7. Download States

| State | Can Resume? | Action |
|-------|-------------|--------|
| `enqueued` | - | Waiting to start |
| `running` | ✓ | Currently downloading |
| `paused` | ✓ | User paused |
| `complete` | ✗ | Can play or delete |
| `failed` | ✓ | Retry or delete |
| `canceled` | ✗ | Restart from beginning |

---

## 8. File Formats

**Primary**: MP3 (maximum compatibility)

**From TorahAnytime**: M4A, AAC, OGG (converted to MP3)

**CloudFront serves**: MP3 with proper Content-Type headers

---

## 9. Troubleshooting

### Audio File Won't Download
1. Check URL is accessible: `curl -I https://dpaskz9rj5m2w.cloudfront.net/audio/videoId.mp3`
2. Verify CloudFront is not being blocked
3. Check app has storage permissions
4. Verify available disk space

### Conversion Fails
1. Check video URL is valid
2. Verify Cloud Function is running: `converttomp3-hxzy4xkzyq-uc.a.run.app`
3. Check FFmpeg is installed on Cloud Function
4. Check video file is accessible to Cloud Function

### Playback Issues
1. Ensure MP3 file exists: `{DocumentsDirectory}/videoId_audio.mp3`
2. Install audio player app on device
3. Check file permissions (readable)
4. Try with another audio player app

### TorahAnytime Import Stuck
1. Check Hebrew name is in mapping
2. Verify channel exists in database
3. Run with `--dry-run` first to see matches
4. Check API rate limiting

---

## 10. Testing Commands

### Import (dry run)
```bash
cd JewTubePanel
php artisan torahanytime:fetch-latest-mysql --limit=10 --dry-run
```

### Import (actual save)
```bash
php artisan torahanytime:fetch-latest-mysql --limit=50
```

### View imported audio-only videos
```bash
php artisan tinker
>>> PlatformVideo::where('is_audio_only', true)->count()
>>> PlatformVideo::where('is_audio_only', true)->first()
```

---

## 11. Key File Locations

### Flutter
- **Model**: `jewtubefiestore-abdullah_work/lib/core/model/video.dart`
- **Download**: `jewtubefiestore-abdullah_work/lib/screens/video_player_2/player/player_controller.dart`
- **Playback**: `jewtubefiestore-abdullah_work/lib/screens/library/my_download_screenview.dart`
- **Conversion**: `jewtubefiestore-abdullah_work/lib/core/services/courses/video_service.dart`

### Laravel
- **Model**: `JewTubePanel/app/Models/PlatformVideo.php`
- **Import**: `JewTubePanel/app/Console/Commands/TorahAnytimeFetchLatestMySQL.php`
- **API**: Laravel REST API handles `audio_url` field

---

## 12. Performance Notes

- **Memory limit**: Max 20 download tasks in memory
- **CloudFront**: Caches files for 24 hours
- **Conversion**: Takes ~30-60 seconds depending on video length
- **Download**: Average 1-10 MB/minute on 4G
- **Local storage**: Entire file must be downloaded before playback

---

## 13. Feature Checklist

- [x] Audio-only content identification
- [x] TorahAnytime import with auto-matching
- [x] Download with progress tracking
- [x] Pause/resume support
- [x] Local file storage
- [x] Native playback
- [x] Video-to-audio conversion
- [x] CloudFront CDN distribution
- [x] API support
- [x] Memory management

---

## 14. Cloud Function Details

**Function**: `converttomp3-hxzy4xkzyq-uc.a.run.app`

**Triggers**:
- Video-to-audio conversion request
- Parameters: `url`, `videoID`, `channelID`
- Returns: `{ audioURL: "https://..." }`

**FFmpeg Usage**:
- Extracts audio track from MP4
- Encodes to MP3 (128 kbps stereo)
- Uploads to AWS S3
- Returns CloudFront URL

---

**Last Updated**: November 7, 2025
