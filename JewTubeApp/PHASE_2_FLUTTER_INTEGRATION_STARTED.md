# Phase 2: Flutter Integration - IN PROGRESS

**Started:** November 5, 2025
**Status:** Foundation Setup Complete (Day 1 - 30%)

---

## 🎯 Phase 2 Overview

**Goal:** Migrate Flutter app from Firebase Firestore to Laravel MySQL REST API

**Duration:** 4 weeks (estimated)
- Week 1: Foundation setup ← **WE ARE HERE**
- Week 2: Video operations migration
- Week 3: Channel operations migration
- Week 4: Testing and optimization

---

## ✅ Completed (Day 1)

### 1. API Service Layer ✅

**File:** `lib/core/services/api_service.dart` (Created)

**Features Implemented:**
- ✅ Dio HTTP client configured
- ✅ Firebase token interceptor (auto-injects Bearer token)
- ✅ Auto token refresh on 401 errors
- ✅ Request/response logging (debug mode only)
- ✅ Standard error handling with `ApiException`
- ✅ Helper methods for parsing responses
- ✅ Paginated response wrapper

**Key Classes:**
```dart
ApiService          // Main service with Dio
ApiException        // Standard API errors
PaginatedApiResponse<T>  // Paginated lists
PaginationInfo      // Pagination metadata
```

**Base URL:** `https://mercadoprotest1.bluemango.com.mx/api/v1`

---

### 2. Video Model Enhancement ✅

**File:** `lib/core/model/video.dart` (Modified)

**What Changed:**
- ✅ Added `Video.fromApi()` constructor for REST API responses
- ✅ Kept all existing Firebase constructors intact
- ✅ Backward compatible with existing code
- ✅ Converts duration from milliseconds to seconds
- ✅ Maps channel nested object
- ✅ Handles both `firebase_id` and `id` fields

**Constructor Added:**
```dart
Video.fromApi(Map<String, dynamic> json) {
  // Maps Laravel API response to Video model
  // Compatible with existing Video properties
}
```

**Existing Constructors Preserved:**
- `Video.fromJson()` - Firebase Firestore
- `Video.fromAlgoliaMap()` - Algolia search
- `Video.fromSnapshot()` - Firebase DocumentSnapshot
- `Video.recentFromMap()` - Recent videos

---

## 📋 Next Steps (Remaining Week 1)

### 3. Video Repository (Next - 2 hours)

Create repository pattern for video operations:

**Files to Create:**
- `lib/core/repositories/i_video_repository.dart` - Interface
- `lib/core/repositories/api_video_repository.dart` - REST implementation
- `lib/core/repositories/firestore_video_repository.dart` - Firebase (fallback)

**Methods to Implement:**
```dart
Future<List<Video>> getHomeVideos({int page, int perPage});
Future<List<Video>> getTrendingVideos({int page, int perPage});
Future<Video> getVideoById(String id);
Future<List<Video>> searchVideos(String query, {int page});
Future<void> likeVideo(String videoId);
Future<void> incrementView(String videoId);
```

---

### 4. Channel Repository (2 hours)

**Files to Create:**
- `lib/core/repositories/i_channel_repository.dart`
- `lib/core/repositories/api_channel_repository.dart`

**Methods to Implement:**
```dart
Future<Channel> getChannelById(String id);
Future<List<Video>> getChannelVideos(String channelId, {int page});
Future<void> toggleSubscription(String channelId);
Future<List<Channel>> getSubscriptions({int page});
```

---

### 5. Dependency Injection Setup (30 minutes)

**File:** `lib/utils/locator.dart` (Modify)

Add service registrations:
```dart
locator.registerLazySingleton<ApiService>(() => ApiService());
locator.registerLazySingleton<IVideoRepository>(
  () => ApiVideoRepository(locator<ApiService>())
);
locator.registerLazySingleton<IChannelRepository>(
  () => ApiChannelRepository(locator<ApiService>())
);
```

---

### 6. HomeViewModel Migration (3 hours)

**File:** `lib/core/viewmodels/home_view_model.dart` (Modify)

**Changes:**
- Replace `FirestoreService` with `IVideoRepository`
- Update `loadVideos()` to use repository
- Handle pagination from API
- Add error handling for API failures
- Add feature flag for Firebase fallback

**Before:**
```dart
class HomeViewModel extends BaseModel {
  final FirestoreService database = FirestoreService();

  Future<void> loadVideos() async {
    final videos = await database.getVideos();
    // ...
  }
}
```

