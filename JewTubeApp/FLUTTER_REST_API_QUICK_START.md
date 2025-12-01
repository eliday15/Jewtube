# Flutter REST API Integration - Quick Start Guide

**Date:** 2025-11-05  
**Purpose:** Step-by-step guide to start REST API integration immediately

---

## Prerequisites Checklist

✅ **Already Available:**
- `http: ^0.13.0` package
- `dio: ^5.8.0+1` package (recommended to use)
- Firebase Auth for token generation
- Laravel backend with Firebase auth middleware

---

## Step 1: Create API Service (30 minutes)

### File: `lib/core/services/api_service.dart`

```dart
import 'package:dio/dio.dart';
import 'package:firebase_auth/firebase_auth.dart';
import 'package:flutter/foundation.dart';

class ApiService {
  late final Dio _dio;
  final FirebaseAuth _firebaseAuth = FirebaseAuth.instance;
  
  // TODO: Move to environment config
  static const String baseUrl = 'https://panel.jewtube.com';
  // static const String baseUrl = 'http://localhost:8081'; // For local dev
  
  ApiService() {
    _dio = Dio(BaseOptions(
      baseUrl: baseUrl,
      connectTimeout: const Duration(seconds: 30),
      receiveTimeout: const Duration(seconds: 30),
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      },
    ));
    
    _setupInterceptors();
  }
  
  void _setupInterceptors() {
    // Auth interceptor
    _dio.interceptors.add(InterceptorsWrapper(
      onRequest: (options, handler) async {
        final user = _firebaseAuth.currentUser;
        if (user != null) {
          try {
            final idToken = await user.getIdToken();
            options.headers['Authorization'] = 'Bearer $idToken';
          } catch (e) {
            debugPrint('❌ Error getting Firebase token: $e');
          }
        }
        
        if (kDebugMode) {
          debugPrint('📤 REQUEST[${options.method}] => ${options.uri}');
        }
        return handler.next(options);
      },
      
      onResponse: (response, handler) {
        if (kDebugMode) {
          debugPrint('📥 RESPONSE[${response.statusCode}] => ${response.requestOptions.uri}');
        }
        return handler.next(response);
      },
      
      onError: (error, handler) async {
        debugPrint('❌ ERROR[${error.response?.statusCode}] => ${error.requestOptions.uri}');
        
        // Handle 401 - refresh token and retry
        if (error.response?.statusCode == 401) {
          final user = _firebaseAuth.currentUser;
          if (user != null) {
            try {
              final newToken = await user.getIdToken(true);
              error.requestOptions.headers['Authorization'] = 'Bearer $newToken';
              
              final response = await _dio.fetch(error.requestOptions);
              return handler.resolve(response);
            } catch (e) {
              debugPrint('❌ Token refresh failed: $e');
            }
          }
        }
        
        return handler.next(error);
      },
    ));
    
    // Logging interceptor (only in debug mode)
    if (kDebugMode) {
      _dio.interceptors.add(LogInterceptor(
        requestBody: true,
        responseBody: true,
        error: true,
      ));
    }
  }
  
  // HTTP Methods
  Future<Response> get(String path, {Map<String, dynamic>? queryParameters}) async {
    return await _dio.get(path, queryParameters: queryParameters);
  }
  
  Future<Response> post(String path, {
    dynamic data,
    ProgressCallback? onSendProgress,
  }) async {
    return await _dio.post(path, data: data, onSendProgress: onSendProgress);
  }
  
  Future<Response> put(String path, {dynamic data}) async {
    return await _dio.put(path, data: data);
  }
  
  Future<Response> delete(String path) async {
    return await _dio.delete(path);
  }
}
```

---

## Step 2: Create Repository Interface (15 minutes)

### File: `lib/core/repositories/interfaces/i_video_repository.dart`

```dart
import 'package:jewtubefirestore/core/model/video.dart';

abstract class IVideoRepository {
  Future<List<Video>> getVideos({
    String? category,
    int? limit,
    int? offset,
  });
  
  Future<Video?> getVideoById(String videoId);
  
  Future<List<Video>> searchVideos(String query);
  
  Future<bool> incrementViewCount(String videoId);
  
  Future<void> deleteVideo(String videoId);
}
```

---

## Step 3: Implement REST Repository (45 minutes)

### File: `lib/core/repositories/api/video_repository.dart`

