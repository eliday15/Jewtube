# Command Execution Analysis: YouTube & TorahAnytime Video Fetching

## Executive Summary

This document provides a comprehensive analysis of how YouTube and TorahAnytime videos are fetched, stored, and logged in the JewTubePanel admin application. The current implementation outputs logs to the console via Artisan commands but lacks persistent storage of execution history for the admin panel.

---

## 1. YOUTUBE FETCH COMMAND (`youtube:fetch-latest`)

### File Location
`app/Console/Commands/YoutubeFetchLatest.php`

### Command Signature
```
php artisan youtube:fetch-latest
```

### How It Works - Step by Step

#### 1.1 Initialization
- Class: `YoutubeFetchLatest extends Command`
- Injects: `FirebaseFirestoreService` and `VideoService`
- Outputs initial message: "Fetching latest YouTube videos..."

#### 1.2 Channel Configuration
The command contains a hardcoded list of 21 YouTube channels to monitor:
- **Channels list** (lines 32-59):
  - YouTube Channel ID → Firestore Channel ID mapping
  - Examples: Hidabroot (English), Rab Shalom Arush, Itzik Orlev, etc.
  - All channels are from Jewish Torah content creators

#### 1.3 For Each YouTube Channel:
**Loop structure** (lines 64-171):

```
1. Make API call to YouTube Search API
   - GET https://www.googleapis.com/youtube/v3/search
   - Parameters:
     - channelId: YouTube channel ID
     - part: 'snippet'
     - order: 'date'
     - maxResults: 10 (fetch 10 latest videos per channel)
     - type: 'video'
   - Authentication: Uses config('services.youtube.api_key')

2. Check Response
   - If 0 videos returned: Skip channel (with info log)
   - If videos found: Info log "Fetched X videos from [channelId]"

3. For Each Video in Response:
   a. Extract video metadata from YouTube API response:
      - videoId: Unique YouTube video identifier
      - title: Video title (HTML decoded)
      - publishedAt: Publish timestamp
      - thumbnails: Video preview images

   b. Duplicate Check (TWO-STAGE):
      - Check Laravel `youtube_videos` table
      - Check Firestore `all_videos` collection
      - If found: Log "Skipping duplicate video" and continue

   c. Download Video:
      - Use yt-dlp tool to download best quality MP4
      - Local temp storage: storage_path("app/tmp/$videoId.mp4")
      - Download URL: https://www.youtube.com/watch?v=$videoId
      - Special filter: Excludes YouTube Shorts (!=/shorts/)
      - Uses cookies for authentication (cookies.txt)

   d. If Download Fails:
      - Log error: "Failed to download $videoUrl"
      - Continue to next video

   e. Upload to S3:
      - Function: uploadToS3()
      - Parameters: localPath, docID, channelID, fileType ('mp4')
      - Destination: $channelID/videos/$docID.mp4
      - Disk: Storage::disk('s3_videos')
      - Returns: CloudFront URL or null

   f. If Upload Fails:
      - Log error: "Failed to upload to S3"
      - Continue

   g. Get Channel Data from Firestore:
      - Query channels collection for Firestore channel ID
      - Retrieve: channelname, profileurl, etc.

   h. Save to Laravel Database (youtube_videos table):
      - youtube_video_id (unique)
      - title (HTML decoded)
      - video_url (S3 CloudFront URL)
      - thumbnail_url (from YouTube)
      - slug (from title)
      - published_at (from YouTube)
      - channel_id (Firestore ID)
      - channel_name
      - timestamps (created_at, updated_at)

   i. Calculate Video Duration:
      - VideoService->getVideoDuration($localPath)
      - Uses FFmpeg to extract duration
      - Converts to milliseconds

   j. Save to Firestore (all_videos collection):
      - Generate new Firestore document ID
      - Fields saved:
        - id: Firestore document ID
        - category: 'Torah Classes'
        - channelID: Firestore channel ID
        - channelImage: Channel profile URL
        - channelName: Channel display name
        - isMp4: true
        - isPublic: true
        - language: 'Hebrew'
        - thumbNail: YouTube thumbnail URL
        - uploadTime: DateTime object (for Firestore Timestamp)
        - videoTitle: Title (HTML decoded)
        - videoURL: S3 CloudFront URL
        - videoduration: Milliseconds
        - views: Random number (1000-10000)
        - ta: false (not TorahAnytime)
        - youtube_video_id: YouTube video ID

   k. Update Channel's Recent Uploads:
      - Update channels document:
        - recentUploadTime: new DateTime()
        - recentvideoslist: [videoData]

   l. Cleanup:
      - Delete temporary MP4 file

   m. Log Success:
      - "YouTube video $videoId processed and saved with firestore ID $id"

4. Rate Limiting:
   - After each channel (except the last): Sleep 60 seconds
   - Prevents API throttling

5. Completion Log:
   - Final info log with all processed videos
```