**After:**
```dart
class HomeViewModel extends BaseModel {
  final IVideoRepository _videoRepository;

  HomeViewModel(this._videoRepository);

  Future<void> loadVideos({bool refresh = false}) async {
    final response = await _videoRepository.getHomeVideos(
      page: _currentPage,
      perPage: 20,
    );
    // Handle paginated response
  }
}
```

---

### 7. Testing (1 hour)

**Test home feed with real API:**
1. Ensure Firebase Auth is working
2. Get Firebase ID token
3. Make API request
4. Verify videos load
5. Test pagination
6. Test error handling

---

## 📊 Progress Tracking

**Overall Phase 2 Progress:** 30% Complete

| Task | Status | Time Spent | Time Remaining |
|------|--------|------------|----------------|
| API Service | ✅ Complete | 1h | 0h |
| Video Model | ✅ Complete | 30min | 0h |
| Video Repository | ⏳ Next | 0h | 2h |
| Channel Repository | ⏸️ Pending | 0h | 2h |
| DI Setup | ⏸️ Pending | 0h | 30min |
| HomeViewModel | ⏸️ Pending | 0h | 3h |
| Testing | ⏸️ Pending | 0h | 1h |

**Week 1 Total:** 1.5h / 8.5h (18% of week complete)

---

## 🔧 Technical Notes

### API Service Features

1. **Automatic Token Management**
   - Gets Firebase ID token before each request
   - Auto-refreshes expired tokens
   - Retries failed requests with new token

2. **Error Handling**
   - Structured `ApiException` with error codes
   - Helper properties: `isAuthError`, `isNotFound`, etc.
   - Proper HTTP status code mapping

3. **Response Parsing**
   - `handleResponse()` for single items
   - `handlePaginatedResponse()` for lists
   - Type-safe parsing with generics

4. **Logging**
   - Debug-only request/response logs
   - Color-coded console output (📤 📥 ❌)
   - Full request body logging

### Video Model Compatibility

The `Video.fromApi()` constructor maintains 100% compatibility with existing code:

| Video Property | API Field | Notes |
|----------------|-----------|-------|
| `id` | `firebase_id` or `id` | Tries firebase_id first |
| `channelID` | `channel.firebase_id` | Nested object |
| `channelName` | `channel.name` | Nested object |
| `channelImage` | `channel.avatar_url` | Nested object |
| `videoTitle` | `title` | Direct mapping |
| `videoURL` | `video_url` | Direct mapping |
| `audioURL` | `audio_url` | Direct mapping |
| `thumbNail` | `thumbnail_url` | Direct mapping |
| `videoduration` | `duration_ms / 1000` | Converted to seconds |
| `views` | `view_count` | Direct mapping |
| `uploadTime` | `upload_time` | Parsed to DateTime |
| `language` | `language` | Defaults to 'English' |
| `isMp4` | `is_mp4` | Defaults to true |

---

## 🚀 How to Continue

**For Next Development Session:**

1. **Create Video Repository Interface:**
   ```bash
   touch lib/core/repositories/i_video_repository.dart
   ```

2. **Implement API Video Repository:**
   ```bash
   touch lib/core/repositories/api_video_repository.dart
   ```

3. **Update Dependency Injection:**
   - Edit `lib/utils/locator.dart`
   - Register `ApiService` and repositories

4. **Migrate HomeViewModel:**
   - Edit `lib/core/viewmodels/home_view_model.dart`
   - Replace Firestore with repository pattern

5. **Test:**
   - Run app in debug mode
   - Verify home feed loads from API
   - Check console logs for API calls

---

## 📚 Documentation References

- **API Docs:** `API_V1_DOCUMENTATION.md`
- **Quick Reference:** `API_QUICK_REFERENCE.md`
- **Architecture Guide:** `FLUTTER_MYSQL_INTEGRATION_ARCHITECTURE.md`
- **Quick Start:** `FLUTTER_REST_API_QUICK_START.md`

---

## ⚠️ Important Reminders

1. **Don't Remove Firebase Code Yet**
   - Keep Firebase as fallback during migration
   - Use feature flags to toggle between Firebase/API
   - Gradual rollout to users

2. **Test Thoroughly**
   - Test with real Firebase auth
   - Verify token refresh works
   - Check error handling
   - Test pagination edge cases

3. **Monitor Performance**
   - API should be faster than Firebase (20-50x)
   - Watch for network errors
   - Cache responses where appropriate

---

**Status:** Ready for Repository Layer Implementation
**Next:** Create `IVideoRepository` interface and `ApiVideoRepository` implementation

---

**Phase 2 Day 1 Complete! 🎉**
Foundation is solid - ready to build repository layer.
