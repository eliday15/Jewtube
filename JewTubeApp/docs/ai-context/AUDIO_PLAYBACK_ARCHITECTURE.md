# Audio Playback Architecture - Visual Reference

## Current Player Architecture

```
App User Interface
    ↓
PlayerContainerWrapper (Manages mini-player state)
    ├─ MiniplayerController
    └─ Miniplayer Widget (from pub.dev package)
        ↓
    PlayerContainer (Responsive height/percentage)
        ↓
    VideoPlayScreen (Main UI - StatefulWidget)
        ├─ BetterPlayerController instance
        ├─ BetterPlayerDataSource configuration
        ├─ Custom controls builder
        └─ Player lifecycle management
            ↓
        CBetterPlayerWithControls
            ↓
        CBetterPlayer
            ↓
        BetterPlayer (from custom betterplayer package)
            ↓
        video_player plugin (Flutter native)
            ↓
        [Video | Audio | Stream] ← Can be ANY of these!
```

---

## Data Flow for Playback

### Current (Video Only)

```
User taps video
  ↓
VideoPlayViewModel.playVideoFromAnyScreen()
  ├─ Gets video from UI
  └─ Calls: playerController.loadVideo(
      url: video.videoURL!  ← FORCES VIDEO
    )
  ↓
PlayerController stores:
  - video (Video object)
  - videoUrl = video.videoURL
  ↓
VideoPlayScreen uses PlayerController:
  ├─ _initializePlayer() reads playerController.videoUrl
  ├─ Creates BetterPlayerDataSource(url)
  ├─ Hardcodes aspectRatio: 16/9
  └─ Initializes BetterPlayerController
  ↓
Better Player plays video
```

### New (Video OR Audio)

```
User taps content
  ↓
VideoPlayViewModel.playVideoFromAnyScreen()
  ├─ Gets video from UI
  └─ Calls: playerController.loadVideo(
      url: video.videoURL ?? video.audioURL  ← USES AUDIO AS FALLBACK
    )
  ↓
PlayerController stores:
  - video (Video object)
  - videoUrl = (video OR audio URL)
  ↓
VideoPlayScreen uses PlayerController:
  ├─ _initializePlayer()
  ├─ Detects: isAudioOnly = video.videoURL == null && video.audioURL != null
  ├─ Sets: aspectRatio = isAudioOnly ? 1.0 : 16/9
  ├─ Shows: placeholder = AudioOnlyPlaceholder (if audio)
  ├─ Uses: audioControlsConfig (if audio)
  └─ Initializes BetterPlayerController
  ↓
Better Player plays audio or video
```

---

## Component Relationships

### Player Components (Interconnected)

