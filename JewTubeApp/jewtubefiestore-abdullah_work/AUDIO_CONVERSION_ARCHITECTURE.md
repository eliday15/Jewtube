# Audio Conversion Architecture Diagram

## Current Flow (PROBLEMATIC)

```
┌─────────────────────────────────────────────────────────────┐
│ UI Layer: video_play_screen.dart                            │
│ onAudioDownload() triggered                                 │
└────────────────────┬────────────────────────────────────────┘
                     │
                     ↓
┌─────────────────────────────────────────────────────────────┐
│ PlayerController.convertVideoToAudio()                      │
│ ✓ Create task (status=enqueued)                             │
│ ✓ notifyListeners()                                         │
│ ✗ NO STATUS UPDATES DURING CONVERSION!                      │
└────────────────────┬────────────────────────────────────────┘
                     │
        ┌────────────┴────────────┐
        │  BLOCKING CALL (1-5min) │
        │  [UI FREEZES]           │
        └────────────┬────────────┘
                     ↓
┌─────────────────────────────────────────────────────────────┐
│ VideoService.convertVideoToMp3()                            │
│ ✗ No progress callback                                      │
│ ✗ No timeout protection                                     │
│ ✗ No error handling in UI                                   │
│ ✗ Response has audioURL but no guarantee S3 upload          │
└────────────────────┬────────────────────────────────────────┘
                     │
                     ↓
        ┌────────────────────────┐
        │ Cloud Function:        │
        │ converttomp3 API       │
        │ (1-5 minutes)          │
        └────────────┬───────────┘
                     │
                     ↓
        ┌────────────────────────┐
        │ Return audioURL        │
        │ [No upload guarantee]  │
        └────────────┬───────────┘
                     │
                     ↓ (If successful)
┌─────────────────────────────────────────────────────────────┐
│ PlayerController.startDownload()                            │
│ ✓ Download begins                                           │
│ ✓ Progress tracked by VideoDownloadProvider                │
└─────────────────────────────────────────────────────────────┘

PROBLEMS:
❌ User sees no progress during conversion (biggest gap)
❌ No indication conversion is happening
❌ Conversion status never changes from 'enqueued'
❌ Progress stays at 0% during conversion
❌ No retry mechanism if conversion fails
❌ No error messaging to user
```

---

## Improved Flow (PROPOSED SOLUTION)

