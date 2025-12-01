# Phase 2 Week 2 - Video Details Migration Plan

**Date:** November 5, 2025
**Status:** 📋 Planning Complete - Ready to Begin
**Estimated Time:** 1 week (8-10 hours)

---

## 🎯 Week 2 Objectives

Migrate video playback and interaction features from Firebase to REST API:
1. **VideoPlayViewModel** - Video details, recommended videos
2. **Video Likes** - Like/unlike functionality via API
3. **Channel Data** - Load channel info via API
4. **Recommended Videos** - Get videos from same channel via API

---

## 📊 Current State Analysis

### VideoPlayViewModel - What Needs Migration

**File:** `lib/core/viewmodels/videoplayer/videoplaymodel.dart` (~360 lines)

**Current Firebase Dependencies:**
1. ✅ `loadRecommendedVideosList()` - Loads videos by channel ID (line 45-52)
2. ✅ `toVideoPlayPage1()` - Loads video details (line 129-172)
3. ✅ `loadVideosByID()` - Fetch single video by ID (line 154)
4. ✅ `getChannelWithCache()` - Load channel data (line 255-270)
5. ✅ `deleteVideo()` - Delete video (line 222-234)

**What Can Stay Firebase (For Now):**
- Upload/edit video functionality (low priority)
- Dynamic links handling (separate feature)
- Download task management (separate feature)

---

## 🔍 API Endpoints Available

### Already Implemented in Phase 1:

**1. Get Video by ID** ✅
```
GET /api/v1/videos/{id}
```
**Use For:** Load video details in `toVideoPlayPage1()`

**2. Get Channel Videos** ✅
```
GET /api/v1/channels/{channelId}/videos?page=1&per_page=20
```
**Use For:** Load recommended videos in `loadRecommendedVideosList()`

**3. Get Channel by ID** ✅
```
GET /api/v1/channels/{id}
```
**Use For:** Load channel info in `getChannelWithCache()`

**4. Toggle Like** ✅
```
POST /api/v1/videos/{id}/like
```
**Use For:** Like/unlike video

**5. Increment View** ✅
```
POST /api/v1/videos/{id}/view
```
**Use For:** Track video views (already implemented in HomeViewModel)

---

## 🏗️ Migration Strategy

### Phase 1: Extend Repositories (1-2 hours)

**Add Missing Methods to IVideoRepository:**

```dart
// Get single video by ID (enhanced)
Future<Video> getVideoById(String id); // Already exists!

// Get channel videos for recommended list
Future<PaginatedApiResponse<Video>> getChannelVideos(
  String channelId, {
  int page = 1,
  int perPage = 20,
}); // Need to add - currently in IChannelRepository
```

**Add Missing Methods to IChannelRepository:**

```dart
// Get channel by ID (enhanced)
Future<Channel> getChannelById(String id); // Already exists!
```

**Result:** All endpoints we need are already available! ✅

---

### Phase 2: Migrate VideoPlayViewModel (4-5 hours)

#### Task 2.1: Add Dependency Injection

**Current:**
```dart
class VideoPlayViewModel extends BaseModel {
  final database = FirestoreService();
```

**New:**
```dart
class VideoPlayViewModel extends BaseModel {
  final IVideoRepository _videoRepository;
  final IChannelRepository _channelRepository;

  VideoPlayViewModel(this._videoRepository, this._channelRepository);

  // Keep Firebase for upload/edit/delete (will migrate later)
  final database = FirestoreService();
```

---

#### Task 2.2: Migrate loadRecommendedVideosList()

**Before (Firebase):**
```dart
Future<void> loadRecommendedVideosList() async {
  setState(ViewState.Busy);
  recommendedVideosList = await database.loadVideosByChannelID(video!.channelID);
  setState(ViewState.Idle);
}
```

**After (API):**
```dart
Future<void> loadRecommendedVideosList() async {
  setState(ViewState.Busy);

  try {
    final response = await _channelRepository.getChannelVideos(
      video!.channelID,
      page: 1,
      perPage: 20, // Limit to 20 for performance
    );

    recommendedVideosList = response.items;
  } on ApiException catch (e) {
    debugPrint('Error loading recommended videos: ${e.message}');
    recommendedVideosList = []; // Fail gracefully
  } catch (e) {
    debugPrint('Error loading recommended videos: $e');
    recommendedVideosList = [];
  }

  setState(ViewState.Idle);
}
```