```
┌─────────────────────────────────────────────────────────────┐
│                    PlayerController                         │
│  (State: Provider ChangeNotifier)                          │
│                                                             │
│  Properties:                                                │
│  • video: Video                                             │
│  • channel: Channel                                         │
│  • videoUrl: String (ACCEPTS ANY URL TYPE)                │
│  • isPlaying, currentPosition, totalDuration              │
│  • downloads: Map<String, CDownloadTask>                  │
│                                                             │
│  Methods:                                                   │
│  • loadVideo(url, ...) ← ACCEPTS VIDEO OR AUDIO           │
│  • convertVideoToAudio() ← CONVERTS TO MP3                │
│  • startDownload(DownloadType.audio, ...) ← AUDIO SUPPORT │
│  • togglePlayPause(), updatePosition()                    │
└─────────────────────────────────────────────────────────────┘
        ↑         ↑              ↑
        │         │              │
    [Read]    [Watch]        [Managed by]
        │         │              │
        └─────────┼──────────────┘
              ↓   ↓
┌─────────────────────────────────────────────────────────────┐
│              VideoPlayScreen (UI Widget)                    │
│  (StatefulWidget with lifecycle management)                │
│                                                             │
│  Key Methods:                                               │
│  • _initializePlayer()  ← Creates Better Player           │
│    ├─ Reads playerController.videoUrl                     │
│    ├─ Detects: isAudioOnly = bool                         │
│    ├─ Sets: aspectRatio = isAudioOnly ? 1.0 : 16/9        │
│    ├─ Shows: placeholder = AudioOnlyPlaceholder (if audio) │
│    └─ Creates: BetterPlayerController with config         │
│                                                             │
│  • _playMainVideo()   ← Setup after ads                   │
│  • _setDataSource()   ← Load URL into player              │
│  • _clearVideoPlayerCache()  ← Memory management          │
└─────────────────────────────────────────────────────────────┘
        ↓
┌─────────────────────────────────────────────────────────────┐
│         BetterPlayerController + BetterPlayerDataSource    │
│  (From custom betterplayer package)                        │
│                                                             │
│  Capabilities:                                              │
│  • Type: network/file/memory                              │
│  • URL: Can be HTTP, HTTPS, file path                    │
│  • aspectRatio: Any value (1.0, 16/9, etc.)              │
│  • placeholder: Optional custom widget                    │
│  • controls: Configurable control layout                  │
│  • cache: Optional caching                                │
└─────────────────────────────────────────────────────────────┘
        ↓
┌─────────────────────────────────────────────────────────────┐
│              video_player plugin (Flutter native)          │
│  (Wraps native platform APIs)                             │
│                                                             │
│  iOS: AVPlayer (can play video OR audio)                  │
│  Android: ExoPlayer (can play video OR audio)             │
│                                                             │
│  Supports:                                                  │
│  • Video formats: MP4, MKV, WebM, etc.                   │
│  • Audio formats: MP3, M4A, WAV, OGG, etc.               │
│  • Streams: HTTP, HLS, DASH                              │
└─────────────────────────────────────────────────────────────┘
```

---

## File Download & Offline Playback

```
┌─────────────────────────────────────────────────────────────┐
│ Download Infrastructure (Already Supports Audio)           │
│                                                             │
│  VideoPlayScreen line 944:                                 │
│  playerController.startDownload(                          │
│    DownloadType.audio,  ← AUDIO SUPPORT!                 │
│    id,                                                     │
│    url,  ← Can be audio URL                              │
│    fileName,                                               │
│    video,                                                  │
│    channel                                                 │
│  )                                                          │
│                                                             │
│  ↓                                                          │
│                                                             │
│  PlayerController.startDownload()                         │
│  ├─ Creates: CDownloadTask                               │
│  ├─ Starts: DownloadService.downloadFile()               │
│  ├─ Tracks: progress callbacks                           │
│  ├─ Saves: to device storage                             │
│  └─ Updates: downloadTasks Map                           │
│                                                             │
│  ↓                                                          │
│                                                             │
│  Downloaded file on device:                              │
│  /Documents/{videoId}.mp3  ← Can be played offline      │
│                                                             │
│  ↓                                                          │
│                                                             │
│  VideoPlayScreen line 119:                                 │
│  playerController.loadVideo(                             │
│    url: file.path  ← Local file path                     │
│  )                                                          │
│                                                             │
│  BetterPlayerDataSourceType.file                         │
│  ↓                                                          │
│  Offline playback works!                                  │
└─────────────────────────────────────────────────────────────┘
```

---

## Audio Conversion Flow

```
┌─────────────────────────────────────────────────────────────┐
│ Audio Conversion (On-Demand)                              │
│                                                             │
│  VideoPlayScreen line 937:                                 │
│  if (video.audioURL == null) {                           │
│    final audioURL = playerController.convertVideoToAudio(
│      video,
│      channel
│    )                                                        │
│    video.audioURL = audioURL  ← CACHE IT                 │
│  }                                                          │
│                                                             │
│  ↓                                                          │
│                                                             │
│  PlayerController.convertVideoToAudio()                   │
│  ├─ Creates: CDownloadTask(DownloadType.audio)           │
│  ├─ Calls: VideoService.convertVideoToMp3()             │
│  └─ Returns: MP3 URL                                     │
│                                                             │
│  ↓                                                          │
│                                                             │
│  VideoService.convertVideoToMp3()                         │
│  ├─ URL: https://converttomp3-hxzy4xkzyq-uc.a.run.app  │
│  ├─ Params: videoURL, videoID, channelID                │
│  ├─ Cloud Function: Converts video → MP3                 │
│  └─ Returns: audioURL                                    │
│                                                             │
│  ↓                                                          │
│                                                             │
│  audio.mp3 ready for download or streaming              │
└─────────────────────────────────────────────────────────────┘
```