```
┌─────────────────────────────────────────────────────────────┐
│ UI Layer: video_play_screen.dart                            │
│ onAudioDownload() triggered                                 │
│ Shows SnackBar: "Converting to audio..."                    │
└────────────────────┬────────────────────────────────────────┘
                     │
                     ↓
┌─────────────────────────────────────────────────────────────┐
│ PlayerController.convertVideoToAudio()                      │
│ ✓ Create task (status=enqueued)                             │
│ ✓ Register progress callback                                │
│ ✓ Notify listeners immediately                              │
└────────────────────┬────────────────────────────────────────┘
                     │
                     ↓
┌─────────────────────────────────────────────────────────────┐
│ VideoService.convertVideoToMp3()                            │
│ ✓ Accept onConversionProgress callback                      │
│ ✓ Add 5-minute timeout protection                           │
│ ✓ Call progress callback at key points                      │
│ ✓ Better error messages                                     │
└────────────────────┬────────────────────────────────────────┘
                     │
        ┌────────────┴────────────┐
        │ Async Conversion        │
        │ (1-5 minutes)           │
        │ WITH PROGRESS UPDATES   │
        └────────────┬────────────┘
                     │
         ┌───────────┼───────────┐
         │           │           │
         ↓           ↓           ↓
    0%→25%      25%→50%      50%→100%
  "sending"  "processing"  "completing"
         │           │           │
         └───────────┼───────────┘
                     │
         ┌───────────↓───────────┐
         │ Callback Chain:       │
         │ 1. Update progress    │
         │ 2. Update status      │
         │ 3. notifyListeners()  │
         │ 4. UI rebuilds        │
         └───────────┬───────────┘
                     │
    ┌────────────────↓────────────────┐
    │ UI Layer: video_bottom_view.dart │
    │ Updates Button:                  │
    │ ┌──────────────────────────────┐│
    │ │ ◯ (Orange, rotating)         ││
    │ │ "Converting to audio... 45%" ││
    │ └──────────────────────────────┘│
    │ Updates Progress Bar:            │
    │ ████████░░ (Orange) "45%"        │
    └────────────┬─────────────────────┘
                 │
                 ↓
        ┌────────────────────────┐
        │ Cloud Function:        │
        │ converttomp3 API       │
        │ (1-5 minutes)          │
        │ ✓ Uploads to S3        │
        │ ✓ Returns S3 URL       │
        └────────────┬───────────┘
                     │
                     ↓
    ┌────────────────────────────────┐
    │ Progress = 100%                │
    │ Status transitions to next:     │
    │ startDownload()                │
    └────────────┬───────────────────┘
                 │
    ┌────────────↓───────────────────┐
    │ UI Layer: video_bottom_view.dart │
    │ Updates Button:                  │
    │ ┌──────────────────────────────┐│
    │ │ ⏸ (Red)                      ││
    │ │ "Downloading... 30%"         ││
    │ └──────────────────────────────┘│
    │ Updates Progress Bar:            │
    │ ███████░░░░ (Red) "30%"          │
    └────────────┬─────────────────────┘
                 │
                 ↓
┌─────────────────────────────────────────────────────────────┐
│ VideoDownloadProvider (existing mechanism)                  │
│ ✓ FlutterDownloader manages download                        │
│ ✓ Progress tracked (0-100%)                                │
│ ✓ Callbacks update PlayerController                         │
│ ✓ UI reflects changes in real-time                          │
└────────────────────┬────────────────────────────────────────┘
                     │
                     ↓
    ┌────────────────────────────────┐
    │ Download Complete              │
    │ Status = complete              │
    └────────────┬───────────────────┘
                 │
    ┌────────────↓───────────────────┐
    │ UI Layer: video_bottom_view.dart │
    │ Updates Button:                  │
    │ ┌──────────────────────────────┐│
    │ │ Menu: Delete Audio           ││
    │ │ Audio ready offline ✓         ││
    │ └──────────────────────────────┘│
    │ Progress Bar: Hidden             │
    └────────────────────────────────┘

IMPROVEMENTS:
✅ User sees progress during conversion
✅ Clear indication: "Converting..." vs "Downloading..."
✅ Visual feedback with orange/red colors
✅ Progress percentage updates in real-time
✅ Error handling with retry capability
✅ Timeout protection (5 minutes max)
✅ Proper S3 upload with audioURL tracking
```

---

## Component Interaction Diagram

