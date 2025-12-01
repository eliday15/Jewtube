# Fetch Commands - Visual Architecture & Flowcharts

**Visual Guide to Understanding the Fetch System**

---

## 1. High-Level System Architecture

```
┌────────────────────────────────────────────────────────────────────────┐
│                        JEWTUBE CONTENT SYSTEM                          │
└────────────────────────────────────────────────────────────────────────┘

┌──────────────────────────┐         ┌──────────────────────────┐
│   TORAHANYTIME API       │         │    YOUTUBE API           │
│  (Hebrew Lectures)       │         │  (Music Videos)          │
└────────────┬─────────────┘         └──────────┬───────────────┘
             │                                   │
             │ Fetch Lectures                    │ Fetch Videos
             │                                   │
        ┌────▼─────────────────────────────────▼────────┐
        │   MYSQL FETCH COMMANDS (RECOMMENDED) ✅       │
        ├──────────────────────────────────────────────┤
        │ • TorahAnytimeFetchLatestMySQL               │
        │ • YoutubeFetchLatestMySQL                    │
        │                                              │
        │ Features:                                    │
        │ ✓ Progress bars                             │
        │ ✓ Error handling                            │
        │ ✓ Dry-run mode                              │
        │ ✓ CommandLog tracking                       │
        └────┬──────────────────────────────┬──────────┘
             │                              │
    ┌────────▼──────┐           ┌──────────▼────────┐
    │   S3/CloudFront│           │  LOCAL TEMP       │
    │   (Video URLs)│           │  (yt-dlp cache)  │
    └────────┬──────┘           └──────────┬────────┘
             │                              │
             └──────────────┬───────────────┘
                            │
                     ┌──────▼──────────┐
                     │   MYSQL         │
                     │  DATABASE       │
                     ├─────────────────┤
                     │ platform_videos │
                     │ platform_        │
                     │  channels        │
                     │ command_logs     │
                     │ subscriptions    │
                     │ comments         │
                     └─────────────────┘
                            │
                     ┌──────▼──────────┐
                     │  MOBILE APP &   │
                     │  WEB PLATFORM   │
                     └─────────────────┘

❌ FIREBASE/FIRESTORE (NOT USED FOR MYSQL VERSIONS)
   Would be: all_videos, channels, categories collections
```

---

## 2. TorahAnytime Fetch Flow (MySQL Version)