### Current Logging Output
The command outputs via `$this->info()`, `$this->warn()`, `$this->error()`:
- Startup message
- Per-channel fetch counts
- Duplicate detection logs
- Download failures
- Missing channel data
- Success confirmations
- File stream errors

**Current Limitation**: All logs are console-only and not persisted to database.

---

## 2. TORAHANYTIME FETCH COMMAND (`torahanytime:fetch-latest`)

### File Location
`app/Console/Commands/TorahAnytimeFetchLatest.php`

### Command Signature
```
php artisan torahanytime:fetch-latest {--dry-run} {--limit=200} {--offset=0}
```

### Command Options
- `--dry-run`: Run without saving (preview mode)
- `--limit=200`: Number of lectures to fetch (default 200)
- `--offset=0`: Pagination offset (default 0)

### How It Works - Step by Step

#### 2.1 Initialization
- Class: `TorahAnytimeFetchLatest extends Command`
- Injects: `FirebaseFirestoreService` and `VideoService`
- Options parsed:
  - isDryRun: Boolean
  - limit: Integer (default 200)
  - offset: Integer (default 0)

#### 2.2 API Request
**Single API call** (lines 42-51):

```
GET https://api.torahanytime.com/lectures/latest-list
Parameters:
  - limit: Number of lectures
  - offset: Pagination offset
  - project_id: 1

Response:
  - Array of lecture objects
  - JSON parsed directly
```

If API call fails:
- Log error: "Failed to fetch lectures. Status: [code]"
- Exit command

#### 2.3 Load Reference Data
(lines 56-57):
```
1. Fetch all channels from Firestore
2. Fetch all categories from Firestore
```

#### 2.4 Speaker-to-Channel Matching Strategy
**Complex multi-stage matching** (lines 62-253):

**Stage 1: Build Hebrew Names Map**
(lines 62-106):
- Map 39+ English speaker names to Hebrew equivalents
- Supports multiple spellings and titles
- Examples:
  - "R' Meir Eliahu" → 'רב מאיר אליהו'
  - "Rabbi Yitzchak Yosef" → 'רב יצחק יוסף'
  - "Rav Shalom Arush" → 'הרב שלום ארוש'

**Stage 2: Extract Speaker Full Name**
(line 137):
- Combine: speaker_title + speaker_name_first + speaker_name_last
- Trim whitespace

**Stage 3: Try Exact Hebrew Map Match**
(lines 154-170):
- Normalize English name (lowercase, remove diacritics)
- Look up in Hebrew map
- If found: Look for channel with that Hebrew name
- If channel match: Use that channel

**Stage 4: Try Direct English Match**
(lines 172-185):
- Try exact case-insensitive match against channel names
- If found: Use that channel

**Stage 5: Try Similarity Matching**
(lines 187-244):
- **Sub-step 5a**: Match against Hebrew mapped names
  - Use `similar_text()` with 80% threshold
  - Then find channel with matched Hebrew name

- **Sub-step 5b**: Match against channel names directly
  - Extract last names from both speaker and channel
  - If last names match: Lower threshold (75%)
  - If names don't match: Higher threshold (85%)
  - Use highest percentage match

**Stage 6: Fallback Check**
(lines 246-253):
- If no match found or score < 75%:
  - Log warning with best score
  - Skip lecture (prevent misassignment)
  - Increment skipped count

#### 2.5 For Each Lecture:

```
1. Extract Lecture ID (lines 109-110)

2. Duplicate Check (TWO-STAGE) (lines 111-128):
   a. Check Laravel lectures table by external_id
   b. Check Firestore all_videos by ta_lecture_id
   c. If found: Log "Skipping duplicate" and continue
   d. Increment skipped count

3. Validate Media URLs (lines 131-135):
   - Lecture must have video_url OR audio_url
   - If neither: Log skip and continue
   - Increment skipped count

4. Speaker Name Extraction (line 137):
   - Combine title, first name, last name
   - Trim and normalize

5. Channel Matching (lines 138-253):
   - Execute matching strategy described above
   - Result: bestMatchDocumentId (Firestore channel ID) or null

6. Category Matching (lines 255-268):
   - Try to match lecture category from API
   - Use similar_text() against available categories
   - Require 80% similarity
   - Fallback: 'Torah Classes'

7. Save to Database (if not dry-run) (lines 270-314):
   
   a. Create Lecture in Laravel lectures table:
      - external_id: TorahAnytime lecture ID
      - title
      - speaker_name_first
      - speaker_name_last
      - speaker_title
      - video_url (or null)
      - audio_url (or null)
      - video_duration (from API, in seconds)
      - thumbnail_url
      - slug
      - date_recorded: Parsed to Y-m-d format
      - date_to_show: Parsed to Y-m-d H:i:s format
      - female: Boolean flag
      - language_name
      - timestamps (created_at, updated_at)

   b. Generate Firestore document ID

   c. Save to Firestore all_videos collection:
      - id: Generated Firestore ID
      - category: Matched category
      - channelID: Matched channel ID
      - channelImage: Channel profile URL
      - channelName: Matched channel name
      - isMp4: true if video_url exists
      - isPublic: true
      - language: From API or 'Hebrew'
      - thumbNail: From API or null
      - uploadTime: DateTime object (now)
      - videoTitle: From API
      - videoURL: video_url or null
      - audioURL: audio_url or null
      - videoduration: Duration in milliseconds (duration * 1000)
      - views: Random (1000-10000)
      - ta: true (TorahAnytime flag)
      - ta_lecture_id: String version of ID
      - speaker_name: Full name
      - date_recorded: From API

   d. Update Channel's Recent Uploads:
      - Update channels document:
        - recentUploadTime: new DateTime()
        - recentvideoslist: [videoData]

8. Output Logging (lines 316-319):
   - If saved: Info log with lecture details
   - If dry-run: Info log with would-be destination
   - Increment processed count

9. Final Summary (line 323):
   - "TorahAnytime import complete! Processed: X, Skipped: Y, Total fetched: Z"
```

### Current Logging Output
The command outputs via `$this->info()`, `$this->warn()`, `$this->error()`:
- Dry-run mode notification
- Fetch parameters (limit, offset)
- API error handling
- Per-lecture fetch count
- Duplicate detection
- Media validation failures
- Channel matching results (with similarity scores)
- Category matching details
- Save confirmations
- Final summary statistics

**Current Limitation**: All logs are console-only and not persisted to database.

---

## 3. DATA STRUCTURE & IDENTIFIERS

### YouTube Videos

#### Laravel Database (youtube_videos table)
```sql
CREATE TABLE youtube_videos (
    id BIGINT PRIMARY KEY,
    youtube_video_id VARCHAR(255) UNIQUE,
    title VARCHAR(255),
    thumbnail_url VARCHAR(255),
    video_url VARCHAR(255),
    channel_id VARCHAR(255),
    channel_name VARCHAR(255),
    slug VARCHAR(255),
    published_at TIMESTAMP,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
)
```

#### Firestore (all_videos collection)
```javascript
Document: {
    id: "5JnKMOPqL2xYZaBcDeFgH",  // Firestore-generated
    category: "Torah Classes",
    channelID: "6CnTy00NyELhySLv8NMc",  // Firestore channel ID
    channelImage: "https://...",
    channelName: "Hidabroot (English)",
    isMp4: true,
    isPublic: true,
    language: "Hebrew",
    thumbNail: "https://i.ytimg.com/...",
    uploadTime: Timestamp (Firestore),
    videoTitle: "Video Title Here",
    videoURL: "https://cloudfront.d.../video.mp4",
    videoduration: 3600000,  // milliseconds
    views: 5432,
    ta: false,  // not TorahAnytime
    youtube_video_id: "dQw4w9WgXcQ"
}
```