```
┌──────────────────────────────────────────────────────────────────┐
│                          UI LAYER                                 │
├──────────────────────────────────────────────────────────────────┤
│                                                                   │
│  ┌──────────────────────┐      ┌──────────────────────┐          │
│  │  VideoPlayScreen     │      │  VideoBottomView     │          │
│  │  (video_play_screen) │      │ (video_bottom_view)  │          │
│  │                      │      │                      │          │
│  │ onAudioDownload() ───┼─────→ Shows status:        │          │
│  │ Shows SnackBar       │      │  - Converting...     │          │
│  │ Handles errors       │      │  - Downloading...    │          │
│  │ Retry logic          │      │                      │          │
│  │                      │      │ Progress Bar:        │          │
│  │                      │      │  - Orange (convert)  │          │
│  │                      │      │  - Red (download)    │          │
│  │                      │      │                      │          │
│  │                      │      │ Button Indicator:    │          │
│  │                      │      │  - Spinning circle   │          │
│  │                      │      │  - Pause icon        │          │
│  │                      │      │  - Delete option     │          │
│  └──────────┬───────────┘      └──────────┬───────────┘          │
│             │                             │                     │
│             └─────────────┬───────────────┘                     │
│                           │                                      │
│                   Calls both through                            │
│                   context.read<>()                              │
│                                                                  │
└──────────────────────────┬───────────────────────────────────────┘
                           │
                           ↓
┌──────────────────────────────────────────────────────────────────┐
│                    STATE MANAGEMENT LAYER                        │
├──────────────────────────────────────────────────────────────────┤
│                                                                   │
│  ┌──────────────────────────┐   ┌──────────────────────────┐    │
│  │  PlayerController        │   │  VideoDownloadProvider   │    │
│  │  (player_controller)     │   │ (video_download_provider)│    │
│  │                          │   │                          │    │
│  │ convertVideoToAudio()    │   │ downloadVideo()          │    │
│  │  - Create task           │   │ downloadAudio()          │    │
│  │  - Track progress        │   │  - Manages flutter_     │    │
│  │  - Update status         │   │    downloader            │    │
│  │  - notifyListeners()     │   │  - Tracks progress       │    │
│  │                          │   │  - Handles callbacks     │    │
│  │ startDownload()          │   │  - Updates UI            │    │
│  │  - Delegates to VDP      │   │                          │    │
│  │  - Registers callbacks   │   │                          │    │
│  │                          │   │                          │    │
│  │ _downloads {}            │   │ _downloadProgress {}     │    │
│  │  - Task storage          │   │  - Progress tracking     │    │
│  │  - Status tracking       │   │                          │    │
│  │  - Persistence           │   │ onProgressUpdate?        │    │
│  │                          │   │  - Callback from VDP     │    │
│  └──────────┬───────────────┘   └──────────┬──────────────┘    │
│             │                              │                    │
│             └──────────────┬───────────────┘                    │
│                            │                                    │
│            Both extend ChangeNotifier                           │
│            Both call notifyListeners()                          │
│                            │                                    │
└────────────────────────────┬────────────────────────────────────┘
                             │
                             ↓
┌──────────────────────────────────────────────────────────────────┐
│                      SERVICE LAYER                               │
├──────────────────────────────────────────────────────────────────┤
│                                                                   │
│  ┌──────────────────────────┐   ┌──────────────────────────┐    │
│  │  VideoService            │   │  FlutterDownloader       │    │
│  │  (video_service)         │   │  (flutter_downloader)    │    │
│  │                          │   │                          │    │
│  │ convertVideoToMp3()      │   │ enqueue()                │    │
│  │  - HTTP GET to server    │   │  - System download       │    │
│  │  - Progress callback     │   │  - Background support    │    │
│  │  - Timeout handling      │   │  - Pause/Resume          │    │
│  │  - Error handling        │   │                          │    │
│  │                          │   │ pause/resume/cancel()    │    │
│  │ onConversionProgress?    │   │  - Download control      │    │
│  │  - Called by conversion  │   │                          │    │
│  │  - Reports 0-100% + phase│   │ Callback mechanism       │    │
│  │                          │   │  - Reports: taskId,      │    │
│  │                          │   │    status, progress      │    │
│  │                          │   │                          │    │
│  └──────────┬───────────────┘   └──────────┬──────────────┘    │
│             │                              │                    │
│             │ HTTP GET                     │ System background  │
│             │ (5 min timeout)              │                    │
│             │                              │                    │
└─────────────┼──────────────────────────────┼────────────────────┘
              │                              │
              ↓                              ↓
    ┌─────────────────┐          ┌────────────────────────┐
    │ Cloud Function: │          │ Device Storage:        │
    │ converttomp3    │          │ External Files Dir     │
    │                 │          │                        │
    │ 1-5 minutes     │          │ ~/.../downloads/       │
    │ Convert MP3     │          │                        │
    │ Upload S3       │          │ audio_file.mp3         │
    │ Return audioURL │          │                        │
    └────────┬────────┘          └────────────────────────┘
             │
             ↓
    ┌─────────────────┐
    │ AWS S3:         │
    │ Storage bucket  │
    │                 │
    │ audioURL saved  │
    │ in Cloud Func   │
    │ response        │
    └─────────────────┘
```