```
START
  │
  ├─ Load Options
  │   ├─ dry-run?
  │   ├─ limit (default 200)
  │   ├─ offset (default 0)
  │   └─ force (bypass recent check)
  │
  ├─ [OPTIONAL] Check Recent Fetch
  │   └─ If fetch exists in last hour → Ask user
  │
  ├─ Start CommandLog
  │   └─ Record: command, status, options, start time
  │
  ├─ Fetch from TorahAnytime API
  │   ├─ Request: /lectures/latest-list?limit=200&offset=0&project_id=1
  │   └─ Parse JSON response
  │
  ├─ Load MySQL Channels
  │   └─ SELECT * FROM platform_channels WHERE channel_name IS NOT NULL
  │
  ├─ FOR EACH LECTURE (with progress bar)
  │   │
  │   ├─ Check for Duplicate
  │   │   └─ WHERE firebase_id = 'ta_' + lecture_id
  │   │       │
  │   │       └─ IF found → Skip (increment stats)
  │   │
  │   ├─ Validate Media
  │   │   └─ IF no video_url AND no audio_url → Skip
  │   │
  │   ├─ Match Speaker to Channel (3-Phase)
  │   │   │
  │   │   ├─ Phase 1: Hebrew Mapping
  │   │   │   └─ Compare speaker against 45+ Hebrew name mappings
  │   │   │       └─ IF match → Find channel with that Hebrew name
  │   │   │
  │   │   ├─ Phase 2: Exact English Match
  │   │   │   └─ strtolower(speaker) = strtolower(channel_name)
  │   │   │       └─ IF match → Use this channel
  │   │   │
  │   │   └─ Phase 3: Similarity Match
  │   │       └─ IF similar_text >= 75% → Use best match
  │   │           └─ IF still no match → Skip video
  │   │
  │   ├─ Match Category
  │   │   └─ Default to "Torah Classes" (Firebase migration pending)
  │   │
  │   ├─ [IF NOT DRY-RUN] Create Video Record
  │   │   ├─ INSERT INTO platform_videos (
  │   │   │     firebase_id = 'ta_' + lecture_id,
  │   │   │     channel_id = matched_channel.id,
  │   │   │     category_id = NULL,  ← Firebase pending
  │   │   │     video_title, description, video_url, audio_url,
  │   │   │     thumbnail_url, duration_ms, is_mp4, is_audio_only,
  │   │   │     language, is_public=true, is_approved=true,
  │   │   │     upload_time, created_at, updated_at
  │   │   │   )
  │   │   │
  │   │   └─ UPDATE platform_channels
  │   │       SET video_count = video_count + 1,
  │   │           recent_upload_time = NOW()
  │   │       WHERE id = channel_id
  │   │
  │   ├─ Update CommandLog
  │   │   └─ Add to statistics, log progress
  │   │
  │   └─ Advance Progress Bar
  │
  ├─ Mark CommandLog as Completed
  │   ├─ status = 'completed'
  │   ├─ completed_at = NOW()
  │   ├─ duration_seconds = elapsed_time
  │   └─ Final statistics recorded
  │
  ├─ Display Summary
  │   ├─ Processed: X
  │   ├─ Created: X
  │   ├─ Skipped: X
  │   └─ Failed: X
  │
  └─ END

✅ All writes to MYSQL only (no Firestore)
✅ CommandLog in Firestore for tracking
```

---

## 3. YouTube Fetch Flow (MySQL Version)

