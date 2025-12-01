# Video Click Navigation - Quick Debug Guide

## Symptoms & Solutions

### Symptom 1: Video Click Does Nothing
**Files to check**:
- `/lib/widgets/videoItemWidget.dart` (line 120) - Is `onTap: widget.onPlay` present?
- `/lib/screens/home/local_widgets/videoslistview.dart` (line 178) - Is callback calling `playVideoFromAnyScreen`?

**Quick test**:
```dart
// Add to VideoItemView.buildThumbnail()
GestureDetector(
  onTap: () {
    debugPrint("VIDEO CLICKED: ${widget.video.id}");
    widget.onPlay();  // Call the callback
  },
  // ... rest of widget
)
```

---

### Symptom 2: Mini-Player Doesn't Appear
**File to check**: `/lib/screens/bottomnavbar/bottomnavigationbar.dart` (lines 121-128)

**Verify**:
```dart
Consumer<PlayerController>(
  builder: (context, player, _) {
    debugPrint("PlayerController.hasVideo: ${player.hasVideo}");
    return player.hasVideo
        ? const PlayerContainerWrapper()
        : const SizedBox.shrink();
  },
)
```

**Quick test**:
1. Click video
2. Check console: Does it print `PlayerController.hasVideo: true`?
3. If false, check `player.videoUrl` - is it null or empty?

---

### Symptom 3: Mini-Player Visible But Not Expanding
**File to check**: `/lib/screens/video_player_2/player/player_container.dart` (lines 23-32)

**Add logging**:
```dart
@override
void didChangeDependencies() {
  super.didChangeDependencies();
  final player = context.read<PlayerController>();
  
  debugPrint("PlayerController.expandOnFirstOpen: ${player.expandOnFirstOpen}");
  
  if (player.expandOnFirstOpen) {
    debugPrint("EXPANDING MINI-PLAYER TO FULL SCREEN");
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _miniplayerController.animateToHeight(state: PanelState.MAX);
      player.clearExpansionFlags();
    });
  }
}
```

---

### Symptom 4: Wrong Video Playing
**File to check**: `/lib/core/viewmodels/videoplayer/videoplaymodel.dart` (line 131)

**Add logging**:
```dart
Future<void> playVideoFromAnyScreen(
    BuildContext context, {
      required Video video,
      required Channel channel,
    }) async {
  debugPrint("Playing video: ${video.id}");
  debugPrint("Video URL: ${video.videoURL}");
  debugPrint("Audio URL: ${video.audioURL}");
  debugPrint("Channel: ${channel.id}");
  
  final playbackUrl = video.videoURL ?? video.audioURL ?? '';
  debugPrint("Final playback URL: $playbackUrl");
  
  playerController.loadVideo(
    video: video,
    url: playbackUrl,
    title: video.videoTitle,
    channel: channel,
  );
  
  playerController.requestExpandOnFirstOpen();
}
```

---

## Complete Debug Checklist

### 1. Video Object Check
```dart
// In playVideoFromAnyScreen
if (video.id == null || video.id!.isEmpty) {
  debugPrint("ERROR: Video ID is null or empty");
  return;
}

if (video.channelID == null || video.channelID.isEmpty) {
  debugPrint("ERROR: Video channelID is null or empty");
  return;
}

if (video.videoURL == null && video.audioURL == null) {
  debugPrint("ERROR: Both videoURL and audioURL are null");
  return;
}
```

### 2. Channel Object Check
```dart
if (channel.id == null || channel.id.isEmpty) {
  debugPrint("ERROR: Channel ID is null or empty");
  return;
}

if (channel.channelName == null || channel.channelName.isEmpty) {
  debugPrint("ERROR: Channel name is null or empty");
  return;
}
```

### 3. PlayerController Check
```dart
final playerController = context.read<PlayerController>();

// Verify it's not null
if (playerController == null) {
  debugPrint("ERROR: PlayerController not provided in DI");
  return;
}

// Verify hasVideo property
debugPrint("After loadVideo - hasVideo: ${playerController.hasVideo}");
```