---

## Data Flow During Conversion

```
┌─────────────────────────────────────────────────────────────────┐
│  BEFORE: Conversion State = Undefined                          │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  Task: { status: undefined, progress: 0 }                      │
│  Video: { audioURL: null }                                      │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
                            ↓
                  User clicks "Download Audio"
                            ↓
┌─────────────────────────────────────────────────────────────────┐
│  STEP 1: Task Created (Enqueued)                               │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  PlayerController.convertVideoToAudio() called                 │
│                                                                  │
│  Task: {                                                         │
│    status: DownloadTaskStatus.enqueued,                        │
│    progress: 0,                                                  │
│    type: DownloadType.audio,                                   │
│    id: "video123_audio"                                         │
│  }                                                               │
│  Video: { audioURL: null }                                      │
│                                                                  │
│  UI: Shows "Preparing..." (optional)                            │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
                            ↓
           VideoService.convertVideoToMp3() called
                            ↓
┌─────────────────────────────────────────────────────────────────┐
│  STEP 2: Conversion Starting (Phase: initializing)             │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  onConversionProgress?.call(videoId, 0, 'initializing')        │
│                                                                  │
│  Task: {                                                         │
│    status: DownloadTaskStatus.running,  ← CHANGED              │
│    progress: 0,                                                  │
│    ...                                                           │
│  }                                                               │
│                                                                  │
│  notifyListeners() called                                       │
│                                                                  │
│  UI: Shows orange progress button, "Converting to audio... 0%"  │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
                            ↓
         HTTP Request sent to Cloud Function
                            ↓
┌─────────────────────────────────────────────────────────────────┐
│  STEP 3: Request Sent (Phase: sending_request)                │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  onConversionProgress?.call(videoId, 25, 'sending_request')    │
│                                                                  │
│  Task: {                                                         │
│    status: DownloadTaskStatus.running,                          │
│    progress: 25,  ← UPDATED                                     │
│    ...                                                           │
│  }                                                               │
│                                                                  │
│  notifyListeners() called                                       │
│                                                                  │
│  UI: Progress bar fills 25%, shows "Converting... 25%"          │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
                            ↓
        Cloud Function processing video
        (1-5 minutes depending on length)
                            ↓
┌─────────────────────────────────────────────────────────────────┐
│  STEP 4: Processing (Phase: processing)                        │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  onConversionProgress?.call(videoId, 50, 'processing')         │
│                                                                  │
│  Task: {                                                         │
│    status: DownloadTaskStatus.running,                          │
│    progress: 50,  ← UPDATED                                     │
│    ...                                                           │
│  }                                                               │
│                                                                  │
│  UI: Progress bar fills 50%, shows "Converting... 50%"          │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
                            ↓
        Server uploads MP3 to S3
        Server encodes response
                            ↓
┌─────────────────────────────────────────────────────────────────┐
│  STEP 5: Conversion Complete (Phase: complete)                 │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  Response received: { audioURL: "https://s3.../video123.mp3" }  │
│                                                                  │
│  onConversionProgress?.call(videoId, 100, 'complete')          │
│                                                                  │
│  Task: {                                                         │
│    status: DownloadTaskStatus.running,  ← Stays running        │
│    progress: 100,  ← UPDATED                                    │
│    ...                                                           │
│  }                                                               │
│  Video: {                                                        │
│    audioURL: "https://s3.../video123.mp3"  ← SET               │
│  }                                                               │
│                                                                  │
│  convertVideoToAudio() returns audioURL                         │
│                                                                  │
│  UI: Progress bar fills 100% (orange)                           │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
                            ↓
        PlayerController.startDownload() called
        VideoDownloadProvider.downloadAudio() called
        FlutterDownloader.enqueue() called
                            ↓
┌─────────────────────────────────────────────────────────────────┐
│  STEP 6: Download Starting                                     │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  Task status stays: running                                     │
│  But now tracking DOWNLOAD progress instead of conversion      │
│                                                                  │
│  Task: {                                                         │
│    status: DownloadTaskStatus.running,                          │
│    progress: 0,  ← RESET to 0 (now download %)                │
│    ...                                                           │
│  }                                                               │
│                                                                  │
│  UI: Progress bar color changes ORANGE → RED                    │
│      Text changes: "Converting..." → "Downloading..."           │
│      Continues filling from 0%                                  │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
                            ↓
            Download progresses (typically faster)
         Progress updates: 25%, 50%, 75%, 100%
                            ↓
┌─────────────────────────────────────────────────────────────────┐
│  STEP 7: Download Complete                                     │
├─────────────────────────────────────────────────────────────────┤
│                                                                  │
│  Task: {                                                         │
│    status: DownloadTaskStatus.complete,  ← CHANGED             │
│    progress: 100,                                                │
│    ...                                                           │
│  }                                                               │
│  Video: {                                                        │
│    audioURL: "https://s3.../video123.mp3"  ← PERSISTED         │
│  }                                                               │
│                                                                  │
│  notifyListeners() called                                       │
│                                                                  │
│  UI: Progress bar disappears                                    │
│      Button changes to "Delete Audio" option                    │
│      Audio available for offline playback                       │
│                                                                  │
└─────────────────────────────────────────────────────────────────┘
                            ↓
                   SUCCESS! Audio ready!
```

