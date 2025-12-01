# URL Flow Diagram - Data Storage and Retrieval

## Data Flow: YouTube Videos

```
YouTube API
    ↓
YoutubeFetchLatest.php fetch command
    ├─ Video File: Downloaded via yt-dlp
    │   ↓
    │   Uploaded to S3
    │   ↓
    │   Returns: https://dpaskz9rj5m2w.cloudfront.net/[CHANNEL_ID]/videos/[VIDEO_ID].mp4
    │   ↓
    │   Stored in database as: video_url
    │
    └─ Thumbnail URL: https://i.ytimg.com/vi/[YOUTUBE_ID]/maxresdefault.jpg
        ↓
        Stored in database as: thumbnail_url (FULL YouTube URL)

Firestore Storage:
  {
    "videoURL": "https://dpaskz9rj5m2w.cloudfront.net/[CHANNEL_ID]/videos/[VIDEO_ID].mp4",
    "thumbNail": "https://i.ytimg.com/vi/[YOUTUBE_ID]/maxresdefault.jpg"
  }
```

---

## Data Flow: TorahAnytime Videos

```
TorahAnytime API
    ↓
TorahAnytimeFetchLatest.php fetch command
    ├─ Video URL: https://ta-lectures.torahanytime.com/[LECTURE_ID].mp4
    │   ↓
    │   Stored directly (NO S3 upload)
    │   ↓
    │   Database: video_url
    │
    ├─ Audio URL: https://ta-lectures.torahanytime.com/[LECTURE_ID].mp3
    │   ↓
    │   Stored directly
    │   ↓
    │   Database: audio_url
    │
    └─ Thumbnail URL: https://ta-lectures.torahanytime.com/images/[LECTURE_ID].jpg
        ↓
        Stored directly
        ↓
        Database: thumbnail_url (FULL TorahAnytime URL)

Firestore Storage:
  {
    "videoURL": "https://ta-lectures.torahanytime.com/[LECTURE_ID].mp4",
    "audioURL": "https://ta-lectures.torahanytime.com/[LECTURE_ID].mp3",
    "thumbNail": "https://ta-lectures.torahanytime.com/images/[LECTURE_ID].jpg"
  }
```

---

## Data Flow: Channel Profile URLs

```
Firebase Firestore
    ↓
Channel Document
    ├─ profileurl: ???
    │   Could be:
    │   A) https://dpaskz9rj5m2w.cloudfront.net/[CHANNEL_ID]/avatar/[CHANNEL_ID].png
    │   B) [CHANNEL_ID]/avatar/[CHANNEL_ID].png (relative path)
    │
    ↓
MigrateChannelsToMySQL.php
    ↓
platform_channels table
    └─ profile_url: (same as what was in Firebase)

PlatformChannel Model:
  public function getProfileImageUrl()
  {
      return $this->profile_url ?? 'fallback_avatar_url';
  }
```

---

## URL Retrieval Logic: PlatformVideo Model

```
Database Query
    ↓
PlatformVideo Record
    {
      "thumbnail_url": ??? (could be any format)
    }
    ↓
getThumbNail() method called
    ├─ Check: Is thumbnail_url empty?
    │   ├─ YES → Generate fallback CloudFront URL
    │   │        https://dpaskz9rj5m2w.cloudfront.net/[CHANNEL_ID]/thumbnails/[FIREBASE_ID].png
    │   │
    │   └─ NO → Check format
    │       ├─ Starts with "http"?
    │       │   ├─ YES → Return as-is
    │       │   │        (Could be YouTube, TorahAnytime, or CloudFront full URL)
    │       │   │
    │       │   └─ NO → Relative path detected
    │       │       └─ Prepend CloudFront domain
    │       │           https://dpaskz9rj5m2w.cloudfront.net/[PATH]
    │
    └─ Return final URL to caller

Result Examples:
  Input: "https://i.ytimg.com/vi/[ID]/maxresdefault.jpg"
  Output: "https://i.ytimg.com/vi/[ID]/maxresdefault.jpg" ✓

  Input: "https://ta-lectures.torahanytime.com/images/[ID].jpg"
  Output: "https://ta-lectures.torahanytime.com/images/[ID].jpg" ✓

  Input: "https://dpaskz9rj5m2w.cloudfront.net/1/thumbnails/abc.png"
  Output: "https://dpaskz9rj5m2w.cloudfront.net/1/thumbnails/abc.png" ✓

  Input: "1/thumbnails/abc.png" (relative path)
  Output: "https://dpaskz9rj5m2w.cloudfront.net/1/thumbnails/abc.png" ✓

  Input: null or empty
  Output: "https://dpaskz9rj5m2w.cloudfront.net/[CHANNEL_ID]/thumbnails/[FIREBASE_ID].png" ✓
```