```dart
import 'package:flutter/foundation.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/repositories/interfaces/i_video_repository.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';

class VideoRepository implements IVideoRepository {
  final ApiService _apiService;
  
  VideoRepository(this._apiService);
  
  @override
  Future<List<Video>> getVideos({
    String? category,
    int? limit,
    int? offset,
  }) async {
    try {
      final response = await _apiService.get(
        '/api/videos',
        queryParameters: {
          if (category != null) 'category': category,
          if (limit != null) 'limit': limit,
          if (offset != null) 'offset': offset,
        },
      );
      
      if (response.data['success'] == true) {
        final List<dynamic> data = response.data['data'];
        return data.map((json) => Video.fromJson(json)).toList();
      }
      
      return [];
    } catch (e) {
      debugPrint('❌ Error fetching videos: $e');
      return [];
    }
  }
  
  @override
  Future<Video?> getVideoById(String videoId) async {
    try {
      final response = await _apiService.get('/api/videos/$videoId');
      
      if (response.data['success'] == true) {
        return Video.fromJson(response.data['data']);
      }
      
      return null;
    } catch (e) {
      debugPrint('❌ Error fetching video $videoId: $e');
      return null;
    }
  }
  
  @override
  Future<List<Video>> searchVideos(String query) async {
    try {
      final response = await _apiService.get(
        '/api/videos/search',
        queryParameters: {'q': query},
      );
      
      if (response.data['success'] == true) {
        final List<dynamic> data = response.data['data'];
        return data.map((json) => Video.fromJson(json)).toList();
      }
      
      return [];
    } catch (e) {
      debugPrint('❌ Error searching videos: $e');
      return [];
    }
  }
  
  @override
  Future<bool> incrementViewCount(String videoId) async {
    try {
      final response = await _apiService.post('/api/videos/$videoId/view');
      return response.data['success'] == true;
    } catch (e) {
      debugPrint('❌ Error incrementing view count: $e');
      return false;
    }
  }
  
  @override
  Future<void> deleteVideo(String videoId) async {
    try {
      await _apiService.delete('/api/videos/$videoId');
    } catch (e) {
      debugPrint('❌ Error deleting video: $e');
      rethrow;
    }
  }
}
```

---

## Step 4: Update Video Model (30 minutes)

### File: `lib/core/model/video.dart`

Add this method to the existing `Video` class:

```dart
// ADD THIS METHOD to existing Video class
Video.fromJson(Map<String, dynamic> json)
    : id = json['id']?.toString(),
      channelID = json['channel_id']?.toString() ?? '',
      channelName = json['channel_name'] ?? '',
      channelImage = json['channel_image'],
      videoTitle = json['title'] ?? '',
      videoURL = json['video_url'],
      audioURL = json['audio_url'],
      category = json['category'] ?? '',
      language = json['language'] ?? 'English',
      views = json['views'] ?? 0,
      videoduration = json['video_duration'] != null 
          ? double.parse(json['video_duration'].toString()) 
          : null,
      thumbNail = json['thumbnail_url'],
      isMp4 = json['is_mp4'] ?? true,
      isPublic = json['is_public'] ?? true,
      uploadTime = json['upload_time'] != null
          ? DateTime.parse(json['upload_time'])
          : null;
```

**Note:** Keep all existing constructors (`fromSnapshot`, `fromAlgoliaMap`, etc.) - just add this new one.

---

## Step 5: Setup Service Locator (20 minutes)

### File: `lib/utils/service_locator.dart`

```dart
import 'package:get_it/get_it.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';
import 'package:jewtubefirestore/core/repositories/interfaces/i_video_repository.dart';
import 'package:jewtubefirestore/core/repositories/api/video_repository.dart';
import 'package:jewtubefirestore/core/viewmodels/homeviewmodel.dart';

final getIt = GetIt.instance;

void setupServiceLocator() {
  // Register API Service
  getIt.registerLazySingleton<ApiService>(() => ApiService());
  
  // Register Repositories
  getIt.registerLazySingleton<IVideoRepository>(
    () => VideoRepository(getIt<ApiService>()),
  );
  
  // Register ViewModels
  getIt.registerFactory<HomeViewModel>(
    () => HomeViewModel(getIt<IVideoRepository>()),
  );
  
  print('✅ Service locator setup complete');
}
```