---

## Error Handling Flow

```
┌──────────────────────────────────────────────────────────────┐
│ POTENTIAL ERROR SCENARIOS                                   │
├──────────────────────────────────────────────────────────────┤
│                                                              │
│  1. TIMEOUT (No response for 5 minutes)                     │
│     Phase: timeout                                          │
│     Task status: failed                                     │
│     UI: Red snackbar "Conversion timeout. Retry?"          │
│                                                              │
│  2. NETWORK ERROR (No internet)                             │
│     Phase: error                                            │
│     Task status: failed                                     │
│     UI: Red snackbar "Network error. Check connection"      │
│                                                              │
│  3. SERVER ERROR (Cloud Function fails)                     │
│     Phase: server_error                                     │
│     Task status: failed                                     │
│     UI: Red snackbar "Server error. Try again later"        │
│                                                              │
│  4. BAD RESPONSE (JSON parsing fails)                       │
│     Phase: error                                            │
│     Task status: failed                                     │
│     UI: Red snackbar "Failed to parse response"             │
│                                                              │
│  5. NO AUDIO URL (Server didn't return URL)                 │
│     Phase: error                                            │
│     Task status: failed                                     │
│     UI: Red snackbar "No audio URL returned"                │
│                                                              │
└──────────────────────────────────────────────────────────────┘
                            ↓
              User taps "Retry" SnackBar action
                            ↓
                   Retry flow restarts
                 (same as original flow)
```

---

## Status Transition Diagram