---

## AWS S3 Storage & CDN

```
┌─────────────────────────────────────────────────────────────┐
│ AWS S3 + CloudFront CDN                                    │
│                                                             │
│  Base URL: ${baseUrl}                                     │
│                                                             │
│  Video Files:                                              │
│  ${baseUrl}/{channelID}/videos/{videoId}.mp4             │
│  └─ Served by CloudFront CDN                             │
│                                                             │
│  Audio Files:                                              │
│  ${baseUrl}/{channelID}/audios/{videoId}.mp3    ← NEW!  │
│  └─ Also served by CloudFront CDN                        │
│                                                             │
│  Thumbnails:                                               │
│  ${baseUrl}/{channelID}/thumbnails/{videoId}.png        │
│  └─ Shown as placeholder for audio                       │
│                                                             │
│  In Code (firebasepath.dart):                            │
│  ├─ AWSPath.urlFromVideo(video)                         │
│  │  └─ Returns: video.videoURL or MP4 path              │
│  └─ AWSPath.audioUrlFromVideo(video)  ← AUDIO HELPER   │
│     └─ Returns: audio.audioURL or MP3 path              │
└─────────────────────────────────────────────────────────────┘
```

---

## UI Decision Tree (Current vs New)

```
Video loaded by user
  │
  ├─ CURRENT (Video Only)
  │  │
  │  ├─ Check: video.videoURL
  │  │  ├─ null? → ERROR / No content shown
  │  │  └─ exists? → Play video
  │  │
  │  └─ Always: aspectRatio = 16/9
  │
  └─ NEW (Video + Audio Support)
     │
     ├─ Check: video.videoURL
     │  ├─ exists? → Play video, aspectRatio = 16/9
     │  └─ null?
     │      ├─ Check: video.audioURL
     │      │  ├─ exists? → Play audio, aspectRatio = 1.0, show placeholder
     │      │  └─ null? → ERROR / No content shown
```

---

## UI Components Hierarchy

### For Video Content
```
┌─────────────────────────────────┐
│     VideoPlayScreen             │
├─────────────────────────────────┤
│  aspectRatio: 16/9              │
│  placeholder: null (or thumbnail)
│  controlsConfig: videoControls  │
│                                 │
│  ┌─────────────────────────────┐│
│  │   BetterPlayer              ││
│  │  (Shows video thumbnail      ││
│  │   until play)                ││
│  │                              ││
│  │  ┌──────────────────────────┐││
│  │  │  Video Stream Playing    │││
│  │  │  (16:9 aspect ratio)     │││
│  │  │  [Video Player Controls] │││
│  │  │  (PiP, Fullscreen, etc)  │││
│  │  └──────────────────────────┘││
│  └─────────────────────────────┘│
└─────────────────────────────────┘
```

### For Audio Content (Proposed)
```
┌─────────────────────────────────┐
│     VideoPlayScreen             │
├─────────────────────────────────┤
│  aspectRatio: 1.0 (square)      │
│  placeholder: AudioOnlyPlaceholder
│  controlsConfig: audioControls  │
│                                 │
│  ┌─────────────────────────────┐│
│  │   BetterPlayer              ││
│  │  (Shows audio placeholder)   ││
│  │                              ││
│  │  ┌──────────────────────────┐││
│  │  │  📻 Audio Lecture        │││
│  │  │                          │││
│  │  │  [Album Art or Icon]     │││
│  │  │  Lecture Title           │││
│  │  │                          │││
│  │  │  [Audio Player Controls] │││
│  │  │  No Fullscreen/PiP       │││
│  │  └──────────────────────────┘││
│  └─────────────────────────────┘│
└─────────────────────────────────┘
```