---

## Step 6: Update HomeViewModel (45 minutes)

### File: `lib/core/viewmodels/homeviewmodel.dart`

**Current:**
```dart
class HomeViewModel extends BaseModel {
  final FirestoreService database = FirestoreService();
  
  Future<void> loadVideos() async {
    setState(ViewState.Busy);
    List<Video> videos = await database.loadAllVideos();
    videosList = videos;
    setState(ViewState.Idle);
  }
}
```

**Updated:**
```dart
class HomeViewModel extends BaseModel {
  final IVideoRepository _videoRepository;
  // Keep existing for features not yet migrated
  final FirestoreService database = FirestoreService();
  
  // Constructor injection
  HomeViewModel(this._videoRepository);
  
  // ... keep all existing properties ...
  
  Future<void> loadVideos({
    bool clearCachedData = false,
    String? category,
    bool notifyState = true,
    required BuildContext context,
  }) async {
    if (notifyState) setState(ViewState.Busy);

    selectedCategory = category;

    if (clearCachedData) {
      clearVideoList();
    }
    
    try {
      // NEW: Use repository instead of direct Firestore
      List<Video> fetchedVideos = await _videoRepository.getVideos(
        category: category,
        limit: videoLimit,
      );
      
      videosList = fetchedVideos;
      loadedVideoIds.clear();
      loadedVideoIds.addAll(fetchedVideos.map((video) => video.id!));
      
      if (videosList!.length > _maxVideoListSize) {
        _trimVideoList();
      }

      if (notifyState) setState(ViewState.Idle);
    } catch (e) {
      debugPrint('❌ Error loading videos: $e');
      if (notifyState) setState(ViewState.Error);
    }
  }
  
  Future<void> loadMoreVideos({required BuildContext context}) async {
    if (isFetchingMoreData) return;

    isFetchingMoreData = true;
    notifyListeners();

    try {
      // NEW: Use repository with offset
      List<Video> moreVideos = await _videoRepository.getVideos(
        category: selectedCategory,
        limit: videoLimit,
        offset: videosList!.length,
      );

      moreVideos = moreVideos.where((video) => !loadedVideoIds.contains(video.id)).toList();

      if (moreVideos.isNotEmpty) {
        if (videosList!.length >= _maxVideoListSize) {
          _trimVideoList();
        }
        
        videosList?.addAll(moreVideos);
        loadedVideoIds.addAll(moreVideos.map((video) => video.id!));
      }

      isFetchingMoreData = false;
      notifyListeners();
    } catch (e) {
      isFetchingMoreData = false;
      notifyListeners();
      debugPrint('❌ Error loading more videos: $e');
    }
  }
  
  // Keep all other existing methods unchanged for now
}
```

---

## Step 7: Update Main App Setup (15 minutes)

### File: `lib/main.dart`

Find the `main()` function and add:

```dart
import 'package:jewtubefirestore/utils/service_locator.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  
  // EXISTING Firebase initialization
  await Firebase.initializeApp(/* ... */);
  
  // NEW: Setup service locator
  setupServiceLocator();
  
  // EXISTING code continues...
  runApp(MyApp());
}
```

Update the Provider registration to use GetIt:

```dart
MultiProvider(
  providers: [
    // NEW: Use factory from GetIt
    ChangeNotifierProvider(create: (_) => getIt<HomeViewModel>()),
    
    // KEEP existing providers that aren't migrated yet
    ChangeNotifierProvider(create: (_) => FirebaseAuthViewModel()),
    ChangeNotifierProvider(create: (_) => VideoPlayViewModel()),
    // ... other existing providers
  ],
  child: MaterialApp(/* ... */),
)
```

---

## Step 8: Test the Integration (30 minutes)

### Manual Testing Checklist

1. **Start the app:**
   ```bash
   flutter run
   ```

2. **Check console logs:**
   - Look for: `✅ Service locator setup complete`
   - Look for: `📤 REQUEST[GET] => https://panel.jewtube.com/api/videos`
   - Look for: `📥 RESPONSE[200] => ...`

3. **Test video loading:**
   - Open home screen
   - Videos should load from REST API
   - Check console for API requests

4. **Test error handling:**
   - Turn off WiFi
   - Try to refresh videos
   - Should see error messages in console

5. **Test authentication:**
   - Log out and log back in
   - Check if Authorization header is present in logs