```
                            ┌─────────────┐
                            │  Undefined  │
                            │  (Initial)  │
                            └──────┬──────┘
                                   │
                    User clicks "Download Audio"
                                   │
                                   ↓
                          ┌────────────────┐
                          │   Enqueued     │
                          │  (Task created)│
                          └────────┬───────┘
                                   │
                    Conversion starts (phase=initializing)
                                   │
                                   ↓
                        ┌──────────────────────┐
                        │     Running          │
                        │  (Converting: 0%)    │
                        │  status=running      │
                        │  progress=0          │
                        └──────────┬───────────┘
                                   │
                    Progress updates: 25%, 50%, 75%
                   (phase=sending_request, processing)
                                   │
                                   ↓
                    ┌──────────────────────────┐
                    │     Running              │
                    │  (Converting: 100%)      │
                    │  status=running          │
                    │  progress=100            │
                    └──────────┬───────────────┘
                               │
                Conversion complete, download starts
                progress resets to 0 (download %)
                               │
                               ↓
                    ┌──────────────────────────┐
                    │     Running              │
                    │  (Downloading: 0-99%)    │
                    │  status=running          │
                    │  progress=0-99           │
                    └──────────┬───────────────┘
                               │
                    Download progress updates
                               │
                               ↓
                    ┌──────────────────────────┐
                    │     Complete             │
                    │  (Download finished)     │
                    │  status=complete         │
                    │  progress=100            │
                    └──────────────────────────┘
                               │
                          Audio ready!
                      (available offline)


ERROR PATHS:
───────────

  Enqueued ─→ timeout/error ─→ Failed
               (if conversion
                times out or
                fails)

  Running ─→ timeout/error ─→ Failed
             (if conversion
              fails during
              download)

  Failed ─→ User taps "Retry" ─→ Enqueued (restart)

  Any state + network error → Failed (with retry option)
```

---

## Component Dependencies

```
┌────────────────────────────────────────────────────────┐
│ video_play_screen.dart                                 │
│                                                         │
│ Depends on:                                             │
│  • PlayerController (for state)                         │
│  • VideoService (for conversion)                        │
│  • VideoDownloadProvider (for downloads)               │
│  • Channel & Video models                              │
│                                                         │
└──────────────┬──────────────────────────────────────────┘
               │
               ├─ Uses PlayerController.convertVideoToAudio()
               ├─ Uses PlayerController.startDownload()
               ├─ Calls onConversionProgress callback
               └─ Shows UI feedback (SnackBars)
                        │
                        ↓
┌────────────────────────────────────────────────────────┐
│ PlayerController (player_controller.dart)              │
│                                                         │
│ Depends on:                                             │
│  • VideoService (for conversion)                        │
│  • VideoDownloadProvider (for downloads)               │
│  • SharedPreferences (for persistence)                  │
│  • ChangeNotifier (for state notification)             │
│                                                         │
└──────────────┬──────────────────────────────────────────┘
               │
               ├─ Calls VideoService.convertVideoToMp3()
               ├─ Registers onConversionProgress callback
               ├─ Calls VideoDownloadProvider.downloadAudio()
               ├─ Manages task state (_downloads map)
               └─ Persists state (SharedPreferences)
                        │
        ┌───────────────┼───────────────┐
        │               │               │
        ↓               ↓               ↓
┌──────────┐   ┌──────────────┐   ┌────────────────┐
│VideoServ │   │ VDP (Video   │   │ Download Task  │
│  ice     │   │ Download     │   │ Enum/Model     │
│          │   │ Provider)    │   │                │
│ - Convert│   │              │   │ - Status       │
│   ToMp3()│   │ - Download   │   │ - Progress     │
│          │   │   Audio()    │   │ - Type         │
│ - HTTP   │   │ - Callbacks  │   │                │
│   GET    │   │ - Progress   │   │                │
│          │   │   tracking   │   │                │
└────┬─────┘   └──────┬───────┘   └────────────────┘
     │                │
     │                └─ Updates via onProgressUpdate
     │                    callback
     │
     └─ HTTP GET to Cloud Function
              │
              ↓
        ┌─────────────────────┐
        │ Cloud Function      │
        │ converttomp3 server │
        │                     │
        │ • Convert MP3       │
        │ • Upload to S3      │
        │ • Return audioURL   │
        └─────────────────────┘
```

This comprehensive architecture ensures:
✅ Clear separation of concerns
✅ Proper data flow
✅ Real-time progress updates
✅ Error handling and recovery
✅ UI responsiveness
✅ State persistence
