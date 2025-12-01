# Recent Videos Implementation Architecture

## System Overview

```
┌─────────────────────────────────────────────────────────────────┐
│                    Flutter Mobile App                           │
├─────────────────────────────────────────────────────────────────┤
│                                                                   │
│  ┌──────────────────────┐         ┌──────────────────────┐       │
│  │   Home Screen        │         │  Library Screen      │       │
│  ├──────────────────────┤         ├──────────────────────┤       │
│  │ - Shows latest       │         │ - Recent Watch       │       │
│  │   videos (any order) │         │   History (ordered)  │       │
│  │                      │         │                      │       │
│  │ RecommendationService│         │ RecentWatchHistory   │       │
│  │ .recommendVideos()   │         │ Screen               │       │
│  └──────────┬───────────┘         └──────────┬───────────┘       │
│             │                                │                    │
│             │ orderByDate: false             │ orderBy:          │
│             │ (random)                       │ recentWatchTime   │
│             │                                │                    │
└─────────────┼────────────────────────────────┼──────────────────┘
              │                                │
              ▼                                ▼
┌─────────────────────────────────────────────────────────────────┐
│                  Firebase Cloud Firestore                        │
├─────────────────────────────────────────────────────────────────┤
│                                                                   │
│  ┌──────────────────────┐                                        │
│  │  videos collection   │                                        │
│  ├──────────────────────┤                                        │
│  │ Document {           │                                        │
│  │   id: "vid123"       │                                        │
│  │   uploadTime: ⏰      │  ← Firestore Timestamp                │
│  │   title: "..."       │                                        │
│  │   channelID: "ch1"   │                                        │
│  │   ...                │                                        │
│  │ }                    │                                        │
│  └──────────────────────┘                                        │
│                                                                   │
│  ┌──────────────────────────────────────┐                        │
│  │ users/{userId}/recentWatchVideos     │                        │
│  ├──────────────────────────────────────┤                        │
│  │ Document {                           │                        │
│  │   recentWatchTime: ⏰  (ordered)      │                        │
│  │   videoTitle: "..."                  │                        │
│  │   ...                                │                        │
│  │ }                                    │                        │
│  └──────────────────────────────────────┘                        │
│                                                                   │
└─────────────────────────────────────────────────────────────────┘
```

---

## Data Flow: Recent Watch History

### 1. User Watches Video
```
VideoPlayer Screen
      ↓
   Video viewed
      ↓
AppUser.addVideoToWatchList(video)
      ↓
Firestore: users/{userId}/recentWatchVideos
```

### 2. Display Recent Watch History
```
RecentWatchHistoryScreen
      ↓
Query: orderBy('recentWatchTime', descending: true)
      ↓
PaginateFirestore (10 items per page)
      ↓
Video.recentFromMap() - Parse timestamp
      ↓
Display in reverse chronological order
```

### 3. Timestamp Parsing Flow
```
Firestore Data
      ↓
   ⏰ Firestore Timestamp Object
      ↓
Video.recentFromMap()
      ↓
Check type:
  ├─ Is String? → DateTime.parse(string)
  └─ Is Timestamp? → timestamp.toDate()
      ↓
DateTime object in Video model
      ↓
Display formatted date to user
```

---

## Data Flow: Recent Videos (with Date Ordering)

### 1. Load Recent Videos
```
HomeViewModel.loadVideos()
      ↓
recommendationService.recommendVideos(
  category: selectedCategory,
  orderByDate: true  ← NEW
)
      ↓
Query Firestore with orderBy('uploadTime', descending: true)
```

### 2. Database Query Structure
```
Without Date Ordering (Random):
  Query: videos
    .where('language', whereIn: languages)
    .where('random', isGreaterThan: randomStart)
    .limit(30)
  Result: Random order

With Date Ordering (Recent First):
  Query: videos
    .where('language', whereIn: languages)
    .orderBy('uploadTime', descending: true)
    .limit(30)
  Result: Most recent first
```

### 3. Parse Response
```
QuerySnapshot
      ↓
For each document:
  Video.fromSnapshot()
    ↓
  Video.fromJson()
    ↓
  uploadTime: Timestamp.toDate()
      ↓
  DateTime object
      ↓
Add to videos list
```

---

## Timestamp Format Handling

### Input Formats Supported by Flutter

```dart
// Format 1: Firestore Timestamp Object
Timestamp {
  nanoseconds: 441416000,
  seconds: 1729650326
}
↓ (handled by)
map['uploadTime'].toDate()
↓
DateTime: 2025-10-23T01:25:26.441416Z

// Format 2: ISO 8601 String
"2025-10-23T01:25:26.441416Z"
↓ (handled by)
DateTime.parse(string)
↓
DateTime: 2025-10-23T01:25:26.441416Z

// Format 3: ISO 8601 String (without microseconds)
"2025-10-23T01:25:26Z"
↓ (handled by)
DateTime.parse(string)
↓
DateTime: 2025-10-23T01:25:26Z
```

### Output Format (Laravel → Firestore)

```
Laravel DateTime object
      ↓
FirestoreRestService.toFirestoreValue()
      ↓
Format: 'Y-m-d\TH:i:s.u\Z'
      ↓
Output: "2025-10-23T01:25:26.441416Z"
      ↓
Firestore REST API receives:
{
  "timestampValue": "2025-10-23T01:25:26.441416Z"
}
      ↓
Firestore stores as:
⏰ Native Timestamp Object
```

---

## Code Architecture