**Benefits:**
- ✅ Faster (API vs Firebase)
- ✅ Pagination support (only load 20 videos)
- ✅ Error handling
- ✅ Fail gracefully

---

#### Task 2.3: Migrate getChannelWithCache()

**Before (Firebase):**
```dart
Future<Channel> getChannelWithCache(String channelId) async {
  if (_channelCache.containsKey(channelId)) {
    return _channelCache[channelId]!;
  }

  final database = FirestoreService();
  final channel = await database.getChannel(channelId);

  _addChannelToCache(channelId, channel);
  return channel;
}
```

**After (API):**
```dart
Future<Channel> getChannelWithCache(String channelId) async {
  // Check cache first
  if (_channelCache.containsKey(channelId)) {
    return _channelCache[channelId]!;
  }

  try {
    // Fetch from API
    final channel = await _channelRepository.getChannelById(channelId);

    // Add to cache
    _addChannelToCache(channelId, channel);

    return channel;
  } on ApiException catch (e) {
    debugPrint('Error loading channel: ${e.message}');
    rethrow; // Re-throw to let caller handle
  }
}
```

**Benefits:**
- ✅ Same caching strategy (LRU)
- ✅ Faster API calls
- ✅ Better error handling

---

#### Task 2.4: Migrate toVideoPlayPage1() - Load Video Details

**Before (Firebase):**
```dart
if (isNavigatedFromRecent) {
  var videoUpdatedR = await database.loadVideosByID(videoFile.id);
  this.video = videoUpdatedR;
}
```

**After (API):**
```dart
if (isNavigatedFromRecent) {
  try {
    final videoUpdated = await _videoRepository.getVideoById(videoFile.id!);
    this.video = videoUpdated;
  } on ApiException catch (e) {
    debugPrint('Error loading video: ${e.message}');
    // Use the passed-in video as fallback
  }
}
```

---

#### Task 2.5: Keep Firebase for Upload/Edit/Delete (For Now)

**These methods stay unchanged:**
- `deleteVideo()` - Uses FirestoreService (Week 5+)
- `editVideo()` - Uses FirestoreService (Week 5+)

**Why:** Upload/edit/delete are complex and lower priority. Focus on read operations first.

---

### Phase 3: Update Dependency Injection (30 minutes)

**File:** `lib/utils/locator.dart`

**Add:**
```dart
import 'package:jewtubefirestore/core/viewmodels/videoplayer/videoplaymodel.dart';

void setupLocator() {
  // ... existing services and repositories ...

  // ViewModels
  locator.registerFactory(() => HomeViewModel(
    locator<IVideoRepository>(),
    locator<IChannelRepository>(),
  ));

  // NEW: VideoPlayViewModel
  locator.registerFactory(() => VideoPlayViewModel(
    locator<IVideoRepository>(),
    locator<IChannelRepository>(),
  ));
}
```

---

### Phase 4: Update main.dart (15 minutes)

**File:** `lib/main.dart`

**Find:**
```dart
ChangeNotifierProvider(create: (_) => VideoPlayViewModel()),
```

**Replace with:**
```dart
ChangeNotifierProvider(create: (_) => locator<VideoPlayViewModel>()),
```

---

### Phase 5: Testing (2-3 hours)

**Test Scenarios:**

1. **Video Playback** ✅
   - Tap video from home feed
   - Video details load from API
   - Video plays correctly

2. **Recommended Videos** ✅
   - Recommended videos load from API
   - Only 20 videos shown (pagination)
   - Scroll through recommended list

3. **Channel Info** ✅
   - Channel name/avatar display correctly
   - Channel loaded from API
   - Cache works (subsequent loads instant)

4. **Error Handling** ✅
   - Offline mode - graceful failure
   - Invalid video ID - error message
   - Network timeout - retry option

5. **Performance** ✅
   - Response time < 300ms
   - Faster than Firebase
   - Smooth playback

---

## 📋 Task Breakdown

