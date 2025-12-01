# Firebase Cloud Functions → Laravel Migration Visual Summary

```
┌─────────────────────────────────────────────────────────────────┐
│                   CURRENT ARCHITECTURE                           │
│                  (Firebase Cloud Functions)                      │
└─────────────────────────────────────────────────────────────────┘

                         ┌──────────────┐
                         │ Flutter App  │
                         │  (Mobile)    │
                         └──────┬───────┘
                                │
                    ┌───────────┼───────────┐
                    │           │           │
                    ▼           ▼           ▼
         ┌──────────────┐ ┌─────────┐ ┌──────────────┐
         │ Converter    │ │  Push   │ │Main Functions│
         │  Server      │ │  Notif  │ │  (14 funcs)  │
         │ (1 function) │ │(1 func) │ │              │
         └──────┬───────┘ └────┬────┘ └──────┬───────┘
                │              │              │
                │              │              │
         ┌──────▼──────────────▼──────────────▼───────┐
         │                                             │
         │         Firebase Services                   │
         │  ┌─────────┐  ┌─────────┐  ┌──────────┐   │
         │  │Firestore│  │   FCM   │  │   Auth   │   │
         │  └─────────┘  └─────────┘  └──────────┘   │
         │                                             │
         └─────────────────────────────────────────────┘
                         │
         ┌───────────────┼───────────────┐
         │               │               │
         ▼               ▼               ▼
    ┌────────┐    ┌──────────┐    ┌──────────┐
    │ Algolia│    │  AWS S3  │    │CloudFront│
    │ Search │    │ Storage  │    │   CDN    │
    └────────┘    └──────────┘    └──────────┘


┌─────────────────────────────────────────────────────────────────┐
│                   TARGET ARCHITECTURE                            │
│                  (Laravel + Queue Workers)                       │
└─────────────────────────────────────────────────────────────────┘

                         ┌──────────────┐
                         │ Flutter App  │
                         │  (Mobile)    │
                         └──────┬───────┘
                                │
                    ┌───────────▼───────────┐
                    │                       │
                    │   Laravel Backend     │
                    │   ┌───────────────┐   │
                    │   │ HTTP API      │   │
                    │   │ Controllers   │   │
                    │   └───────┬───────┘   │
                    │           │           │
                    │   ┌───────▼───────┐   │
                    │   │  Services     │   │
                    │   │  - Algolia    │   │
                    │   │  - FCM        │   │
                    │   │  - AWS        │   │
                    │   │  - FFmpeg     │   │
                    │   └───────┬───────┘   │
                    │           │           │
                    │   ┌───────▼───────┐   │
                    │   │ Model Events  │   │
                    │   │ (Eloquent)    │   │
                    │   └───────┬───────┘   │
                    │           │           │
                    │   ┌───────▼───────┐   │
                    │   │  Queue Jobs   │   │
                    │   │  (Background) │   │
                    │   └───────┬───────┘   │
                    │           │           │
                    └───────────┼───────────┘
                                │
                ┌───────────────┼───────────────┐
                │               │               │
                ▼               ▼               ▼
         ┌──────────┐    ┌──────────┐    ┌──────────┐
         │  MySQL/  │    │  Redis   │    │Supervisor│
         │PostgreSQL│    │  Queue   │    │ Workers  │
         └────┬─────┘    └──────────┘    └──────────┘
              │
              │
         ┌────▼─────────────────────────────────────┐
         │                                           │
         │         External Services                 │
         │  ┌─────────┐  ┌─────────┐  ┌──────────┐ │
         │  │ Algolia │  │   FCM   │  │  AWS S3  │ │
         │  │ Search  │  │  (Push) │  │CloudFront│ │
         │  └─────────┘  └─────────┘  └──────────┘ │
         │                                           │
         └───────────────────────────────────────────┘


┌─────────────────────────────────────────────────────────────────┐
│                  FUNCTION MAPPING OVERVIEW                       │
└─────────────────────────────────────────────────────────────────┘

┌─────────────────────────────────┬─────────────────────────────────┐
│     FIREBASE CLOUD FUNCTION     │      LARAVEL EQUIVALENT         │
├─────────────────────────────────┼─────────────────────────────────┤
│                                 │                                 │
│ HTTP TRIGGERS                   │ API ROUTES + JOBS               │
│ ─────────────                   │ ─────────────                   │
│                                 │                                 │
│ convertToMp3                    │ POST /api/convert-to-mp3        │
│ (Video → MP3 conversion)        │ → ConvertVideoToMp3 Job         │
│                                 │                                 │
│ addAllVideoCollectionDataTo     │ POST /api/reindex-videos        │
│ Algolia                         │ → BulkReindexVideos             │
│                                 │                                 │
│ deletePathAWS                   │ DELETE /api/aws/delete-file     │
│                                 │ → AwsStorageService             │
│                                 │                                 │
│ updateChannelAvatar             │ DELETE /api/channel/avatar      │
│                                 │ → AwsStorageService             │
│                                 │                                 │
├─────────────────────────────────┼─────────────────────────────────┤
│                                 │                                 │
│ FIRESTORE TRIGGERS              │ MODEL EVENTS                    │
│ ──────────────────              │ ────────────                    │
│                                 │                                 │
│ users/{id}.onCreate             │ User::created event             │
│ → Index to Algolia              │ → IndexUserToAlgolia Job        │
│                                 │                                 │
│ users/{id}.onUpdate             │ User::updated event             │
│ → Update Algolia                │ → IndexUserToAlgolia Job        │
│                                 │                                 │
│ users/{id}.onDelete             │ User::deleted event             │
│ → Delete from Algolia           │ → DeleteUserFromAlgolia         │
│                                 │                                 │
│ all_videos/{id}.onCreate        │ Video::created event            │
│ → Index to Algolia              │ → IndexVideoToAlgolia Job       │
│ → Notify admins                 │ → NotifyAdmins Job              │
│                                 │                                 │
│ all_videos/{id}.onUpdate        │ Video::updated event            │
│ → Update Algolia                │ → IndexVideoToAlgolia Job       │
│ → If approved: notify subs      │ → NotifyChannelSubscribers Job  │
│                                 │                                 │
│ all_videos/{id}.onDelete        │ Video::deleted event            │
│ → Delete from Algolia           │ → DeleteVideoFromAlgolia        │
│ → Delete S3 files               │ → CleanupVideoFiles Job         │
│ → Clear CloudFront cache        │                                 │
│                                 │                                 │
│ channels/{id}.onCreate          │ Channel::created event          │
│ → Send notification             │ → (Optional) Notification       │
│                                 │                                 │
│ channels/{id}.onDelete          │ Channel::deleted event          │
│ → Delete all videos             │ → Cascade delete videos         │
│ → Delete S3 files               │ → CleanupChannelFiles Job       │
│                                 │                                 │
└─────────────────────────────────┴─────────────────────────────────┘


┌─────────────────────────────────────────────────────────────────┐
│                 BUSINESS LOGIC FLOW COMPARISON                   │
└─────────────────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────────────────┐
│ SCENARIO 1: Video Approval & Subscriber Notification             │
└──────────────────────────────────────────────────────────────────┘

CURRENT (Firebase):
─────────────────

  Admin approves video (sets isPublic = true)
              │
              ▼
  Firestore update triggers
  updateVideoData function
              │
              ▼
  Function detects isPublic change
              │
              ▼
  Fetches channel document
              │
              ▼
  Gets subscriberlist array
              │
              ▼
  For each subscriber:
    - Fetch user document
    - Get FCM tokens
    - Send notification via FCM
              │
              ▼
  Update Algolia indexes


TARGET (Laravel):
──────────────────

  Admin approves video (sets is_public = true)
              │
              ▼
  Video::updated event fires
              │
              ▼
  Eloquent detects is_public changed
              │
              ▼
  Dispatches 2 jobs to queue:
    - IndexVideoToAlgolia
    - NotifyChannelSubscribers
              │
              ├──────────────────────────┐
              ▼                          ▼
  IndexVideoToAlgolia Job    NotifyChannelSubscribers Job
    - Updates Algolia          - Queries subscriptions table
                               - Eager loads user FCM tokens
                               - Chunks into 500-token batches
                               - Sends via FCM service
              │                          │
              ▼                          ▼
          [DONE]                     [DONE]


┌──────────────────────────────────────────────────────────────────┐
│ SCENARIO 2: Video Deletion & Cleanup                             │
└──────────────────────────────────────────────────────────────────┘

CURRENT (Firebase):
─────────────────

  Video deleted from Firestore
              │
              ▼
  onVideoRecordDeleted function triggers
              │
              ├────────────────────┬──────────────┐
              ▼                    ▼              ▼
  Delete from           Fetch AWS creds    Construct S3 keys
  Algolia               from Firestore      - video path
                                           - thumbnail path
                                           - audio path
              │                    │              │
              └────────────────────┴──────────────┘
                              │
                              ▼
                  Delete files from S3
                              │
                              ▼
              Invalidate CloudFront cache


TARGET (Laravel):
──────────────────

  Video deleted from database
              │
              ▼
  Video::deleted event fires
              │
              ▼
  Dispatches 2 jobs:
    - DeleteVideoFromAlgolia (sync)
    - CleanupVideoFiles (queued)
              │
              ├────────────────────────┐
              ▼                        ▼
  DeleteVideoFromAlgolia     CleanupVideoFiles Job
    - Algolia::delete()        - Uses S3 credentials from .env
                               - Deletes video file
                               - Deletes thumbnail
                               - Deletes audio file
                               - Invalidates CloudFront cache
              │                        │
              ▼                        ▼
          [DONE]                   [DONE]


┌──────────────────────────────────────────────────────────────────┐
│ SCENARIO 3: MP3 Conversion for Audio-Only Playback              │
└──────────────────────────────────────────────────────────────────┘

CURRENT (Firebase):
─────────────────

  HTTP request to convertToMp3
  (url, videoID, channelID params)
              │
              ▼
  Download video to temp storage
              │
              ▼
  FFmpeg converts to MP3
              │
              ▼
  Upload MP3 to S3
              │
              ▼
  Update Firestore video document
  with audioURL field
              │
              ▼
  Return CloudFront URL


TARGET (Laravel):
──────────────────

  POST /api/convert-to-mp3
  (url, videoID, channelID)
              │
              ▼
  Dispatch ConvertVideoToMp3 job to queue
  Return: "Conversion started"
              │
              ▼
  [Job picked up by worker]
              │
              ▼
  Download video to temp storage
              │
              ▼
  FFmpeg converts to MP3
              │
              ▼
  Upload MP3 to S3 (Laravel Storage)
              │
              ▼
  Update video record (Eloquent)
  with audio_url
              │
              ▼
  Clean up temp files
              │
              ▼
          [DONE]


┌─────────────────────────────────────────────────────────────────┐
│              KEY TECHNICAL DIFFERENCES                           │
└─────────────────────────────────────────────────────────────────┘

┌────────────────────┬──────────────────┬──────────────────────────┐
│    ASPECT          │    FIREBASE      │        LARAVEL           │
├────────────────────┼──────────────────┼──────────────────────────┤
│ Execution Model    │ Serverless       │ Queue Workers (Servers)  │
│                    │ Auto-scaling     │ Manual scaling           │
├────────────────────┼──────────────────┼──────────────────────────┤
│ Triggers           │ Firestore events │ Eloquent Model Events    │
│                    │ onCreate/Update  │ created/updated/deleted  │
├────────────────────┼──────────────────┼──────────────────────────┤
│ Background Jobs    │ Functions run    │ Redis Queue + Workers    │
│                    │ automatically    │ Supervisor managed       │
├────────────────────┼──────────────────┼──────────────────────────┤
│ Language           │ JavaScript/Node  │ PHP                      │
├────────────────────┼──────────────────┼──────────────────────────┤
│ Database           │ Firestore (NoSQL)│ MySQL/PostgreSQL (SQL)   │
├────────────────────┼──────────────────┼──────────────────────────┤
│ Deployment         │ firebase deploy  │ git push + composer      │
│                    │                  │ Supervisor restart       │
├────────────────────┼──────────────────┼──────────────────────────┤
│ Monitoring         │ Firebase Console │ Laravel Horizon          │
│                    │                  │ + Custom monitoring      │
├────────────────────┼──────────────────┼──────────────────────────┤
│ Cost Model         │ Pay per use      │ Fixed server costs       │
│                    │ (invocations)    │ (predictable)            │
├────────────────────┼──────────────────┼──────────────────────────┤
│ Cold Starts        │ Yes (can be slow)│ No (always warm)         │
├────────────────────┼──────────────────┼──────────────────────────┤
│ Memory Limits      │ Configurable     │ Server RAM limits        │
│                    │ (256MB - 8GB)    │                          │
├────────────────────┼──────────────────┼──────────────────────────┤
│ Timeout            │ 9 minutes max    │ Configurable (unlimited) │
└────────────────────┴──────────────────┴──────────────────────────┘


┌─────────────────────────────────────────────────────────────────┐
│                  MIGRATION RISK MATRIX                           │
└─────────────────────────────────────────────────────────────────┘

                        Impact on Users
                    │
                    │  ┌──────────────┐
                    │  │   Video      │  HIGH RISK
              HIGH  │  │  Processing  │  (2 week effort)
                    │  └──────────────┘
                    │         
                    │  ┌──────────────┐  ┌──────────────┐
                    │  │ Subscriber   │  │   Search     │  MEDIUM RISK
              MEDIUM│  │Notifications │  │  Indexing    │  (1 week each)
                    │  └──────────────┘  └──────────────┘
                    │
                    │         ┌──────────────┐
               LOW  │         │ User Search  │  LOW RISK
                    │         │  Indexing    │  (3 days)
                    │         └──────────────┘
                    │
                    └───────────────────────────────────►
                         LOW      MEDIUM      HIGH
                           Implementation Complexity


┌─────────────────────────────────────────────────────────────────┐
│                  ROLLOUT STRATEGY TIMELINE                       │
└─────────────────────────────────────────────────────────────────┘

Week 1-2: FOUNDATION
════════════════════
  [■■■■■■■■■■] Database schema + Core services
  
Week 3-4: JOBS
══════════════
  [■■■■■■■■■■] Background job implementation

Week 5-6: INTEGRATION
═════════════════════
  [■■■■■■■■■■] Model events + API routes

Week 7: FLUTTER UPDATE
══════════════════════
  [■■■■■■■■■■] Update mobile app endpoints

Week 8: PARALLEL RUNNING
════════════════════════
  [████░░░░░░] 40% traffic to Laravel
  [░░░░██████] 60% traffic to Firebase

Week 9: FULL MIGRATION
══════════════════════
  [██████████] 100% traffic to Laravel
  [░░░░░░░░░░] Firebase on standby

Week 10: DECOMMISSION
═════════════════════
  [██████████] Laravel fully operational
  [          ] Firebase functions removed


┌─────────────────────────────────────────────────────────────────┐
│              REQUIRED SERVER INFRASTRUCTURE                      │
└─────────────────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────────────────┐
│                        WEB/API SERVER                             │
│  ┌────────────────────────────────────────────────────────────┐  │
│  │  - PHP 8.1+                                                │  │
│  │  - Nginx / Apache                                          │  │
│  │  - Laravel application                                     │  │
│  │  - 2GB RAM minimum                                         │  │
│  └────────────────────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────────────────┐
│                    QUEUE WORKER SERVER(S)                         │
│  ┌────────────────────────────────────────────────────────────┐  │
│  │  - PHP 8.1+                                                │  │
│  │  - FFmpeg                                                  │  │
│  │  - Supervisor (process manager)                            │  │
│  │  - 4GB RAM minimum (for video processing)                  │  │
│  │  - Multiple workers (4+ processes)                         │  │
│  └────────────────────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────────────────┐
│                      DATABASE SERVER                              │
│  ┌────────────────────────────────────────────────────────────┐  │
│  │  - MySQL 8.0+ or PostgreSQL 13+                            │  │
│  │  - 4GB RAM minimum                                         │  │
│  │  - SSD storage                                             │  │
│  └────────────────────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────────────────┘

┌──────────────────────────────────────────────────────────────────┐
│                       REDIS SERVER                                │
│  ┌────────────────────────────────────────────────────────────┐  │
│  │  - Redis 6.0+                                              │  │
│  │  - 2GB RAM minimum                                         │  │
│  │  - Persistent storage for queue reliability               │  │
│  └────────────────────────────────────────────────────────────┘  │
└──────────────────────────────────────────────────────────────────┘


┌─────────────────────────────────────────────────────────────────┐
│                    SUCCESS METRICS                               │
└─────────────────────────────────────────────────────────────────┘

✓ All 14 Cloud Functions migrated and working
✓ Zero data loss during migration
✓ <5 second delay for notifications (same as Firebase)
✓ <2 minute video to MP3 conversion time
✓ 100% search index synchronization
✓ Queue processing time <30 seconds average
✓ Zero failed jobs after 48 hours
✓ No user-reported issues
✓ Cost reduction of 20%+ (predictable server costs)
✓ Improved monitoring and observability


┌─────────────────────────────────────────────────────────────────┐
│                 CRITICAL PATH ITEMS                              │
└─────────────────────────────────────────────────────────────────┘

🔴 IMMEDIATE ACTION REQUIRED:
   Rotate exposed AWS credentials in source code

🟡 HIGH PRIORITY:
   - Set up queue worker infrastructure
   - Implement video processing service with FFmpeg
   - Create comprehensive test suite

🟢 STANDARD PRIORITY:
   - Implement remaining services
   - Update Flutter app endpoints
   - Documentation and team training


═══════════════════════════════════════════════════════════════════
END OF VISUAL SUMMARY
═══════════════════════════════════════════════════════════════════