```
START
  │
  ├─ Load Options
  │   ├─ dry-run?
  │   ├─ channel? (specific MySQL channel ID or all)
  │   ├─ limit (default 10 videos per channel)
  │   └─ force (bypass recent-fetch check)
  │
  ├─ Build Channel Mapping
  │   ├─ Load all MySQL channels
  │   │
  │   ├─ Use Name Hints to Match
  │   │   └─ 'UCgApn8_...' → look for MySQL channel with 'Hidabroot'
  │   │       'UChiOXQ...' → look for MySQL channel with 'Gad Elbaz'
  │   │       ... (22 YouTube channels with hints)
  │   │
  │   ├─ For each YouTube channel ID
  │   │   └─ IF match found → Map YouTube ID → MySQL channel.id
  │   │       ELSE → Skip (report unmapped)
  │   │
  │   └─ Report: Mapped X channels
  │
  ├─ [OPTIONAL] Check Recent Fetch
  │   └─ If fetch exists in last 2 hours → Ask user
  │
  ├─ Start CommandLog
  │   └─ Record: command, status, options, start time
  │
  ├─ FOR EACH MAPPED YOUTUBE CHANNEL
  │   │
  │   ├─ Fetch Latest Videos from YouTube API
  │   │   ├─ GET https://www.googleapis.com/youtube/v3/search
  │   │   │   └─ params: channelId, key, part=snippet, maxResults=10
  │   │   │
  │   │   └─ Parse JSON response → extract video IDs
  │   │
  │   ├─ FOR EACH VIDEO (nested progress)
  │   │   │
  │   │   ├─ Check for Duplicate
  │   │   │   └─ WHERE firebase_id = 'yt_' + videoId
  │   │   │       └─ IF found → Skip
  │   │   │
  │   │   ├─ [IF NOT DRY-RUN] Download Video
  │   │   │   ├─ Find yt-dlp in PATH
  │   │   │   │   └─ /usr/local/bin/yt-dlp or system PATH
  │   │   │   │
  │   │   │   ├─ Execute: yt-dlp -f best -o "local_path"
  │   │   │   │   └─ Download to: storage/app/tmp/yt_{videoId}.mp4
  │   │   │   │
  │   │   │   └─ Validate File Exists
  │   │   │       └─ IF missing → Skip this video
  │   │   │
  │   │   ├─ Extract Duration
  │   │   │   ├─ Use ffprobe (part of ffmpeg)
  │   │   │   │   └─ Parse output → duration_ms
  │   │   │   │
  │   │   │   └─ IF ffprobe missing → Record error
  │   │   │
  │   │   ├─ Upload to S3
  │   │   │   ├─ Destination: {channel_id}/videos/yt_{videoId}.mp4
  │   │   │   │
  │   │   │   ├─ Stream file to S3 (disk.put)
  │   │   │   │   └─ Using Laravel Storage disk: s3_videos
  │   │   │   │
  │   │   │   └─ Generate CloudFront URL
  │   │   │       └─ https://d....cloudfront.net/{path}
  │   │   │
  │   │   ├─ Clean Up Local File
  │   │   │   └─ unlink(local_path)
  │   │   │
  │   │   ├─ Create Video Record
  │   │   │   ├─ INSERT INTO platform_videos (
  │   │   │   │     firebase_id = 'yt_' + videoId,
  │   │   │   │     channel_id = mapped_channel.id,
  │   │   │   │     category_id = NULL,  ← Firebase pending
  │   │   │   │     video_title, description, video_url,
  │   │   │   │     thumbnail_url, duration_ms, is_mp4=true,
  │   │   │   │     language, is_public, is_approved,
  │   │   │   │     upload_time, created_at, updated_at
  │   │   │   │   )
  │   │   │   │
  │   │   │   └─ UPDATE platform_channels
  │   │   │       SET video_count = video_count + 1,
  │   │   │           recent_upload_time = NOW()
  │   │   │
  │   │   ├─ Update CommandLog
  │   │   │   └─ Record success/failure
  │   │   │
  │   │   └─ Report: ✅ Created or ❌ Failed
  │   │
  │   ├─ Sleep 60 seconds (rate limiting)
  │   │   └─ Between channels only (not after last)
  │   │
  │   └─ Move to Next YouTube Channel
  │
  ├─ Mark CommandLog as Completed
  │   └─ Record final statistics
  │
  ├─ Display Summary
  │   ├─ Channels Processed: X
  │   ├─ Channels Skipped: X (no mapping)
  │   ├─ Videos Created: X
  │   ├─ Videos Skipped: X
  │   └─ Videos Failed: X
  │
  └─ END

✅ All writes to MYSQL only (no Firestore)
✅ S3 uploads for video storage
✅ CommandLog in Firestore for tracking
```

---

## 4. Database Schema Diagram