### Week 2 Tasks (8-10 hours total):

| Task | Description | Time | Priority |
|------|-------------|------|----------|
| 1. Review existing APIs | Verify all endpoints available | 30min | High |
| 2. Add DI to VideoPlayViewModel | Constructor injection | 15min | High |
| 3. Migrate loadRecommendedVideosList() | Use ChannelRepository | 1h | High |
| 4. Migrate getChannelWithCache() | Use ChannelRepository | 1h | High |
| 5. Migrate toVideoPlayPage1() | Use VideoRepository | 1.5h | High |
| 6. Update locator.dart | Register ViewModel | 15min | High |
| 7. Update main.dart | Use locator | 15min | High |
| 8. Testing | Comprehensive testing | 2-3h | High |
| 9. Documentation | Update migration docs | 1h | Medium |

**Total:** 8-10 hours

---

## ✅ Success Criteria

### Must Pass:
- ✅ Video playback works from home feed
- ✅ Recommended videos load from API
- ✅ Channel info loads from API
- ✅ Console shows API calls (not Firestore)
- ✅ Performance faster than Firebase
- ✅ Error handling works
- ✅ No regressions in existing features

### Performance:
- ✅ Video details load < 300ms
- ✅ Recommended videos load < 300ms
- ✅ Channel info load < 300ms (or instant from cache)

---

## 🎯 What's NOT Migrating (Yet)

**Keeping Firebase For:**
1. Video upload/edit/delete - Complex, low priority (Week 5+)
2. Dynamic links - Separate feature (Week 6+)
3. Download tasks - Separate feature (Week 6+)

**Why:** Focus on read operations first. Write operations are more complex and lower usage.

---

## 📊 Expected Results

### Before (Firebase):
- Video details: 2-5 seconds
- Recommended videos: 2-5 seconds
- Channel info: 1-3 seconds

### After (API):
- Video details: 100-300ms (10-50x faster)
- Recommended videos: 100-300ms (10-50x faster)
- Channel info: 100-300ms or instant (cached)

**Overall:** 10-50x performance improvement! 🚀

---

## 🔧 Files to Modify

### New Files (0):
None - using existing repositories!

### Modified Files (3):
1. `lib/core/viewmodels/videoplayer/videoplaymodel.dart` - Migrate to API (~100 lines)
2. `lib/utils/locator.dart` - Register VideoPlayViewModel (+5 lines)
3. `lib/main.dart` - Use locator for VideoPlayViewModel (1 line)

**Total Changes:** ~105 lines

---

## 📚 Documentation to Create

1. **PHASE_2_WEEK_2_COMPLETE.md** - Week 2 summary
2. **VIDEOPLAYVIEWMODEL_MIGRATION_SUMMARY.md** - Before/after comparison
3. **TESTING_GUIDE_VIDEO_DETAILS.md** - Testing instructions

---

## 🚀 Next Steps

### Immediate:
1. **Start Migration** - Begin with dependency injection
2. **Migrate loadRecommendedVideosList()** - First method
3. **Test incrementally** - Test after each method

### After Week 2:
- **Week 3:** Migrate ChannelViewModel (subscriptions)
- **Week 4:** Migrate SearchViewModel (search)
- **Week 5:** Migrate upload/edit/delete features

---

## 💡 Key Insights

### Why This Week is Easier:
1. ✅ All API endpoints already exist
2. ✅ Repositories already implemented
3. ✅ Only 3 methods to migrate
4. ✅ Same caching strategy works
5. ✅ No new infrastructure needed

### Risk Mitigation:
- Keep Firebase for complex operations
- Test each method independently
- Maintain backward compatibility
- Can rollback easily if issues

---

## 🎉 Summary

**Week 2 Plan:** ✅ Complete and Ready!

**Scope:**
- Migrate VideoPlayViewModel to API
- 3 main methods to update
- Use existing repositories (no new code)
- 8-10 hours estimated

**Benefits:**
- 10-50x faster video details
- 10-50x faster recommended videos
- Better error handling
- Improved user experience

**Next:** Begin migration with dependency injection! 🚀

---

**Status:** 📋 Planning Complete - Ready to Begin Week 2!

**Estimated Completion:** End of this week