---

## URL Retrieval Logic: Firestore Video Model

```
Firestore Query
    ↓
Video Document
    {
      "thumbNail": ??? (could be any format)
    }
    ↓
getThumbnailUrl() method called
    ├─ Check: Is thumbNail empty?
    │   └─ YES → Return constructed CloudFront URL
    │
    └─ NO → Check source
        ├─ From TorahAnytime?
        │   ├─ str_starts_with('https://ta-lectures')
        │   └─ YES → Return as-is ✓
        │
        ├─ From YouTube?
        │   ├─ str_starts_with('https://i.ytimg.com')
        │   └─ YES → Return as-is ✓
        │
        └─ From CloudFront/Custom?
            └─ Parse and reconstruct path
               Return: $baseUrl . '/' . $channelID . '/thumbnails/' . $thumbId . '.png'
```

---

## Configuration Used

```
.env file:
AWS_VIDEOS_CUSTOM_URL=https://dpaskz9rj5m2w.cloudfront.net

filesystems.php:
's3_videos' => [
    'custom_url' => env('AWS_VIDEOS_CUSTOM_URL'),
]

Video.php (Firestore Model):
protected $baseUrl = 'https://dpaskz9rj5m2w.cloudfront.net';
```

---

## Database Tables and What They Store

```
┌─────────────────────────────────────────────────────────────┐
│ platform_videos (MySQL)                                     │
├──────────────┬──────────────┬─────────────────────────────┤
│ Column       │ Type         │ Actual Value Examples       │
├──────────────┼──────────────┼─────────────────────────────┤
│ video_url    │ Full URL     │ https://dpaskz9rj5m2w...   │
│ thumbnail_url│ Mixed        │ https://i.ytimg.com/...    │
│              │              │ https://ta-lectures...     │
│              │              │ https://dpaskz9rj5m2w...   │
│              │              │ relative/path.png          │
│              │              │ NULL                        │
└──────────────┴──────────────┴─────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│ youtube_videos (MySQL)                                      │
├──────────────┬──────────────┬─────────────────────────────┤
│ video_url    │ Full URL     │ https://dpaskz9rj5m2w...   │
│ thumbnail_url│ Full YouTube │ https://i.ytimg.com/vi/... │
└──────────────┴──────────────┴─────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│ lectures (MySQL)                                            │
├──────────────┬──────────────┬─────────────────────────────┤
│ video_url    │ Full TA URL  │ https://ta-lectures...     │
│ audio_url    │ Full TA URL  │ https://ta-lectures...     │
│ thumbnail_url│ Full TA URL  │ https://ta-lectures...     │
└──────────────┴──────────────┴─────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│ platform_channels (MySQL)                                   │
├──────────────┬──────────────┬─────────────────────────────┤
│ profile_url  │ Mixed        │ https://dpaskz9rj5m2w...   │
│              │              │ relative/path.png          │
│              │              │ NULL                        │
└──────────────┴──────────────┴─────────────────────────────┘

┌──────────────────────────────────────────────────────────────┐
│ all_videos (Firestore - Document)                            │
├──────────────┬──────────────┬──────────────────────────────┤
│ videoURL     │ Full URL     │ https://dpaskz9rj5m2w...   │
│              │              │ https://ta-lectures...     │
│ audioURL     │ Full URL     │ https://ta-lectures...     │
│ thumbNail    │ Mixed        │ https://i.ytimg.com/...    │
│              │              │ https://ta-lectures...     │
│              │              │ https://dpaskz9rj5m2w...   │
│              │              │ relative/path.png          │
│ channelImage │ URL/Null     │ https://dpaskz9rj5m2w...   │
└──────────────┴──────────────┴──────────────────────────────┘
```

---

## Summary: Three URL Categories

```
1. FULL EXTERNAL URLs (Pass through as-is)
   ├─ https://i.ytimg.com/vi/[ID]/maxresdefault.jpg
   └─ https://ta-lectures.torahanytime.com/...

2. FULL CLOUDFRONT URLs (Pass through as-is)
   └─ https://dpaskz9rj5m2w.cloudfront.net/[CHANNEL_ID]/[TYPE]/[FILE]

3. RELATIVE PATHS (Prepend CloudFront)
   ├─ [CHANNEL_ID]/videos/[VIDEO_ID].mp4
   └─ [CHANNEL_ID]/thumbnails/[ID].png
```

Your URL handling logic in PlatformVideo.getThumbNail() correctly handles all three cases.