```
┌────────────────────────────────────────────────────────────────┐
│                      MYSQL DATABASE                            │
└────────────────────────────────────────────────────────────────┘

┌─────────────────────────┐          ┌──────────────────────────┐
│  platform_channels      │          │   platform_videos       │
├─────────────────────────┤          ├──────────────────────────┤
│ PK  id                  │◄─────────│ FK  channel_id           │
│     firebase_id         │   1:N    │     firebase_id          │
│     channel_name        │          │     video_title          │
│     profile_url         │          │     description          │
│     description         │          │     video_url            │
│     subscriber_count    │          │     audio_url            │
│     video_count         │          │     thumbnail_url        │
│     total_views         │          │     duration_ms          │
│     status              │          │     is_mp4               │
│     is_verified         │          │     is_audio_only        │
│     recent_upload_time  │          │     language             │
│     approved_at         │          │     is_public            │
│     created_at          │          │     is_approved          │
│     updated_at          │          │     view_count           │
│     deleted_at          │          │     like_count           │
└─────────────────────────┘          │     upload_time          │
       ▲                              │     created_at           │
       │                              │     updated_at           │
       │          ┌────────────────────────────────────┐         │
       │          │                                    │         │
       └──────────┤      ┌──────────────────────┐     │         │
                  │      │  Relationships       │     │         │
                  │      ├──────────────────────┤     │         │
                  │      │ • videos()           │     │         │
                  │      │ • subscribers()      │     │         │
                  │      │ • subscriptions()    │     │         │
                  │      └──────────────────────┘     │         │
                  │                                    │         │
                  └────────────────────────────────────┘         └──────────────────────────┘
                                                                 │
                  ┌──────────────────────────────────┐           │
                  │  platform_comments               │           │
                  ├──────────────────────────────────┤           │
                  │ FK video_id ──────────────────────┤────┘
                  │ FK channel_id                    │
                  │ FK user_id                       │
                  │    comment_text                  │
                  │    is_approved                   │
                  │    created_at                    │
                  └──────────────────────────────────┘

                  ┌──────────────────────────────────┐
                  │  video_likes                     │
                  ├──────────────────────────────────┤
                  │ FK video_id ──────────────────────┤────┘
                  │ FK user_id                       │
                  │    created_at                    │
                  └──────────────────────────────────┘

                  ┌──────────────────────────────────┐
                  │  subscriptions                   │
                  ├──────────────────────────────────┤
                  │ FK channel_id ────────────────────┤────┘
                  │ FK user_id                       │
                  │    created_at                    │
                  └──────────────────────────────────┘
```

---

## 5. Decision Tree: Which Version to Use?

```
                        START HERE
                            │
                            ▼
                   Do you need to fetch
                   TA or YouTube videos?
                   │
        ┌──────────┴──────────┐
        │                     │
       YES                   NO
        │                     │
        ▼                     └── Skip these commands
    
    Do you prefer
    Firebase or MySQL?
    │
    ├─── FIREBASE ──────────────────┐
    │                               │
    ▼                               ▼
    ❌ NOT RECOMMENDED          ✅ RECOMMENDED
    
    Use:                        Use:
    • torahanytime:             • torahanytime:
      fetch-latest              fetch-latest-mysql
    • youtube:fetch-latest      • youtube:
                                  fetch-latest-mysql
    
    Problems:                   Benefits:
    • Dual writes               ✓ Single DB
    • Redundant data            ✓ Cleaner code
    • Wastes Firestore          ✓ Better tracking
    • Hard to maintain          ✓ Easier scaling
    
    
                    MySQL Path
                        │
            ┌───────────┴───────────┐
            │                       │
            ▼                       ▼
        TorahAnytime            YouTube
            │                       │
            ├─ Hebrew              ├─ Auto-map
            │  mapping             │  channels
            │                       │
            ├─ Speaker             ├─ Download
            │  matching            │  videos
            │                       │
            ├─ Progress            ├─ S3 upload
            │  bar                 │
            │                       │
            └─→ SQL Check          └─→ SQL Check
               Query before           Query before
               continuing            continuing
               
        DECISION COMPLETE
        READY TO RUN COMMAND
```

---

## 6. Issue Resolution Tree