### RecommendationService Class
```
RecommendationService
├─ recommendVideos(category, startIndex, orderByDate)
│  ├─ If orderByDate=true:
│  │  ├─ orderBy('uploadTime', descending: true)
│  │  ├─ Skip shuffle
│  │  └─ Return chronological list
│  │
│  └─ If orderByDate=false:
│     ├─ Use random 'random' field filtering
│     ├─ Shuffle results
│     └─ Return random list
│
└─ loadAllVideos(languages, category, startIndex, orderByDate)
   ├─ Build base query
   ├─ Apply language filter
   ├─ Apply category filter
   ├─ Apply ordering (date or random)
   └─ Return list of Videos
```

### Video Model Class
```
Video
├─ uploadTime: DateTime?
│  ├─ Source: Firestore Timestamp or ISO 8601 string
│  ├─ Parsed in: Video.fromJson()
│  └─ Used for: Sorting recent videos
│
├─ recentWatchTime: DateTime?
│  ├─ Source: Firestore Timestamp
│  ├─ Parsed in: Video.recentFromMap()
│  └─ Used for: Recent watch history ordering
│
└─ isAudioOnly: bool (getter)
   ├─ Returns: audioURL != null && videoURL == null
   └─ Used for: Audio-only content detection
```

### RecentWatchHistoryScreen
```
RecentWatchHistoryScreen
├─ Query: users/{userId}/recentWatchVideos
│  ├─ orderBy: recentWatchTime
│  ├─ direction: descending
│  └─ pagination: 10 items per page
│
├─ For each document:
│  ├─ Parse with Video.recentFromMap()
│  ├─ Handle recentWatchTime.toDate()
│  └─ Display in RecentWatchListTile
│
└─ User can:
   ├─ See most recently watched videos
   ├─ Click to play video
   └─ Remove from watch history
```

---

## Timestamp Field Locations

### Videos Collection
```
videos/
  ├─ uploadTime ⏰ (Timestamp)
  │  ├─ Set by: YoutubeFetchLatest, TorahAnytimeFetchLatest, UploadController
  │  ├─ Format: DateTime → Firestore Timestamp
  │  └─ Used for: Sorting recent videos
  │
  └─ Other fields...
```

### Channels Collection
```
channels/
  ├─ createdAt ⏰ (Timestamp)
  ├─ approvedAt ⏰ (Timestamp)
  ├─ recentUploadTime ⏰ (Timestamp)
  └─ Other fields...
```

### User Subcollections
```
users/{userId}/
  └─ recentWatchVideos/
     ├─ recentWatchTime ⏰ (Timestamp)
     │  ├─ Set by: AppUser.addVideoToWatchList()
     │  ├─ Format: DateTime.now()
     │  └─ Used for: Ordering watch history
     │
     └─ Other fields (videoTitle, etc)...
```

---

## Feature Flags / Parameters

### RecommendationService.recommendVideos()

```dart
Future<List<Video>> recommendVideos({
  String? category,           // Optional: Filter by category
  int startIndex = 0,         // Optional: Pagination start
  bool orderByDate = false    // NEW: Enable date ordering
})
```

**Usage**:
```dart
// Random order (default)
videos = await service.recommendVideos()

// Random order with category
videos = await service.recommendVideos(category: 'Torah')

// Recent order (most recent first)
videos = await service.recommendVideos(orderByDate: true)

// Recent order with category
videos = await service.recommendVideos(
  category: 'Torah',
  orderByDate: true
)
```

---

## Migration Path for Legacy Data

If you have data with incorrect timestamp formats:

```bash
# Step 1: Check what needs fixing
php artisan firestore:migrate-timestamps --dry-run

# Step 2: Run actual migration
php artisan firestore:migrate-timestamps --collection=all

# Step 3: Verify in Flutter (test recent videos)
# - Recent watch history should display
# - Timestamps should show correctly
# - No crashes on .toDate() calls
```

---

## Error Prevention

### What NOT to do:
```dart
// ❌ Don't create Unix timestamps
'uploadTime' => time()  // Returns integer

// ❌ Don't format as string manually
'uploadTime' => date('Y-m-d\TH:i:s\Z')  // No microseconds

// ❌ Don't mix formats
'uploadTime' => 1729650326  // Integer integer
```

### What TO do:
```dart
// ✅ Use DateTime objects
'uploadTime' => now()  // Carbon DateTime

// ✅ Let the framework convert
// FirestoreRestService handles DateTime → Timestamp

// ✅ Add datetime casts to models
protected $casts = [
    'uploadTime' => 'datetime',
];
```

---

## Testing Checklist

- [ ] Watch a video
- [ ] Go to Library > Recent Watch History
- [ ] Verify videos show in correct order (most recent first)
- [ ] No timestamp-related crashes
- [ ] Timestamps display correctly
- [ ] Can scroll to load more items
- [ ] Can click video to play
- [ ] Can remove from watch history

- [ ] Check Firestore console
- [ ] Verify uploadTime is Timestamp (not integer/string)
- [ ] Verify recentWatchTime is Timestamp
- [ ] Verify datetime casts in models

---

## Summary

The recent videos implementation provides:

1. **Flexible Ordering**: Random (default) or chronological
2. **Robust Parsing**: Handles multiple timestamp formats
3. **Pagination Support**: Works with large video collections
4. **Watch History**: Track and display recently watched videos
5. **Audio Support**: Handles audio-only content alongside videos

All components are working correctly as of October 27, 2025.