### TorahAnytime Lectures

#### Laravel Database (lectures table)
```sql
CREATE TABLE lectures (
    id BIGINT PRIMARY KEY,
    external_id BIGINT UNIQUE,  // TorahAnytime ID
    title VARCHAR(255),
    speaker_name_first VARCHAR(255),
    speaker_name_last VARCHAR(255),
    speaker_title VARCHAR(255),
    video_url VARCHAR(255),
    audio_url VARCHAR(255),
    thumbnail_url VARCHAR(255),
    slug VARCHAR(255),
    date_recorded TIMESTAMP,
    date_to_show TIMESTAMP,
    female BOOLEAN,
    language_name VARCHAR(255),
    video_duration INT,  // seconds or milliseconds
    created_at TIMESTAMP,
    updated_at TIMESTAMP
)
```

#### Firestore (all_videos collection)
```javascript
Document: {
    id: "7PqRsT9uVwXyZaBcDeFgHiJ",
    category: "Torah Classes",
    channelID: "CzSx7TYgO91jd67yopWR",
    channelImage: "https://...",
    channelName: "רב מאיר אליהו",
    isMp4: true,  // if video_url exists
    isPublic: true,
    language: "Hebrew",
    thumbNail: "https://...",
    uploadTime: Timestamp (Firestore),
    videoTitle: "Lecture Title",
    videoURL: "https://api.torahanytime.com/videos/...",
    audioURL: "https://api.torahanytime.com/audios/...",
    videoduration: 3600000,  // milliseconds
    views: 7821,
    ta: true,  // TorahAnytime flag
    ta_lecture_id: "365304",  // String version
    speaker_name: "Rav Meir Eliahu",
    date_recorded: "2025-01-15"
}
```

---

## 4. DATABASE MODELS & RELATIONSHIPS

### Models Used

#### YoutubeVideo Model
- File: `app/Models/YoutubeVideo.php`
- Table: `youtube_videos`
- Fillable fields: youtube_video_id, title, thumbnail_url, video_url, channel_id, channel_name, slug, published_at
- Has Laravel timestamps (created_at, updated_at)

#### Lecture Model
- File: `app/Models/Lecture.php`
- Table: `lectures`
- Fillable fields: external_id, title, speaker_name_first, speaker_name_last, speaker_title, video_url, audio_url, video_duration, thumbnail_url, slug, date_recorded, date_to_show, female, language_name
- Has Laravel timestamps (created_at, updated_at)

#### Firebase Collections (No Laravel Model)
- `channels`: Channel metadata
  - Fields: channelname, profileurl, recentUploadTime, recentvideoslist
- `all_videos`: All video/lecture records
  - Stores both YouTube videos (ta=false) and TorahAnytime lectures (ta=true)
- `categories`: Content categories

---

## 5. SERVICES & DEPENDENCIES

### FirebaseFirestoreService
- File: `app/Services/Api/FirebaseFirestoreService.php`
- Extends: `FirestoreRestService`
- Key methods:
  - `getDocument(collection, id)`: Fetch single document
  - `setDocument(collection, id, data)`: Create/update document
  - `updateDocument(collection, id, updates)`: Update specific fields
  - `getDocuments(collection)`: Fetch all documents (with pagination)
  - `query(collection, conditions)`: Query with filters
  - `generateId(collection)`: Generate Firestore document ID

### VideoService
- File: `app/Services/Api/VideoService.php`
- Methods:
  - `getVideoDuration(filePath)`: Extract video duration using FFmpeg
    - Returns duration in milliseconds

### HTTP/API Clients
- **YouTube API**: googleapis.com/youtube/v3/search
- **TorahAnytime API**: api.torahanytime.com/lectures/latest-list

---

## 6. CURRENT LOGGING MECHANISMS