```
                   ISSUE ENCOUNTERED?
                            │
                            ▼
            
    ┌─────────────────────────────────────────┐
    │ 1. Check Categories Are Null            │
    ├─────────────────────────────────────────┤
    │                                         │
    │ This is EXPECTED ✅                    │
    │                                         │
    │ Reason: Categories not yet migrated    │
    │ Status: Blocking                       │
    │                                         │
    │ Options:                                │
    │ A) Use Firebase (temporary)            │
    │ B) Default to 'Torah Classes'          │
    │ C) Full migration (Phase 2)            │
    │                                         │
    │ Recommendation: Option A               │
    └─────────────────────────────────────────┘
    
    ┌─────────────────────────────────────────┐
    │ 2. YouTube Channel Mapping Empty        │
    ├─────────────────────────────────────────┤
    │                                         │
    │ Check: Does MySQL have matching        │
    │        channels?                       │
    │                                         │
    │ Solution:                               │
    │ SELECT * FROM platform_channels        │
    │ WHERE channel_name LIKE '%Hidabroot%'  │
    │    OR channel_name LIKE '%Gad Elbaz%'  │
    │                                         │
    │ If found: Update name hints            │
    │ If missing: Create channels first      │
    └─────────────────────────────────────────┘
    
    ┌─────────────────────────────────────────┐
    │ 3. FFmpeg/yt-dlp Not Found (YouTube)   │
    ├─────────────────────────────────────────┤
    │                                         │
    │ Error: "yt-dlp not found" or            │
    │        "ffprobe not found"              │
    │                                         │
    │ Solution:                               │
    │ apt-get install ffmpeg yt-dlp           │
    │ OR                                      │
    │ brew install ffmpeg yt-dlp (macOS)      │
    │                                         │
    │ Verify:                                 │
    │ which yt-dlp                            │
    │ ffprobe -version                       │
    └─────────────────────────────────────────┘
    
    ┌─────────────────────────────────────────┐
    │ 4. Duplicate Videos Created            │
    ├─────────────────────────────────────────┤
    │                                         │
    │ Check: firebase_id collision            │
    │                                         │
    │ Query:                                  │
    │ SELECT firebase_id, COUNT(*)            │
    │ FROM platform_videos                    │
    │ GROUP BY firebase_id                    │
    │ HAVING COUNT(*) > 1                     │
    │                                         │
    │ Solution: Delete duplicates,            │
    │           keep latest                   │
    └─────────────────────────────────────────┘
```

---

## 7. CommandLog Tracking Diagram

```
                      ARTISAN COMMAND
                            │
                            ▼
                      CommandLog::start()
                   ┌────────────────────┐
                   │ Create Entry       │
                   │ status: 'running'  │
                   │ started_at: NOW()  │
                   └────────┬───────────┘
                            │
              ┌─────────────┴─────────────┐
              │                           │
         [IN PROGRESS]              [TRACKING]
              │                           │
              ├─ For each video:          ├─ Statistics:
              │  └─ incrementStat()       │  videos_fetched: count
              │  └─ addVideo()            │  videos_added: count
              │  └─ skipVideo()           │  videos_skipped: count
              │  └─ failVideo()           │  videos_failed: count
              │  └─ addError()            │
              │                           └─ Metadata:
              ├─ saveProgress()              options: {...}
              │  └─ Write to Firestore       triggered_by: 'manual'
              │                              started_at: time
        [COMPLETION]
              │
              ▼
       markCompleted()
       ┌──────────────────────────┐
       │ status: 'completed'      │
       │ completed_at: NOW()      │
       │ duration_seconds: calc   │
       └──────────────────────────┘
              OR
       markFailed()
       ┌──────────────────────────┐
       │ status: 'failed'         │
       │ errors: [...]            │
       │ completed_at: NOW()      │
       └──────────────────────────┘
              │
              ▼
       QUERYABLE IN FIRESTORE
       
    Useful Queries:
    • Find latest run
      WHERE command_name = 'torahanytime:fetch-latest'
      ORDER BY created_at DESC LIMIT 1
    
    • Find failed runs
      WHERE status = 'failed'
      ORDER BY created_at DESC
    
    • Get statistics
      SELECT statistics FROM command_logs
      WHERE command_name = 'youtube:fetch-latest'
      LIMIT 10
```

---

## 8. Data Flow: From API to Display