### 4. Provider Check
```dart
// In main.dart, verify this exists
MultiProvider(
  providers: [
    ChangeNotifierProvider<PlayerController>(
      create: (_) => PlayerController(),
    ),
    // ... other providers
  ],
  child: MyApp(),
)
```

---

## Step-by-Step Debugging Process

### Step 1: Verify Click Detection
**File**: `/lib/widgets/videoItemWidget.dart`

```dart
// Add this temporary code
@override
Widget build(BuildContext context) {
  return LayoutBuilder(
    builder: (context, constraints) {
      width = constraints.maxWidth;
      return Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          GestureDetector(
            onTap: () {
              debugPrint("VIDEO TAPPED: ${widget.video.id}");
              widget.onPlay();  // Call the callback
            },
            child: buildThumbnail(),
          ),
          videoBottomView(),
        ],
      );
    },
  );
}
```

**Expected output**: `VIDEO TAPPED: <video-id>` appears in console

---

### Step 2: Verify Callback Execution
**File**: `/lib/screens/home/local_widgets/videoslistview.dart`

```dart
_onPlayCallback = () {
  debugPrint("CALLBACK EXECUTED FOR VIDEO: ${widget.video.id}");
  Provider.of<VideoPlayViewModel>(context, listen: false)
      .playVideoFromAnyScreen(context, video: widget.video, channel: widget.channel);
};
```

**Expected output**: `CALLBACK EXECUTED FOR VIDEO: <video-id>`

---

### Step 3: Verify ViewModel Processing
**File**: `/lib/core/viewmodels/videoplayer/videoplaymodel.dart`

```dart
Future<void> playVideoFromAnyScreen(
    BuildContext context, {
      required Video video,
      required Channel channel,
    }) async {
  debugPrint("========== PLAY VIDEO FROM ANY SCREEN ==========");
  debugPrint("Video ID: ${video.id}");
  debugPrint("Video Title: ${video.videoTitle}");
  debugPrint("Video URL: ${video.videoURL}");
  debugPrint("Audio URL: ${video.audioURL}");
  debugPrint("Channel ID: ${channel.id}");
  debugPrint("Channel Name: ${channel.channelName}");
  
  final playerController = context.read<PlayerController>();
  debugPrint("PlayerController obtained: ${playerController != null}");
  
  await playerController.loadDownloadTasks();
  debugPrint("Download tasks loaded");
  
  this.video = video;
  debugPrint("Video set in ViewModel");
  
  loadRecommendedVideosList();
  debugPrint("Recommended videos loading...");

  final playbackUrl = video.videoURL ?? video.audioURL ?? '';
  debugPrint("Playback URL: $playbackUrl");
  
  if (playbackUrl.isEmpty) {
    debugPrint("ERROR: Playback URL is empty!");
    return;
  }
  
  playerController.loadVideo(
    video: video,
    url: playbackUrl,
    title: video.videoTitle,
    channel: channel,
  );
  debugPrint("Video loaded into PlayerController");

  playerController.requestExpandOnFirstOpen();
  debugPrint("Expansion requested");
  debugPrint("========== END PLAY VIDEO FROM ANY SCREEN ==========");
}
```

**Expected output**: All debug messages appear in order

---

### Step 4: Verify State Update
**File**: `/lib/screens/video_player_2/player/player_controller.dart`

```dart
void loadVideo({
  required Video video,
  required Channel channel,
  required String url,
  required String title,
  bool ad = false,
}) {
  debugPrint("========== LOAD VIDEO IN CONTROLLER ==========");
  debugPrint("Before loadVideo - hasVideo: $hasVideo");
  
  _performMemoryCleanup();
  
  AppData.openNewVideo = true;
  this.video = video;
  this.channel = channel;
  videoUrl = url;
  videoTitle = title;
  channelName = channel.channelName;
  isAd = ad;
  isPlaying = true;
  currentPosition = Duration.zero;
  totalDuration = Duration.zero;
  
  debugPrint("After setting properties - hasVideo: $hasVideo");
  debugPrint("VideoUrl: $videoUrl");
  debugPrint("About to notifyListeners");
  
  notifyListeners();
  
  debugPrint("notifyListeners called - listeners should rebuild now");
  debugPrint("========== END LOAD VIDEO IN CONTROLLER ==========");
}
```

