# Audio-Only Content - Complete File Reference with Absolute Paths

## Analysis Date
October 22, 2025

## Context
- 260 audio-only videos from TorahAnytime in Firestore
- All have `audioURL` but missing `videoURL` and `thumbNail`
- Currently displaying "deleted" icon instead of audio-appropriate placeholder

---

## 1. DATA MODEL FILES

### 1.1 Video Model (CRITICAL)
**Absolute Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/model/video.dart`

**Current Lines**: 1-246
**Key Properties**:
- `videoURL` (nullable) - null for audio-only
- `audioURL` (nullable) - has URL for audio-only
- `thumbNail` (nullable) - null for audio-only

**Required Changes**:
1. Add getter: `bool get isAudioOnly => videoURL == null && audioURL != null;`
2. Ensure `audioURL` is properly deserialized in all constructors:
   - Line 134-155: `Video.fromJson()` - ADD audioURL deserialization
   - Line 157-180: `Video.recentFromMap()` - ADD audioURL deserialization
   - Line 182-196: `Video.fromAlgoliaMap()` - ADD audioURL deserialization

---

## 2. UTILITY FILES

### 2.1 Firebase/AWS Path Utility (CRITICAL)
**Absolute Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/utils/firebasepath.dart`

**Current Lines**: 36-101
**Problem Method**: `thumbnailFromVideoData()` (Lines 61-78)

**Current Logic**:
```dart
if (video.thumbNail != null) {
  // ... process thumbnail
} else {
  return '$baseUrl/${video.channelID}/thumbnails/${video.id}.png';  // Non-existent!
}
```

**Required Changes**:
1. Check `isAudioOnly` before returning URL
2. Return special marker: `'AUDIO_ONLY_PLACEHOLDER'` for audio-only content
3. Or integrate with placeholder widget system

---

## 3. WIDGET FILES (Display Layer)

### 3.1 Video Item Widget (CRITICAL)
**Absolute Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/widgets/videoItemWidget.dart`

**Total Lines**: 206
**Key Components**:
- `VideoItemView` class (Lines 13-205): Main video display widget
- `buildThumbnail()` method (Lines 73-131): Where thumbnail is loaded
- `CachedNetworkImage` (Lines 83-100): Where error occurs

**Problem Code**:
```dart
CachedNetworkImage(
  imageUrl: AWSPath.thumbnailFromVideoData(videoModel),
  errorWidget: (context, url, error) => SizedBox(
    height: 200,
    child: Center(child: Icon(Icons.error)),
  ),
)
```

**Required Changes**:
1. Pre-check: `if (widget.video.isAudioOnly)` before CachedNetworkImage
2. Show audio placeholder widget instead
3. Remove video duration display for audio-only

### 3.2 Recommended Video Thumbnail (HIGH PRIORITY)
**Absolute Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/widgets/recommended_video_thumbnail.dart`

**Total Lines**: 163
**Key Component**: `RecommendedVideoItemWidget` class
**Problem Code** (Lines 66-72):
```dart
CachedNetworkImage(
  imageUrl: AWSPath.thumbnailFromVideoData(widget.video),
  errorWidget: (context, url, error) => Icon(Icons.error),
)
```

**Required Changes**:
1. Pre-check for `isAudioOnly`
2. Show audio icon instead of error icon
3. Or return custom placeholder widget

---

## 4. SCREEN COMPONENT FILES

### 4.1 Explore - Custom Video Tile (HIGH PRIORITY)
**Absolute Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abbott_work/lib/screens/explore/local_widgets/custom_video_tile.dart`

**Total Lines**: 90+
**Key Component**: `CustomVideosTile` class
**Problem Code** (Lines 50-64):
```dart
errorWidget: (context, url, error) {
  if (error is Exception) {
    if (error.toString().contains('403')) {
      statusCode = 403;
      return Container(
        decoration: BoxDecoration(border: Border.all()),
        child: Center(child: Text(S.of(context).video_deleted)),
      );
    }
  }
  return Container(
    decoration: BoxDecoration(border: Border.all()),
    child: Icon(Icons.delete),  // <- SHOWS THIS FOR AUDIO-ONLY
  );
},
```

**Required Changes**:
1. Check `video.isAudioOnly` before error widget logic
2. Return audio-specific placeholder
3. Change delete icon to speaker icon for audio

### 4.2 Home Feed - Videos List View (MEDIUM PRIORITY)
**Absolute Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/home/local_widgets/videoslistview.dart`

**Total Lines**: 339
**Key Classes**:
- `VideosListView` (Lines 11-145): Main list container
- `OptimizedVideoItem` (Lines 148-214): Individual video widget
- Uses `VideoItemView` which needs thumbnail update

**Current Status**: Uses `VideoItemView` - will inherit fixes when updated