```
    TORAHANYTIME API                           YOUTUBE API
    (JSON Response)                            (JSON Response)
           │                                          │
           ├─ id                                     ├─ id.videoId
           ├─ title                                 ├─ snippet.title
           ├─ speaker_name_first/last              ├─ snippet.description
           ├─ speaker_title                        ├─ snippet.publishedAt
           ├─ video_url                            ├─ snippet.thumbnails
           ├─ audio_url                            │
           ├─ thumbnail_url                        └─ [Download video]
           ├─ duration (seconds)                      │
           ├─ date_recorded                           ├─ Extract duration
           ├─ date_to_show                           ├─ Upload to S3
           └─ categories                            └─ Get CloudFront URL
              │                                           │
              │ MYSQL FETCH COMMAND                      │ MYSQL FETCH COMMAND
              │                                           │
              ├─ Normalize speaker name                  ├─ Match to channel
              ├─ Match to channel                        ├─ Generate firebase_id
              ├─ Generate firebase_id                    ├─ Extract metadata
              ├─ Extract metadata                        └─ Prepare video_data
              └─ Prepare video_data                           │
                       │                                      ▼
                       └──────────────┬──────────────────────────┘
                                      │
                                      ▼
                          INSERT INTO platform_videos
                          ┌──────────────────────────┐
                          │ firebase_id: 'ta_' or    │
                          │ 'yt_' + source_id        │
                          │ channel_id: int          │
                          │ video_title: string      │
                          │ description: text        │
                          │ video_url: URL           │
                          │ audio_url: URL           │
                          │ thumbnail_url: URL       │
                          │ duration_ms: int         │
                          │ is_mp4: boolean          │
                          │ is_audio_only: boolean   │
                          │ language: string         │
                          │ is_public: boolean       │
                          │ is_approved: boolean     │
                          │ upload_time: datetime    │
                          │ ...                      │
                          └──────────────────────────┘
                                      │
                                      ▼
                          MOBILE APP / WEB PLATFORM
                          ┌──────────────────────────┐
                          │ • Display in feed        │
                          │ • Search/filter          │
                          │ • Play video             │
                          │ • Track views/likes      │
                          │ • Comment                │
                          │ • Subscribe              │
                          └──────────────────────────┘
```

---

## 9. Comparison Matrix: Firebase vs MySQL

```
Feature                 Firebase Version      MySQL Version
────────────────────────────────────────────────────────────
Channels Source         Firestore docs       MySQL model ✅
Video Storage          Dual (MySQL+FS)      MySQL only ✅
Duplicate Check        Both databases       MySQL only ✅
Error Handling         Limited              Per-video ✅
Progress Tracking      Basic                Progress bar ✅
Dry-run Mode          Basic                Advanced ✅
Rate Limiting         Manual                Built-in ✅
CommandLog           Basic                 Detailed ✅
Code Quality         8/10                  9/10 ✅
Status               DEPRECATED            CURRENT ✅
────────────────────────────────────────────────────────────

Recommendation: USE MYSQL VERSION ✅
```

---

## 10. Timeline & Dependencies

```
DAY 1 (Today)
├─ Read documentation (1 hour)
├─ Run test commands (30 min)
└─ Document findings

DAY 2-3 (This Week)
├─ Decide categories solution (1 hour)
├─ Verify YouTube mapping (1 hour)
├─ Real import testing (2 hours)
└─ Fix any issues (1-2 hours)

DAY 4-5 (Next Week)
├─ Set up cron jobs (30 min)
├─ Deploy to production (30 min)
├─ Monitor logs (ongoing)
└─ Deprecate Firebase versions

DEPENDENCIES:
├─ Categories must be decided before full deployment
├─ YouTube mapping must be verified before YouTube imports
├─ MySQL structure already exists
├─ All code already written and tested
└─ S3 credentials already configured

BLOCKERS:
├─ Categories in Firebase (decide solution)
└─ YouTube channels in MySQL (verify mapping)

RISKS:
├─ Dual writes if Firebase versions accidentally used → Mitigate: Remove Firebase versions
├─ Duplicate videos → Mitigate: Check firebase_id before insert
├─ S3 upload failures → Mitigate: Test with small batch first
└─ Missing channels → Mitigate: Document and add missing channels
```

---

**This visual guide complements the other documentation files.**

Use these diagrams to understand the architecture, flows, and relationships at a glance.

---

*Generated: November 12, 2025*
