# Audio Conversion Progress - Quick Start Guide

## Problem Summary
Currently, when users click "Download Audio", the app:
1. **Silently converts video to MP3** (blocking call, no UI feedback)
2. **Shows no progress** during 1-5 minute conversion
3. **User has no idea** something is happening
4. **No indication** if conversion succeeds or fails
5. **No guarantee** audio is uploaded to S3

## Key Files to Modify

### 1. Service Layer (`/lib/core/services/courses/video_service.dart`)
**Current Issue**: No progress callback, no timeout handling

**Add**:
```dart
void Function(String videoId, int progress, String phase)? onConversionProgress;

// Add timeout handling:
final response = await http.get(uri).timeout(
    Duration(minutes: 5),
    onTimeout: () => throw Exception('Conversion timeout')
);

// Call progress callback at key points:
onConversionProgress?.call(videoID, 0, 'initializing');
onConversionProgress?.call(videoID, 25, 'sending_request');
onConversionProgress?.call(videoID, 50, 'processing');
onConversionProgress?.call(videoID, 100, 'complete');
```

### 2. State Management (`/lib/screens/video_player_2/player/player_controller.dart`)
**Current Issue**: Task created but never changes status during conversion

**Add**:
```dart
// Track conversion progress
Map<String, int> _conversionProgress = {};

// Update convertVideoToAudio() method:
Future<String> convertVideoToAudio(...) async {
    final downloadId = video.id! + '_audio';
    final task = CDownloadTask(...);
    
    // Register progress callback
    videoService.onConversionProgress = (videoId, progress, phase) {
        task.progress = progress;
        if (phase != 'complete') {
            task.status = DownloadTaskStatus.running;
        }
        notifyListeners();
    };
    
    // Perform conversion
    final audioURL = await videoService.convertVideoToMp3(...);
    
    // Handle completion
    task.video.audioURL = audioURL;
    notifyListeners();
    
    return audioURL;
}
```

### 3. Screen UI (`/lib/screens/video_player_2/player/video_play_screen.dart`)
**Current Issue**: No error handling or user feedback

**Add**:
```dart
onAudioDownload(BuildContext context) async {
    try {
        // Show initial message
        ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text('Converting to audio...'))
        );
        
        // Perform conversion
        if (video.audioURL == null) {
            final audioURL = await playerController.convertVideoToAudio(...);
            video.audioURL = audioURL;
        }
        
        // Start download
        playerController.startDownload(...);
        
        // Show success
        ScaffoldMessenger.of(context).clearSnackBars();
        ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text('Download started'))
        );
    } catch (e) {
        // Show error with retry option
        ScaffoldMessenger.of(context).clearSnackBars();
        ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
                content: Text('Failed: $e'),
                backgroundColor: Colors.red,
                action: SnackBarAction(
                    label: 'Retry',
                    onPressed: () => onAudioDownload(context)
                )
            )
        );
    }
}
```

### 4. Button Indicators (`/lib/screens/video_player_2/local_widgets/video_bottom_view.dart`)
**Current Issue**: No visual distinction between conversion and downloading

**Add** (in `_buildDownloadButtons`):
```dart
// During conversion (progress < 100%)
if (activeDownloadTaskStatus == DownloadTaskStatus.running &&
    activeDownloadTask?.type == DownloadType.audio &&
    activeDownloadTask?.progress! < 100) {
    return OutlinedButton(
        onPressed: null,
        style: OutlinedButton.styleFrom(
            side: BorderSide(color: Colors.orange, width: 2),
            shape: CircleBorder(),
        ),
        child: SizedBox(
            width: 24,
            height: 24,
            child: CircularProgressIndicator(
                value: (activeDownloadTask?.progress ?? 0) / 100,
                strokeWidth: 2,
                valueColor: AlwaysStoppedAnimation<Color>(Colors.orange),
            ),
        ),
    );
}
```

**Update** (in `_buildProgressBar`):
```dart
Widget _buildProgressBar(PlayerController playerController) {
    // ... existing code ...
    final isConverting = activeDownloadTask?.type == DownloadType.audio 
        && activeDownloadTask?.progress! < 100;
    
    return Column(
        children: [
            LinearProgressIndicator(
                value: value / 100,
                color: isConverting ? Colors.orange : Colors.red,
            ),
            Padding(
                padding: const EdgeInsets.all(8.0),
                child: Text(
                    isConverting 
                        ? 'Converting to audio... ${value}%'
                        : 'Downloading... ${value}%',
                    style: TextStyle(fontSize: 12),
                ),
            ),
        ],
    );
}
```

## Visual Changes

### Before
- User clicks "Download Audio"
- Nothing happens for 1-5 minutes
- Download suddenly appears
- User confused ❌

### After
- User clicks "Download Audio"
- Orange circular progress indicator appears
- "Converting to audio... 45%" text shown
- Progress bar fills with orange
- At 100% → transitions to red
- "Downloading... 30%" text shown
- Progress bar fills with red
- Complete ✅

## Status Progression

```
Enqueued (0%)
    ↓
Running (0%) → "Converting to audio..."
    ↓
Running (50%) → Still converting, progress updates
    ↓
Running (100%) → Conversion complete, download starts
    ↓
Running (50%) → "Downloading..." (after 100%)
    ↓
Complete (100%) → Audio ready offline
```

## Error Handling

If conversion fails:
1. Show red snackbar: "Failed: [error message]"
2. Include "Retry" action button
3. User can tap retry or dismiss
4. Task marked as `failed` status

## Testing Checklist

- [ ] Start audio download (no audioURL)
- [ ] Verify orange progress indicator appears
- [ ] Verify "Converting to audio... X%" text updates
- [ ] Verify progress bar fills orange (0-100%)
- [ ] Verify transitions to red when download starts
- [ ] Verify "Downloading... X%" text changes
- [ ] Verify download completes successfully
- [ ] Verify error message shows if conversion fails
- [ ] Verify retry button works
- [ ] Verify state persists if app restarts mid-conversion
- [ ] Verify audioURL is set in video model
- [ ] Verify audio file is uploaded to S3

## Backend Requirements

Cloud Function at `converttomp3-hxzy4xkzyq-uc.a.run.app` must:
1. Upload converted MP3 to S3
2. Return S3 URL (not temporary URL)
3. Set proper expiration/caching headers
4. Return response: `{ "audioURL": "https://..." }`

## Files Changed

| File | Changes |
|------|---------|
| `/lib/core/services/courses/video_service.dart` | Add progress callback, timeout handling |
| `/lib/screens/video_player_2/player/player_controller.dart` | Update `convertVideoToAudio()` with state tracking |
| `/lib/screens/video_player_2/player/video_play_screen.dart` | Add error handling, user feedback, retry logic |
| `/lib/screens/video_player_2/local_widgets/video_bottom_view.dart` | Add conversion indicator, update progress bar |

## Implementation Order

1. **First**: Update `VideoService` with progress callback
2. **Second**: Update `PlayerController.convertVideoToAudio()`
3. **Third**: Add error handling in `video_play_screen.dart`
4. **Fourth**: Update UI buttons and progress bar in `video_bottom_view.dart`
5. **Finally**: Test thoroughly with real videos

## Timeline Estimate

- Service layer: 30 minutes
- State management: 45 minutes
- Screen UI: 30 minutes
- Button/Progress updates: 45 minutes
- Testing: 60 minutes
- **Total: ~3 hours**

---

**Full detailed analysis**: See `AUDIO_CONVERSION_PROGRESS_ANALYSIS.md`
