# Download System Architecture Diagram

## Current Architecture (Broken)

```
┌──────────────────────────────────────────────────────────────────────────────┐
│                            FLUTTER DOWNLOADER                                 │
│                    (Native Android/iOS Download Service)                      │
│                                                                                │
│  - Manages actual file downloads in background                               │
│  - Tracks real progress: 0%, 25%, 50%, 75%, 100%                            │
│  - Callbacks triggered on progress/completion                                │
└────────────────────────────────┬─────────────────────────────────────────────┘
                                 │
                                 │ Progress Callback: (taskId, status, progress)
                                 │ Every few percent or when status changes
                                 │
                                 ↓
┌──────────────────────────────────────────────────────────────────────────────┐
│                  VIDEODLOADPROVIDER._PORT.LISTEN()                           │
│              (IsolateNameServer: 'video_downloader_send_port')              │
│                                                                                │
│  Receives: taskId=abc123, status=2 (running), progress=45                   │
│  Processes: Maps taskId → videoId + type                                    │
│  Updates:  _downloadProgress['abc_video'] = 45                              │
│  Notifies: notifyListeners()                                                │
│                                                                                │
│  STATE TREE:                                                                 │
│  ├─ _taskIdToVideoInfo: {abc123 → {videoId, type, title}}                   │
│  ├─ _downloadProgress: {abc_video → 45}  ← REAL PROGRESS HERE              │
│  ├─ _currentDownloadingIds: [abc_video]                                     │
│  └─ _downloadedItems: {abc_video → {filePath, date, size}}                 │
└────────────────────┬──────────────────────────────────────────┬─────────────┘
                     │                                          │
                     │ Listeners notified                       │ NEVER REACHED
                     │ (if any)                                 │
                     ↓                                          ↓
        ┌──────────────────────────────┐    ┌─────────────────────────────────┐
        │ VideoDownloadProvider Listeners    │    PlayerController             │
        │                                    │                                 │
        │ None in current app! ❌            │    STATE TREE:                  │
        │ No UI watches VideoDownloadProvider  │    ├─ _downloads:             │
        └──────────────────────────────┘    │    │   {abc_video →             │
                                            │    │     CDownloadTask {         │
                                            │    │       progress: 0,  ← FROZEN │
                                            │    │       status: running       │
                                            │    │     }                       │
                                            │    │   }                         │
                                            │    │                             │
                                            │    └─ activeDownloadTask        │
                                            │                                 │
                                            │    ISSUE: Never receives        │
                                            │    progress updates from        │
                                            │    VideoDownloadProvider ❌     │
                                            └─────────────────────────────────┘
                                                         ↑
                                                         │
                                                    Listened to by UI
                                                         │
                                            ┌────────────┴───────────┐
                                            │                        │
                                            ↓                        ↓
                            ┌──────────────────────────┐  ┌──────────────────────────┐
                            │   MYDOWNLOADSCREEN       │  │   VIDEOBOTTOMVIEW        │
                            │                          │  │                          │
                            │ watches: PlayerController│  │ watches: PlayerController│
                            │ reads: downloadTasks[]   │  │ reads: activeDownloadTask│
                            │                          │  │                          │
                            │ UI Display:              │  │ UI Display:              │
                            │ "Download in progress"   │  │ Progress Bar: 0%         │
                            │ "0 % complete" ❌         │  │ Linear Indicator: 0% ❌  │
                            └──────────────────────────┘  └──────────────────────────┘
                                      ↑                           ↑
                                      │                           │
                                      └───────────┬───────────────┘
                                                  │
                                                  ↓
                                    ┌──────────────────────────┐
                                    │   USER SEES              │
                                    │                          │
                                    │ Download: 0%             │
                                    │ Progress Bar: ━━━━━━━   │
                                    │                          │
                                    │ (Stuck even though       │
                                    │  actual file growing     │
                                    │  in background) ❌        │
                                    └──────────────────────────┘
```

---

## Detailed Component Layout

### VideoDownloadProvider (Source of Truth for Progress)