### 4.3 Library - Recent Watch History (MEDIUM PRIORITY)
**Absolute Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/library/recent_watch_history_screen.dart`

**Total Lines**: 80+
**Key Component**: `RecentWatchHistoryScreen` class
**Current Status**: Uses similar video display widgets - will inherit fixes

### 4.4 Explore - Single Category Video List (LOW PRIORITY)
**Absolute Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/explore/local_widgets/single_category_videoList_tile.dart`

**Status**: Needs checking for thumbnail handling

---

## 5. PLAYBACK FILES (Player Logic)

### 5.1 Video Play ViewModel (CRITICAL)
**Absolute Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/viewmodels/videoplayer/videoplaymodel.dart`

**Total Lines**: 100+
**Key Method**: `playVideoFromAnyScreen()` (Lines 77-99)
**Problem Code** (Lines 91-96):
```dart
playerController.loadVideo(
  video: video,
  url: video.videoURL!,  // <- CRASHES if videoURL is null!
  title: video.videoTitle,
  channel: channel,
);
```

**Required Changes**:
1. Check `video.isAudioOnly` before accessing `videoURL`
2. Use `video.audioURL` for audio-only content
3. Route to audio player UI

### 5.2 Player Controller (HIGH PRIORITY)
**Absolute Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/video_player_2/player/player_controller.dart`

**Total Lines**: 100+
**Key Method**: `loadVideo()` (Lines 41-62)
**Current Code**:
```dart
void loadVideo({
  required Video video,
  required Channel channel,
  required String url,  // Only video URL
  required String title,
  bool ad = false,
}) {
  this.video = video;
  videoUrl = url;
  // ...
}
```

**Required Changes**:
1. Add property: `String? audioUrl;`
2. Add detection: `bool isAudioOnly = false;`
3. Accept either video or audio URL in method

### 5.3 Video Play Screen (HIGH PRIORITY)
**Absolute Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/video_player_2/player/video_play_screen.dart`

**Total Lines**: 200+
**Current Focus**: Video player using BetterPlayer
**Key Method**: `_initializePlayer()` (approximately line 142+)

**Required Changes**:
1. Add audio-only detection in initState
2. Build conditional UI:
   - If video: Show BetterPlayer with video controls
   - If audio: Show audio player with minimal UI
3. Handle audio URL loading

---

## 6. SERVICE FILES (Data Loading)

### 6.1 Firestore Service (VERIFY ONLY)
**Absolute Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/services/firestoreservice.dart`

**Status**: Probably doesn't need changes - verify it deserializes `audioURL` properly

### 6.2 Home ViewModel (MEDIUM PRIORITY)
**Absolute Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/viewmodels/homeviewmodel.dart`

**Total Lines**: 100+
**Status**: Loads videos - needs to ensure audio-only videos are included in results
**No changes needed** unless filtering should exclude audio-only

---

## 7. DEPENDENCY FILE

### 7.1 Pubspec.yaml
**Absolute Path**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/pubspec.yaml`

**Current Dependencies** (Lines 1-100+):
- `better_player` at `../betterplayer` (custom fork)
- **NO audio player package** (like `just_audio`, `audio_service`)

**Required Additions**:
- `just_audio: ^0.9.0` or similar (for audio playback)
- Possibly `audio_service: ^0.18.0` (for background audio)
- Or verify if `BetterPlayer` supports audio-only mode

---

## Summary: All Files That Need Changes

### CRITICAL (Must Have)
1. `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/model/video.dart`
2. `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/utils/firebasepath.dart`
3. `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/widgets/videoItemWidget.dart`
4. `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/core/viewmodels/videoplayer/videoplaymodel.dart`

### HIGH PRIORITY (Should Have)
5. `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/widgets/recommended_video_thumbnail.dart`
6. `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/explore/local_widgets/custom_video_tile.dart`
7. `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abbott_work/lib/screens/video_player_2/player/player_controller.dart`
8. `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abbott_work/lib/screens/video_player_2/player/video_play_screen.dart`

### MEDIUM PRIORITY (Nice to Have)
9. `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abbott_work/lib/screens/home/local_widgets/videoslistview.dart`
10. `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abbott_work/lib/screens/library/recent_watch_history_screen.dart`

### OPTIONAL (Enhancement)
11. `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abbott_work/lib/pubspec.yaml` (add audio library)
12. NEW: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abbott_work/lib/widgets/audio_player_widget.dart`
13. NEW: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abbott_work/lib/screens/video_player_2/player/audio_player_screen.dart`

---

## Next Steps

1. Read each CRITICAL file completely to understand context
2. Make minimal changes per file
3. Test after each change
4. Verify no regressions in existing functionality
5. Add integration tests for audio-only content