### Console Output (Artisan Commands)
Both commands use Laravel's `Command` class methods:
- `$this->info()`: Green text, informational
- `$this->warn()`: Yellow text, warnings
- `$this->error()`: Red text, errors

### Output Destinations
1. **Console/Terminal**: Real-time display during command execution
2. **Laravel Log Files**: Via `\Log::info()` calls in services
   - Location: `storage/logs/laravel.log`

### What Gets Logged Now

**YouTube Command Logs**:
- Initial message
- Videos fetched per channel
- Duplicate detections
- Download failures
- Channel data missing errors
- Success confirmations
- File operation errors

**TorahAnytime Command Logs**:
- Fetch parameters
- API errors
- Duplicate detections
- Media validation failures
- Channel matching results (with similarity scores)
- Category matching details
- Save confirmations
- Final summary statistics

### Limitations of Current Logging
1. **Not Persistent**: Logs not saved to database, only to files/console
2. **No Execution History**: Can't view past executions in admin panel
3. **No Execution Records**: No tracking of when commands ran
4. **No Statistics Storage**: Stats are output only, not stored
5. **No Failure Tracking**: Failed videos not tracked separately
6. **No Video Tracking**: No way to see which videos were added in which execution
7. **No Schedule Information**: Can't tell if command ran automatically or manually
8. **No Rollback History**: Can't review what was added in a specific run

---

## 7. FIREBASE FIRESTORE STRUCTURE

### Collections Schema

#### all_videos Collection
```
all_videos/
├── [Document ID]/
│   ├── id (String): Firestore document ID
│   ├── category (String): "Torah Classes", etc.
│   ├── channelID (String): Firestore channel document ID
│   ├── channelImage (String): URL
│   ├── channelName (String): "Hidabroot (English)"
│   ├── isMp4 (Boolean): true if video_url exists
│   ├── isPublic (Boolean): true
│   ├── language (String): "Hebrew", "English", etc.
│   ├── thumbNail (String): URL
│   ├── uploadTime (Timestamp): When added to Firestore
│   ├── videoTitle (String): Title
│   ├── videoURL (String): URL to video (S3 for YouTube, API for TA)
│   ├── audioURL (String): URL to audio (TorahAnytime only)
│   ├── videoduration (Integer): Milliseconds
│   ├── views (Integer): Fake view count
│   ├── ta (Boolean): false=YouTube, true=TorahAnytime
│   ├── youtube_video_id (String): YouTube video ID (YouTube only)
│   ├── ta_lecture_id (String): TorahAnytime lecture ID (TA only)
│   ├── speaker_name (String): Speaker name (TA only)
│   └── date_recorded (String): Recording date (TA only)
```

#### channels Collection
```
channels/
├── [Document ID]/
│   ├── channelname (String): Channel display name
│   ├── profileurl (String): Channel avatar URL
│   ├── recentUploadTime (Timestamp): Last video upload time
│   ├── recentvideoslist (Array): [videoData object]
│   └── ... other fields
```

#### categories Collection
```
categories/
├── [Document ID]/
│   ├── name (String): Category name
│   └── ... other fields
```

---

## 8. COMMAND EXECUTION FLOW DIAGRAMS

### YouTube Fetch Flow
```
Start Command
  ↓
For Each YouTube Channel:
  ├→ Fetch 10 latest videos from YouTube API
  │  ├→ No videos? Skip and sleep 60s
  │  └→ Has videos? Continue
  │
  ├→ For Each Video:
  │  ├→ Check Laravel DB for duplicate
  │  ├→ Check Firestore for duplicate
  │  ├→ Download MP4 via yt-dlp
  │  │  └→ Download failed? Skip to next video
  │  │
  │  ├→ Upload to S3
  │  │  └→ Upload failed? Skip to next video
  │  │
  │  ├→ Get channel metadata from Firestore
  │  │  └→ Not found? Skip to next video
  │  │
  │  ├→ Get video duration (FFmpeg)
  │  │
  │  ├→ Save to Laravel DB
  │  ├→ Save to Firestore
  │  ├→ Update channel's recent videos
  │  ├→ Delete temp MP4 file
  │  └→ Log success
  │
  └→ Sleep 60s before next channel
     (except last channel)

End Command
```