```
┌─────────────────────────────────────────────────────────────┐
│  VideoDownloadProvider (lib/core/viewmodels/)               │
│                                                             │
│  Singleton registered in locator (utils/locator.dart:29)   │
│                                                             │
│  Internal State:                                            │
│  ┌──────────────────────────────────────────────────────┐  │
│  │ _taskIdToVideoInfo: Map<String, Map>                 │  │
│  │   abc123 → {videoId: 'abc', type: 'video', ...}    │  │
│  │   def456 → {videoId: 'def', type: 'audio', ...}     │  │
│  │                                                      │  │
│  │ _downloadProgress: Map<String, int>  ← REAL DATA   │  │
│  │   'abc_video' → 0, 25, 50, 75, 100 (updates!)      │  │
│  │   'def_audio' → 0, 33, 67, 100 (updates!)          │  │
│  │                                                      │  │
│  │ _currentDownloadingIds: List<String>                │  │
│  │   ['abc_video', 'def_audio']                        │  │
│  │                                                      │  │
│  │ _downloadedItems: Map<String, Map>                  │  │
│  │   'abc_video' → {filePath, downloadDate, size}      │  │
│  │                                                      │  │
│  │ Getters:                                            │  │
│  │ - getVideoProgress(videoId) → int                   │  │
│  │ - getAudioProgress(videoId) → int                   │  │
│  │ - isVideoDownloading(videoId) → bool                │  │
│  │ - isAudioDownloading(videoId) → bool                │  │
│  └──────────────────────────────────────────────────────┘  │
│                                                             │
│  Port: 'video_downloader_send_port'                        │
│  Callback registration: FlutterDownloader.registerCallback │
│                                                             │
│  Update flow:                                              │
│  1. FlutterDownloader callback → _port.listen()          │
│  2. Parse: taskId, status, progress                       │
│  3. Look up: videoId and type from taskIdToVideoInfo     │
│  4. Update: _downloadProgress[videoId_type] = progress   │
│  5. Notify: notifyListeners()                            │
│     └─ But NO UI listens to this! ❌                      │
└─────────────────────────────────────────────────────────────┘
```

### PlayerController (UI's Source of Truth - But Stale)

```
┌─────────────────────────────────────────────────────────────┐
│  PlayerController (screens/video_player_2/player/)          │
│                                                             │
│  Provided via Provider for UI to watch                     │
│                                                             │
│  Internal State:                                            │
│  ┌──────────────────────────────────────────────────────┐  │
│  │ _downloads: Map<String, CDownloadTask>              │  │
│  │   'abc_video' → CDownloadTask {                      │  │
│  │       id: 'abc_video'                               │  │
│  │       progress: 0 (STUCK) ← PROBLEM                │  │
│  │       status: running                               │  │
│  │       url, fileName, video, channel                 │  │
│  │     }                                               │  │
│  │   'def_audio' → CDownloadTask {                      │  │
│  │       id: 'def_audio'                               │  │
│  │       progress: 0 (STUCK) ← PROBLEM                │  │
│  │       status: running                               │  │
│  │     }                                               │  │
│  │                                                      │  │
│  │ activeDownloadTask: CDownloadTask?                  │  │
│  │   Points to the currently active task              │  │
│  │   progress: 0 (STUCK) ← PROBLEM                    │  │
│  │                                                      │  │
│  │ _lastTotalSize: Map<String, int>                    │  │
│  │   For resume capability                             │  │
│  │                                                      │  │
│  │ Public Getters:                                      │  │
│  │ - getDownload(id) → CDownloadTask?                  │  │
│  │ - downloadTasks → List<CDownloadTask>               │  │
│  └──────────────────────────────────────────────────────┘  │
│                                                             │
│  Methods Called by UI:                                     │
│  ┌──────────────────────────────────────────────────────┐  │
│  │ startDownload(type, id, url, fileName, ...)        │  │
│  │   1. Create CDownloadTask with progress = 0         │  │
│  │   2. Store in _downloads[id]                        │  │
│  │   3. notifyListeners() ← UI gets notification      │  │
│  │   4. Call VideoDownloadProvider.downloadVideo()    │  │
│  │   5. Expect progress updates from provider          │  │
│  │      BUT: No listener added! ❌                     │  │
│  │                                                      │  │
│  │ pauseDownload(id)                                   │  │
│  │   Updates task status to paused                     │  │
│  │                                                      │  │
│  │ resumeDownload(id)                                  │  │
│  │   Calls startDownload again                         │  │
│  │                                                      │  │
│  │ deleteDownload(id)                                  │  │
│  │   Removes from _downloads and deletes file          │  │
│  └──────────────────────────────────────────────────────┘  │
│                                                             │
│  CRITICAL MISSING CODE:                                    │
│  ┌──────────────────────────────────────────────────────┐  │
│  │ downloadProvider.addListener(() {                    │  │
│  │   // Sync progress from VideoDownloadProvider      │  │
│  │   // into PlayerController's _downloads[]           │  │
│  │ });                                                  │  │
│  │                                                      │  │
│  │ This listener is NEVER ADDED ❌                     │  │
│  └──────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────┘
```

### UI Components That Read PlayerController