---

## State Management Flow

```
User Action
  ↓
ViewModel (VideoPlayViewModel)
  ├─ playVideoFromAnyScreen(context, video, channel)
  └─ playerController.loadVideo(video, url, title, channel)
        ↓
Provider ChangeNotifier (PlayerController)
  ├─ video = video
  ├─ videoUrl = url  ← Accepts VIDEO or AUDIO URL
  ├─ notifyListeners()
  └─ UI rebuilds
        ↓
Widget (VideoPlayScreen)
  ├─ Reads: context.watch<PlayerController>()
  ├─ Gets: playerController.videoUrl
  ├─ Creates: BetterPlayerDataSource(url)
  ├─ Detects: isAudioOnly
  ├─ Sets: aspectRatio, controlsConfig, placeholder
  └─ Renders: Player UI with appropriate config
        ↓
Better Player
  └─ Plays: Video or Audio
```

---

## Key Integration Points

### 1. URL Selection (Primary Change)
```
VideoPlayViewModel.playVideoFromAnyScreen() [LINE 91-96]
  ❌ CURRENT:
     url: video.videoURL!
  ✅ NEW:
     url: getPlaybackUrl(video) ?? ''
        where getPlaybackUrl(v) = v.videoURL ?? v.audioURL
```

### 2. Player Configuration (Secondary Change)
```
VideoPlayScreen._initializePlayer() [LINE 223-257]
  ❌ CURRENT:
     aspectRatio: 16 / 9  (always)
  ✅ NEW:
     isAudioOnly = widget.video.videoURL == null && widget.video.audioURL != null
     aspectRatio: isAudioOnly ? 1.0 : 16/9
     placeholder: isAudioOnly ? AudioOnlyPlaceholder(...) : null
     controlsConfig: isAudioOnly ? audioControls : videoControls
```

### 3. Control Behavior (Tertiary Change)
```
BetterPlayerControlsConfiguration [Phase 3]
  ❌ CURRENT:
     enableFullscreen: true
     enablePictureInPicture: true
  ✅ NEW FOR AUDIO:
     enableFullscreen: false
     enablePictureInPicture: false
     showControlsOnInitialize: true
```

---

## Testing Points

```
Test Scenarios:
┌─────────────────────────────────────┐
│ 1. Video Only (videoURL, no audioURL)  │
│    ├─ Should play video              │
│    ├─ Aspect ratio should be 16/9    │
│    └─ Fullscreen/PiP should work     │
├─────────────────────────────────────┤
│ 2. Audio Only (audioURL, no videoURL)  │
│    ├─ Should play audio              │
│    ├─ Aspect ratio should be 1.0     │
│    ├─ Placeholder should show        │
│    └─ Fullscreen/PiP should be off   │
├─────────────────────────────────────┤
│ 3. Both (videoURL and audioURL)     │
│    ├─ Should play video (priority)   │
│    ├─ Aspect ratio should be 16/9    │
│    └─ Audio ignored in this case     │
├─────────────────────────────────────┤
│ 4. Neither (no videoURL, no audioURL)   │
│    ├─ Should show error message      │
│    └─ Should not crash               │
├─────────────────────────────────────┤
│ 5. Download Audio                   │
│    ├─ Should download MP3 file       │
│    ├─ Should show progress           │
│    └─ Should play offline            │
└─────────────────────────────────────┘
```

---

## Success Criteria

Audio playback is successful when:

```
✅ Audio file plays without video stream
✅ Seek bar works for audio progress
✅ Play/pause controls function correctly
✅ Volume control works
✅ Playback speed adjustable (if enabled)
✅ Download captures audio correctly
✅ Progress bar updates during playback
✅ Duration displays correctly
✅ Offline playback works for downloaded audio
✅ User can switch between video/audio content without crashes
✅ Existing video playback unaffected
✅ No memory leaks with long audio files
```

---

End of Architecture Document