### TorahAnytime Fetch Flow
```
Start Command
  ↓
Fetch lectures from TorahAnytime API
  ├→ API error? Exit
  └→ API success? Continue
  
Load all channels from Firestore
Load all categories from Firestore
  ↓
For Each Lecture:
  ├→ Check Laravel DB for duplicate (external_id)
  ├→ Check Firestore for duplicate (ta_lecture_id)
  ├→ Has video_url OR audio_url?
  │  └→ No media? Skip to next lecture
  │
  ├→ Extract speaker full name
  ├→ Multi-stage channel matching:
  │  ├→ Stage 1: Exact Hebrew map match?
  │  ├→ Stage 2: Exact English name match?
  │  ├→ Stage 3: Similarity match (Hebrew map)?
  │  ├→ Stage 4: Similarity match (direct channels)?
  │  └→ No good match? Skip to next lecture
  │
  ├→ Match category (default: "Torah Classes")
  │
  ├→ If NOT dry-run:
  │  ├→ Save to Laravel DB (lectures table)
  │  ├→ Save to Firestore (all_videos)
  │  ├→ Update channel's recent videos
  │  └→ Log success
  │
  └→ If dry-run:
     └→ Log what WOULD be saved

Log final statistics
End Command
```

---

## 9. KEY INTEGRATION POINTS

### Where Videos Get Saved
1. **Laravel Database**:
   - YoutubeVideo model → youtube_videos table
   - Lecture model → lectures table
   - Both created immediately after validation

2. **Firestore**:
   - all_videos collection → Document with full metadata
   - channels collection → Updates recentUploadTime and recentvideoslist
   - Both updated after Laravel save

3. **External Storage**:
   - YouTube videos: Uploaded to AWS S3 via CloudFront CDN
   - TorahAnytime: Uses direct API URLs (no local storage)

### Duplicate Detection Strategy
1. **YouTube**: Check `youtube_videos.youtube_video_id` and `all_videos.youtube_video_id`
2. **TorahAnytime**: Check `lectures.external_id` and `all_videos.ta_lecture_id`

### Error Handling
- YouTube download failures: Skip video, log error, continue
- S3 upload failures: Skip video, log error, continue
- Firestore save failures: Error but continues (data may be partially saved)
- TorahAnytime API failures: Exit command immediately
- Channel matching failures (TA): Skip lecture to prevent misassignment

---

## 10. IMPORTANT NOTES

### S3 Upload Path Structure
- **Format**: `{channelID}/videos/{docID}.mp4`
- **Example**: `6CnTy00NyELhySLv8NMc/videos/5JnKMOPqL2xYZaBcDeFgH.mp4`
- **Base URL**: From config `filesystems.disks.s3_videos.custom_url`
- **Result**: CloudFront CDN URL

### FFmpeg Duration Extraction
- **Command**: `ffmpeg -i {file} 2>&1 | grep Duration | awk '{print $2}' | tr -d ,`
- **Format**: HH:MM:SS.mm
- **Conversion**: To milliseconds for storage

### Rate Limiting
- YouTube: 60-second sleep between channels
- TorahAnytime: No rate limiting (single API call)

### Cookies for YouTube
- Location: `app/Console/Commands/cookies.txt` (gitignored)
- Purpose: Authentication for yt-dlp downloads
- Prevents blocking for automated access

### DateTime vs Timestamp Handling
- **Laravel**: Uses Carbon/DateTime objects
- **Firestore**: Converts to RFC 3339 format with microseconds
- **Flutter**: Expects Firestore Timestamp type
- **Current Format**: `Y-m-d\TH:i:s.u\Z` (e.g., "2025-01-15T14:30:00.123456Z")

---

## 11. NEXT STEPS FOR IMPLEMENTATION

To create the command execution logs view in the admin panel, you will need to:

1. **Create Database Tables** for execution history and video tracking
2. **Modify Command Classes** to persist execution logs
3. **Create Controller** for command logs management
4. **Create Views** to display execution history in admin panel
5. **Create Routes** to access the logs interface

See `COMMAND_LOGS_IMPLEMENTATION.md` for the detailed implementation plan.