```
┌─────────────────────────────────────────────────────────────┐
│  MyDownloadScreen                                           │
│  (screens/library/my_download_screenview.dart)              │
│                                                             │
│  Line 51: playerController = Provider.of<PlayerController> │
│  Line 75: final tasks = playerController.downloadTasks     │
│                                                             │
│  Display: List of CDownloadTask objects                   │
│    For each task, show:                                    │
│    - task.fileName                                         │
│    - task.progress (always shows 0%)  ❌                   │
│    - task.status (running/paused/complete)                │
│                                                             │
│  Also has _bindBackgroundIsolate() (line 129)             │
│    - Listens to: 'downloader_send_port'                   │
│    - DIFFERENT from VideoDownloadProvider's port!          │
│    - Never receives updates  ❌                            │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│  VideoBottomView                                            │
│  (screens/video_player_2/local_widgets/video_bottom_view)   │
│                                                             │
│  Line 473: playerController = context.watch<PlayerController>
│                                                             │
│  _buildDownloadButtons():                                  │
│    - Line 473: Watches PlayerController                   │
│    - Line 477: Gets videoDownloadTask from PC             │
│    - Line 481: Gets audioDownloadTask from PC             │
│    - Lines 549-559: Shows pause button with status        │
│    - Progress: Never shown in button (but logic exists)    │
│                                                             │
│  _buildProgressBar():                                      │
│    - Line 625: activeDownloadTask from PC                 │
│    - Line 629: activeDownloadTask?.progress              │
│    - Line 630: LinearProgressIndicator with 0% ❌         │
│      Shows: █░░░░░░░░░░░░░░░░ (empty bar)               │
│      Should: ██████████░░░░░░░░ (45% filled)             │
└─────────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│  MyDownloadItem                                             │
│  (screens/library/local_widgets/mydownload_item.dart)      │
│                                                             │
│  Shows individual download card                            │
│                                                             │
│  Line 127: Text('${task.progress} %')                      │
│    - Always displays 0%  ❌                                │
│    - Even when download is 75% complete                    │
│    - Reason: CDownloadTask.progress never updated          │
│                                                             │
│  Line 110-131: Running status display:                    │
│    - Shows pause button                                    │
│    - Shows progress percentage (always 0%)  ❌             │
│    - Should show "75 %" but shows "0 %"                   │
└─────────────────────────────────────────────────────────────┘
```

---

## Port Registration Mismatch

```
┌──────────────────────────────────────────────────────────────┐
│  IsolateNameServer Port Registration                         │
│                                                              │
│  VideoDownloadProvider (line 302):                           │
│  ┌─────────────────────────────────────────────────────────┐ │
│  │ IsolateNameServer.registerPortWithName(                │ │
│  │   _port.sendPort,                                      │ │
│  │   'video_downloader_send_port' ← THIS NAME             │ │
│  │ );                                                      │ │
│  │                                                          │ │
│  │ FlutterDownloader.registerCallback(downloadCallback);  │ │
│  │   Sends progress to: 'video_downloader_send_port'      │ │
│  └─────────────────────────────────────────────────────────┘ │
│                                                              │
│  MyDownloadScreen (line 131):                                │
│  ┌─────────────────────────────────────────────────────────┐ │
│  │ IsolateNameServer.registerPortWithName(                │ │
│  │   _port.sendPort,                                      │ │
│  │   'downloader_send_port' ← DIFFERENT NAME              │ │
│  │ );                                                      │ │
│  │                                                          │ │
│  │ _port.listen(...) on 'downloader_send_port'            │ │
│  │   Receives from: 'downloader_send_port'                │ │
│  │   But progress goes to: 'video_downloader_send_port' ❌│ │
│  └─────────────────────────────────────────────────────────┘ │
│                                                              │
│  Result: Communication Failure                              │
│  ════════════════════════════════════════                  │
│  Sender: 'video_downloader_send_port'                       │
│  Receiver: 'downloader_send_port'                           │
│  Status: NEVER MATCH ❌                                     │
└──────────────────────────────────────────────────────────────┘
```

---

## Call Stack: What Happens When User Clicks Download