### Common Issues & Fixes

**Issue: "Connection refused"**
- Check if Laravel backend is running
- Verify `baseUrl` in `ApiService`
- Try: `http://10.0.2.2:8081` for Android emulator

**Issue: "401 Unauthorized"**
- Check Firebase token is being generated
- Verify Laravel Firebase middleware is configured
- Check token in request headers (console logs)

**Issue: "Video.fromJson not found"**
- Make sure you added the `fromJson` constructor to Video model
- Run `flutter pub get` and restart

---

## Step 9: Rollback Plan

If something goes wrong, you can quickly rollback:

### Option 1: Feature Flag (Recommended)

```dart
// lib/utils/service_locator.dart
void setupServiceLocator({bool useRestApi = false}) {
  getIt.registerLazySingleton<ApiService>(() => ApiService());
  
  if (useRestApi) {
    // Use REST API
    getIt.registerLazySingleton<IVideoRepository>(
      () => VideoRepository(getIt<ApiService>()),
    );
  } else {
    // Fallback to Firebase (implement this)
    getIt.registerLazySingleton<IVideoRepository>(
      () => FirebaseVideoRepository(),
    );
  }
  
  getIt.registerFactory<HomeViewModel>(
    () => HomeViewModel(getIt<IVideoRepository>()),
  );
}

// In main.dart
setupServiceLocator(useRestApi: true); // Switch to false to rollback
```

### Option 2: Git Revert

```bash
# If you committed, revert the commit
git revert HEAD

# If not committed, reset changes
git reset --hard HEAD
```

---

## Next Steps After Basic Integration

Once Step 1-8 are working:

1. **Add more repositories:**
   - `IChannelRepository` + implementation
   - `IUserRepository` + implementation
   - `ICommentRepository` + implementation

2. **Improve error handling:**
   - Custom exception classes
   - User-friendly error messages
   - Retry mechanisms

3. **Add caching:**
   - Cache frequently accessed data
   - Reduce API calls

4. **Testing:**
   - Unit tests for repositories
   - Integration tests

5. **Migrate other ViewModels:**
   - `ChannelViewModel`
   - `SearchViewModel`
   - `VideoPlayViewModel`

---

## Command Reference

```bash
# Run app in debug mode
flutter run

# Run with custom base URL
flutter run --dart-define=API_BASE_URL=http://localhost:8081

# Hot reload (while app is running)
# Press 'r' in terminal

# Hot restart (while app is running)
# Press 'R' in terminal

# Clean build
flutter clean && flutter pub get && flutter run

# Check for issues
flutter doctor

# View logs
flutter logs
```

---

## File Checklist

After completing Steps 1-8, you should have:

- [ ] ✅ `lib/core/services/api_service.dart` (NEW)
- [ ] ✅ `lib/core/repositories/interfaces/i_video_repository.dart` (NEW)
- [ ] ✅ `lib/core/repositories/api/video_repository.dart` (NEW)
- [ ] ✅ `lib/utils/service_locator.dart` (UPDATED or NEW)
- [ ] ✅ `lib/core/model/video.dart` (UPDATED - added fromJson)
- [ ] ✅ `lib/core/viewmodels/homeviewmodel.dart` (UPDATED - added constructor)
- [ ] ✅ `lib/main.dart` (UPDATED - setup service locator)

---

## Estimated Time

- **Step 1:** 30 minutes (ApiService)
- **Step 2:** 15 minutes (Interface)
- **Step 3:** 45 minutes (Repository)
- **Step 4:** 30 minutes (Model update)
- **Step 5:** 20 minutes (Service locator)
- **Step 6:** 45 minutes (ViewModel update)
- **Step 7:** 15 minutes (Main setup)
- **Step 8:** 30 minutes (Testing)

**Total: ~3.5 hours** for basic integration

---

## Support & Documentation

- **Full Architecture Doc:** `FLUTTER_MYSQL_INTEGRATION_ARCHITECTURE.md`
- **Existing Patterns:** `docs/ai-context/flutter-app-patterns.md`
- **Architecture Analysis:** `docs/ai-context/flutter-app-architecture-analysis.md`

---

**Remember:** 
- Start small (just videos)
- Test thoroughly
- Keep Firebase as fallback
- Don't modify UI layer
- Commit frequently

Good luck! 🚀