---

### Step 5: Verify UI Rebuild
**File**: `/lib/screens/bottomnavbar/bottomnavigationbar.dart`

```dart
Consumer<PlayerController>(
  builder: (context, player, _) {
    debugPrint("BottomNavBar Consumer rebuild - hasVideo: ${player.hasVideo}");
    if (player.hasVideo) {
      debugPrint("PlayerContainerWrapper should be visible now");
    }
    return player.hasVideo
        ? const PlayerContainerWrapper()
        : const SizedBox.shrink();
  },
)
```

**Expected output**: `BottomNavBar Consumer rebuild - hasVideo: true`

---

### Step 6: Verify Mini-Player Expansion
**File**: `/lib/screens/video_player_2/player/player_container.dart`

```dart
@override
void didChangeDependencies() {
  super.didChangeDependencies();
  final player = context.read<PlayerController>();
  
  debugPrint("========== PLAYER CONTAINER DEPENDENCIES ==========");
  debugPrint("expandOnFirstOpen: ${player.expandOnFirstOpen}");
  debugPrint("minimizeNext: ${player.minimizeNext}");
  
  if (player.expandOnFirstOpen) {
    debugPrint("CONDITION MET: expandOnFirstOpen is true");
    debugPrint("Scheduling animation to full screen");
    
    WidgetsBinding.instance.addPostFrameCallback((_) {
      debugPrint("Post-frame callback executing - animating to MAX");
      _miniplayerController.animateToHeight(state: PanelState.MAX);
      player.clearExpansionFlags();
      debugPrint("Animation requested and flags cleared");
    });
  } else {
    debugPrint("expandOnFirstOpen is false - no animation scheduled");
  }
  
  debugPrint("========== END PLAYER CONTAINER DEPENDENCIES ==========");
}
```

---

## Common Causes & Solutions

| Issue | Cause | Solution |
|-------|-------|----------|
| No callback | Video click not detected | Add GestureDetector.onTap to thumbnail |
| Mini-player not visible | `PlayerController.hasVideo` is false | Ensure URL is not null/empty |
| Mini-player not expanding | `expandOnFirstOpen` not set | Call `requestExpandOnFirstOpen()` |
| Wrong video plays | Video object not passed correctly | Verify video.id and channel.id |
| Null error | PlayerController not provided | Add to MultiProvider in main.dart |
| URL empty | Audio-only check fails | Ensure video.audioURL is set |

---

## Quick Console Search

When debugging, search console for these patterns:

```
// What to search for:
"VIDEO TAPPED"
"CALLBACK EXECUTED"
"PLAY VIDEO FROM ANY SCREEN"
"LOAD VIDEO IN CONTROLLER"
"BottomNavBar Consumer rebuild"
"PLAYER CONTAINER DEPENDENCIES"
"EXPANDING MINI-PLAYER"

// What should appear in order:
1. VIDEO TAPPED
2. CALLBACK EXECUTED
3. PLAY VIDEO FROM ANY SCREEN (+ all sub-logs)
4. LOAD VIDEO IN CONTROLLER (+ all sub-logs)
5. BottomNavBar Consumer rebuild - hasVideo: true
6. PLAYER CONTAINER DEPENDENCIES
7. EXPANDING MINI-PLAYER
```

If any line is missing, that's where the issue is!

---

## Memory Leak Check

If performance degrades after playing multiple videos:

```dart
// In PlayerController._performMemoryCleanup()
void _performMemoryCleanup() {
  debugPrint("MEMORY CLEANUP: Removing failed downloads");
  
  final failedTasks = _downloads.entries
      .where((entry) => entry.value.status == DownloadTaskStatus.failed)
      .map((entry) => entry.key)
      .toList();
  
  debugPrint("Found ${failedTasks.length} failed downloads to cleanup");
  
  for (final taskId in failedTasks) {
    _downloads.remove(taskId);
    _lastTotalSize.remove(taskId);
    if (activeDownloadTask?.id == taskId) {
      activeDownloadTask = null;
    }
  }
  
  currentPosition = Duration.zero;
  totalDuration = Duration.zero;
  
  debugPrint('MEMORY CLEANUP: Completed');
}
```