```
User taps "Download Video" button
    ↓
VideoPlayScreen.onVideoDownload() called
    ↓
PlayerController.startDownload(
    DownloadType.video, 
    'abc_video', 
    url, 
    fileName, 
    video, 
    channel
)
    ├─ Create CDownloadTask {
    │   progress: 0,
    │   status: running
    │ }
    ├─ Store: _downloads['abc_video'] = task
    ├─ Notify: notifyListeners() ← UI updates, shows 0%
    ├─ Get: VideoDownloadProvider from locator
    ├─ Call: downloadProvider.downloadVideo(
    │    videoId: 'abc',
    │    url: 'https://...',
    │    videoTitle: 'My Video'
    │  )
    │   ├─ Check permissions
    │   ├─ Enqueue: FlutterDownloader.enqueue(...)
    │   ├─ Get taskId: 'flutter_dl_abc123'
    │   ├─ Store: _taskIdToVideoInfo['flutter_dl_abc123'] = 
    │   │          {videoId: 'abc', type: 'video'}
    │   ├─ Add: 'abc_video' to _currentDownloadingIds
    │   ├─ Set: _downloadProgress['abc_video'] = 0
    │   ├─ Notify: notifyListeners() ← But no UI listens!
    │   └─ Return: true (success)
    │
    └─ Return to PlayerController.startDownload()
       └─ Log: 'Download started successfully'
          (Comment says progress will come from provider,
           but no listener added) ❌

Meanwhile in background:
    FlutterDownloader starts downloading
    ├─ Progress at 25%: Calls callback
    ├─ Progress at 50%: Calls callback
    ├─ Progress at 75%: Calls callback
    ├─ Complete: Calls callback with status=complete
    └─ Callback:
        └─ FlutterDownloader.registerCallback(downloadCallback)
           └─ Sends to: 'video_downloader_send_port'
              └─ VideoDownloadProvider._port.listen()
                 ├─ Updates: _downloadProgress['abc_video'] = progress
                 ├─ Notifies: notifyListeners()
                 └─ But NO UI listens to VideoDownloadProvider! ❌

Meanwhile in UI:
    MyDownloadScreen shows:
    ├─ Task: 'abc_video'
    ├─ Status: running
    ├─ Progress: 0%  ← STUCK (from initial CDownloadTask)
    └─ (Real progress 75% in VideoDownloadProvider ignored)

Result:
    User sees: "0 %" even though real progress is 75%
```

---

## The Fix Needed (Conceptual)

```
After line 255 in player_controller.dart, add:

if (success) {
  print('Download started successfully with notifications');
  
  // ✅ ADD THIS:
  // Subscribe to progress updates from VideoDownloadProvider
  downloadProvider.addListener(() {
    final updatedTask = _downloads[id];
    if (updatedTask != null) {
      if (type == DownloadType.video) {
        updatedTask.progress = downloadProvider.getVideoProgress(video.id!);
      } else {
        updatedTask.progress = downloadProvider.getAudioProgress(video.id!);
      }
      notifyListeners(); // Notify UI of progress change
    }
  });
  
  // Also watch for completion and status changes
  // Update task status when VideoDownloadProvider marks as complete
}
```

This creates the missing link:
VideoDownloadProvider → PlayerController → UI

With this fix:
- FlutterDownloader sends: 75%
- VideoDownloadProvider receives: 75%
- PlayerController syncs: CDownloadTask.progress = 75%
- UI updates: Shows "75 %"
```

---

## Summary Diagram

```
CURRENT STATE:
┌─────────────────┐
│ Real Download   │  Progress: 0%, 25%, 50%, 75%, 100%
│ FL Download     │
└────────┬────────┘
         │
         ↓
┌──────────────────────────────┐
│ VideoDownloadProvider        │
│ _downloadProgress['abc_v']   │  Updates: 0, 25, 50, 75, 100
│ notifyListeners()            │  Listeners: NONE ❌
└────────┬─────────────────────┘
         │ (signal sent to nobody)
         ↓
┌──────────────────────────────┐
│ PlayerController             │
│ _downloads['abc_v'].progress │  Value: 0 (STUCK) ❌
│ notifyListeners()            │  Listeners: MyDownloadScreen, VideoBottomView
└────────┬─────────────────────┘
         │
         ↓
┌──────────────────────────────┐
│ UI Shows                     │  "0 %" forever
└──────────────────────────────┘


DESIRED STATE:
┌─────────────────┐
│ Real Download   │  Progress: 0%, 25%, 50%, 75%, 100%
│ FL Download     │
└────────┬────────┘
         │
         ↓
┌──────────────────────────────┐
│ VideoDownloadProvider        │
│ _downloadProgress['abc_v']   │  Updates: 0, 25, 50, 75, 100
│ notifyListeners()            │  Listeners: PlayerController ✅
└────────┬─────────────────────┘
         │ (signal sent to listener)
         ↓
┌──────────────────────────────┐
│ PlayerController             │
│ Listener syncs progress:     │
│ _downloads['abc_v'].progress │  Value: 0→25→50→75→100 ✅
│ notifyListeners()            │  Listeners: MyDownloadScreen, VideoBottomView
└────────┬─────────────────────┘
         │
         ↓
┌──────────────────────────────┐
│ UI Shows                     │  "25%", "50%", "75%", "100%" ✅
└──────────────────────────────┘
```
