# Flutter App Architectural Patterns & Best Practices

**Project:** JewTube Mobile Application
**Date:** 2025-09-30
**Purpose:** Detailed guide to architectural patterns and coding standards used in the project

---

## 1. State Management Patterns

### 1.1 Provider + ChangeNotifier Pattern

The app uses the **Provider** package with **ChangeNotifier** for state management following the MVVM pattern.

#### Basic ViewModel Structure

```dart
// Example: lib/core/services/base_model.dart
import 'package:flutter/material.dart';

class BaseModel extends ChangeNotifier {
  ViewState _state = ViewState.Idle;

  ViewState get state => _state;

  void setState(ViewState viewState) {
    _state = viewState;
    notifyListeners();
  }
}
```

#### ViewModel Implementation Pattern

```dart
// Example: HomeViewModel pattern
class HomeViewModel extends BaseModel {
  // State properties
  List<Video>? videosList = [];
  bool isLoading = false;

  // Dependencies
  final FirestoreService database = FirestoreService();

  // Business logic methods
  Future<void> loadVideos({required BuildContext context}) async {
    setState(ViewState.Busy);

    try {
      videosList = await database.loadVideos();
      setState(ViewState.Idle);
      notifyListeners();
    } catch (e) {
      setState(ViewState.Error);
      debugPrint(e.toString());
    }
  }
}
```

#### Provider Registration Pattern

All providers are registered at the app root in `main.dart`:

```dart
MultiProvider(
  providers: [
    ChangeNotifierProvider(create: (_) => FirebaseAuthViewModel()),
    ChangeNotifierProvider(create: (_) => HomeViewModel()),
    ChangeNotifierProvider(create: (_) => VideoPlayViewModel()),
    // ... 19 more providers
  ],
  child: MaterialApp(...)
)
```

**Note:** All providers are created at app start and kept in memory throughout the app lifecycle.

### 1.2 Optimized Consumer Pattern

The app implements custom consumer widgets to prevent unnecessary rebuilds:

```dart
// lib/widgets/optimized_consumer.dart

// Watch specific property only
OptimizedConsumer<HomeViewModel>(
  builder: (context, model, child) {
    return VideoList(videos: model.videosList);
  },
)

// Watch specific property with selector
PropertySelector<HomeViewModel, List<Video>>(
  selector: (model) => model.videosList,
  builder: (context, videos, child) {
    return VideoList(videos: videos);
  },
)

// Watch multiple properties
MultiPropertySelector<HomeViewModel>(
  selectors: [
    (model) => model.videosList,
    (model) => model.isLoading,
  ],
  builder: (context, values, child) {
    final videos = values[0] as List<Video>;
    final isLoading = values[1] as bool;
    return VideoList(videos: videos, isLoading: isLoading);
  },
)
```

### 1.3 BaseView Pattern

For screens that need their own ViewModel instance (not shared):

```dart
// lib/screens/baseview.dart usage
BaseView<SomeViewModel>(
  onModelReady: (model) => model.initialize(),
  builder: (context, model, child) {
    return Scaffold(
      body: model.state == ViewState.Busy
          ? LoadingWidget()
          : ContentWidget(data: model.data),
    );
  },
)
```

---

## 2. Service Layer Patterns

### 2.1 Service Structure

Services handle business logic and data access:

```dart
// Typical service structure
class FirestoreService {
  final db = FirebaseFirestore.instance;
  String? uid;

  // Constructor with optional UID
  FirestoreService({this.uid});

  // CRUD operations
  Future<void> createUser({required AppUser user}) async {
    await db.collection("users").doc(uid).set(user.toMap());
  }

  Future<AppUser?> getUser(String userId) async {
    try {
      var doc = await db.collection('users').doc(userId).get();
      return AppUser.fromSnapshot(doc);
    } catch (e) {
      print(e.toString());
      return null;
    }
  }
}
```

### 2.2 Service Usage Pattern

Services are typically instantiated directly in ViewModels:

```dart
class HomeViewModel extends BaseModel {
  final FirestoreService database = FirestoreService();
  final RecommendationService recommendationService = RecommendationService.instance;

  // Use services in methods
  Future<void> loadVideos() async {
    final videos = await database.loadAllVideos();
    videosList = videos;
    notifyListeners();
  }
}
```

**Note:** Limited dependency injection usage. Most services instantiated directly.

### 2.3 Singleton Service Pattern

Some services use singleton pattern:

```dart
class RecommendationService {
  static final RecommendationService _instance = RecommendationService._internal();
  static RecommendationService get instance => _instance;

  RecommendationService._internal();

  Future<List<Video>> recommendVideos({String? category, int startIndex = 0}) async {
    // Recommendation logic
  }
}
```

---

## 3. Model Patterns

### 3.1 Firestore Model Pattern

Models map directly to Firestore documents:

```dart
class Video {
  String? id;
  String? title;
  String? description;
  String? thumbnailUrl;
  String? videoURL;
  String? channelId;
  Timestamp? uploadTime;
  int? viewsCount;

  Video({
    this.id,
    this.title,
    this.description,
    // ... other properties
  });

  // Create from Firestore snapshot
  factory Video.fromSnapshot(DocumentSnapshot snapshot) {
    final data = snapshot.data() as Map<String, dynamic>;
    return Video(
      id: snapshot.id,
      title: data['title'],
      description: data['description'],
      // ... map other fields
    );
  }

  // Convert to Firestore map
  Map<String, dynamic> toMap() {
    return {
      'title': title,
      'description': description,
      // ... other fields
    };
  }
}
```

### 3.2 Model with Business Logic (Anti-pattern)

Some models contain business logic (should be in services/ViewModels):

```dart
class AppUser extends ChangeNotifier {
  String? uid;
  String? email;
  String? displayName;
  List<String>? subscribedChannels = [];

  // Business logic in model (anti-pattern)
  Future<void> subscribeToChannel(String channelId) async {
    subscribedChannels?.add(channelId);
    notifyListeners();
    // Save to Firestore...
  }
}
```

**Note:** This is an anti-pattern. Business logic should be in ViewModels or Services.

---

## 4. Navigation Patterns

### 4.1 Named Route Pattern

Primary navigation uses named routes:

```dart
// lib/utils/router/routing_names.dart
const String LoginRoute = '/login';
const String MyBottomNavBarRoute = '/bottomnavbar';
const String SearchScreenRoute = '/search';

// Navigation using named routes
Navigator.pushNamed(context, LoginRoute);

// With arguments
Navigator.pushNamed(
  context,
  MyBottomNavBarRoute,
  arguments: 2, // Tab index
);
```

### 4.2 Direct Navigation Pattern

For dynamic routes or when passing complex objects:

```dart
// lib/utils/router/router.dart helpers
navigateTo(context, page: VideoPlayerScreen(video: video));

navigateWithCupertinoRoute(
  context,
  page: ChannelDetailsScreen(channel: channel),
);
```

### 4.3 Nested Navigation Pattern

For mini-player functionality:

```dart
// lib/screens/home/home_navigator.dart
class HomeNavigator extends StatefulWidget {
  final RouteSettings? routeSettings;

  @override
  Widget build(BuildContext context) {
    return Navigator(
      key: navigatorKey,
      onGenerateRoute: (settings) {
        // Inner navigation stack
        return MaterialPageRoute(
          builder: (context) => InnerScreen(),
        );
      },
    );
  }
}
```

### 4.4 Deep Linking Pattern

Using App Links for video sharing:

```dart
// main.dart
void _handleIncomingLinks() {
  _appLinks = AppLinks();

  _sub = _appLinks.uriLinkStream.listen((Uri uri) {
    if (uri.host == 'video') {
      final videoId = uri.queryParameters['id'];
      Navigator.pushNamed(context, '/videopage', arguments: {'videoId': videoId});
    }
  });
}
```

---

## 5. UI Patterns

### 5.1 Feature-Based Widget Organization

Each feature screen has local widgets:

```
screens/channel_owner/
├── upload_video_screen.dart
├── my_channel_screen.dart
└── local_widgets/
    ├── video_upload_progress.dart
    ├── channel_stats_card.dart
    └── video_thumbnail_picker.dart
```

### 5.2 Shared Widget Pattern

Reusable widgets in `lib/widgets/`:

```dart
// lib/widgets/recommended_video_thumbnail.dart
class RecommendedVideoThumbnail extends StatelessWidget {
  final Video video;
  final VoidCallback onTap;

  const RecommendedVideoThumbnail({
    required this.video,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Column(
        children: [
          // Thumbnail image
          CachedNetworkImage(imageUrl: video.thumbnailUrl),
          // Video info
          VideoInfoWidget(video: video),
        ],
      ),
    );
  }
}
```

### 5.3 Loading State Pattern

Standard loading state handling:

```dart
Widget build(BuildContext context) {
  final model = Provider.of<HomeViewModel>(context);

  if (model.state == ViewState.Busy) {
    return Center(child: CircularProgressIndicator());
  }

  if (model.state == ViewState.Error) {
    return ErrorWidget(message: 'Failed to load');
  }

  return ContentWidget(data: model.data);
}
```

### 5.4 List View Optimization Pattern

Optimized list rendering:

```dart
// lib/widgets/optimized_list_view.dart
class OptimizedListView extends StatelessWidget {
  final List<Video> videos;

  @override
  Widget build(BuildContext context) {
    return ListView.builder(
      itemCount: videos.length,
      itemBuilder: (context, index) {
        return VideoListItem(video: videos[index]);
      },
      // Optimization parameters
      cacheExtent: 200.0,
      physics: BouncingScrollPhysics(),
    );
  }
}
```

---

## 6. Performance Optimization Patterns

### 6.1 Memory Management Pattern

Centralized memory management:

```dart
// lib/utils/memory_manager.dart usage
class _MyAppState extends State<MyApp> with WidgetsBindingObserver {
  final MemoryManager _memoryManager = MemoryManager();

  @override
  void initState() {
    super.initState();
    _memoryManager.startPeriodicCleanup();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.paused) {
      _memoryManager.trimImageCache();
    }
  }

  @override
  void dispose() {
    _memoryManager.dispose();
    super.dispose();
  }
}
```

### 6.2 Image Caching Pattern

Optimized image loading:

```dart
// lib/widgets/memory_network_image_view.dart
class MemoryNetworkImageView extends StatelessWidget {
  final String imageUrl;

  @override
  Widget build(BuildContext context) {
    return CachedNetworkImage(
      imageUrl: imageUrl,
      memCacheWidth: 300,  // Limit memory usage
      memCacheHeight: 300,
      placeholder: (context, url) => ShimmerLoading(),
      errorWidget: (context, url, error) => ErrorImage(),
    );
  }
}
```

### 6.3 Pagination Pattern

Load more data pattern:

```dart
class HomeViewModel extends BaseModel {
  bool isFetchingMoreData = false;
  static const int _maxVideoListSize = 100;

  Future<void> loadMoreVideos({required BuildContext context}) async {
    if (isFetchingMoreData) return; // Prevent multiple requests

    isFetchingMoreData = true;
    notifyListeners();

    try {
      List<Video> moreVideos = await database.loadVideos(
        startIndex: videosList!.length
      );

      // Trim list if too large
      if (videosList!.length >= _maxVideoListSize) {
        _trimVideoList();
      }

      videosList?.addAll(moreVideos);
      isFetchingMoreData = false;
      notifyListeners();
    } catch (e) {
      isFetchingMoreData = false;
      notifyListeners();
    }
  }

  void _trimVideoList() {
    // Keep only the last 50 videos
    if (videosList!.length > 50) {
      videosList = videosList!.sublist(videosList!.length - 50);
    }
  }
}
```

### 6.4 Performance Tracking Pattern

Track slow operations:

```dart
// lib/utils/app_optimizer.dart usage
Future<void> loadExpensiveData() async {
  return AppOptimizer.instance.trackAsyncPerformance(
    'loadExpensiveData',
    () async {
      // Expensive operation
      final data = await database.loadData();
      return data;
    },
  );
}
```

---

## 7. Firebase Integration Patterns

### 7.1 Firebase Query Pattern

Standard Firestore query:

```dart
Future<List<Video>> loadVideosByCategory(String category) async {
  Query ref = FirebasePath.allVideosC
      .where('category', isEqualTo: category)
      .orderBy('uploadTime', descending: true)
      .limit(20);

  var snapshot = await ref.get();
  return snapshot.docs.map((doc) => Video.fromSnapshot(doc)).toList();
}
```

### 7.2 Real-time Listener Pattern

Subscribe to real-time updates:

```dart
StreamSubscription? _videoSubscription;

void listenToVideoUpdates(String videoId) {
  _videoSubscription = FirebaseFirestore.instance
      .collection('videos')
      .doc(videoId)
      .snapshots()
      .listen((snapshot) {
        final video = Video.fromSnapshot(snapshot);
        updateVideo(video);
      });
}

@override
void dispose() {
  _videoSubscription?.cancel();
  super.dispose();
}
```

### 7.3 Batch Write Pattern

Multiple writes in single transaction:

```dart
Future<void> batchUpdateVideos(List<Video> videos) async {
  final batch = FirebaseFirestore.instance.batch();

  for (var video in videos) {
    final ref = FirebaseFirestore.instance.collection('videos').doc(video.id);
    batch.update(ref, video.toMap());
  }

  await batch.commit();
}
```

---

## 8. Error Handling Patterns

### 8.1 Try-Catch Pattern

Standard error handling:

```dart
Future<void> loadData() async {
  try {
    setState(ViewState.Busy);
    final data = await database.fetchData();
    this.data = data;
    setState(ViewState.Idle);
  } catch (e) {
    setState(ViewState.Error);
    debugPrint('Error loading data: $e');
    Methods.showToast(message: 'Failed to load data');
  }
}
```

### 8.2 Firebase Exception Handling

Specific Firebase error handling:

```dart
// lib/utils/firebase_exception_handler.dart
class FirebaseExceptionHandler {
  static String handleAuthException(FirebaseAuthException e) {
    switch (e.code) {
      case 'user-not-found':
        return 'No user found with this email.';
      case 'wrong-password':
        return 'Wrong password provided.';
      case 'email-already-in-use':
        return 'Email already in use.';
      default:
        return 'Authentication error: ${e.message}';
    }
  }
}
```

---

## 9. Utility Patterns

### 9.1 Extension Methods

Dart extensions for cleaner code:

```dart
// lib/utils/extensions/string_extension.dart
extension StringExtension on String {
  RoutingData get getRoutingData {
    final uri = Uri.parse(this);
    return RoutingData(
      route: uri.path,
      queryParameters: uri.queryParameters,
    );
  }
}

// Usage
final routingData = settings.name!.getRoutingData;
```

### 9.2 Helper Methods Pattern

Centralized utility methods:

```dart
// lib/utils/methods.dart (note: this file is too large at 954 lines)
class Methods {
  static showToast({required String? message}) {
    Fluttertoast.showToast(
      msg: message ?? 'Unexpected error',
      backgroundColor: Colors.red,
      textColor: Colors.white,
    );
  }

  static Future<void> shareVideoLink(String link) async {
    if (link.isNotEmpty) {
      Share.share(link);
    }
  }

  static Future<Uint8List?> generateThumbnail(String videoPath) async {
    return await VideoThumbnail.thumbnailData(
      video: videoPath,
      imageFormat: ImageFormat.JPEG,
      maxWidth: 300,
      quality: 75,
    );
  }
}
```

---

## 10. Dependency Injection Pattern

### 10.1 GetIt Service Locator (Limited Usage)

```dart
// lib/utils/locator.dart
GetIt locator = GetIt.instance;

void setupLocator() {
  locator.registerLazySingleton(() => NavigationService());
  locator.registerFactory(() => HomeViewModel());
}

// Usage
final navigationService = locator<NavigationService>();
```

**Note:** Currently only 2 services registered. Most dependencies created directly.

### 10.2 Direct Instantiation Pattern (Current Practice)

Most common pattern in the codebase:

```dart
class HomeViewModel extends BaseModel {
  // Direct instantiation
  final FirestoreService database = FirestoreService();
  final RecommendationService recommendationService = RecommendationService.instance;
}
```

---

## 11. Testing Patterns (Limited)

### 11.1 Manual Testing Pattern

Current testing approach uses manual test files:

```dart
// lib/testings/home_testing.dart
class HomeTesting extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Column(
        children: [
          ElevatedButton(
            onPressed: () => testLoadVideos(),
            child: Text('Test Load Videos'),
          ),
          ElevatedButton(
            onPressed: () => testPagination(),
            child: Text('Test Pagination'),
          ),
        ],
      ),
    );
  }

  Future<void> testLoadVideos() async {
    // Manual test logic
  }
}
```

**Note:** No automated unit tests or widget tests found.

---

## 12. Configuration Patterns

### 12.1 App Configuration

```dart
// lib/utils/appdata.dart
class AppData {
  static ThemeMode? themeMode;
  static const String appName = 'JewTube';
  static const String baseUrl = 'https://api.jewtube.com';

  // Firebase collections
  static const String videosCollection = 'videos';
  static const String usersCollection = 'users';
}
```

### 12.2 Firebase Path Constants

```dart
// lib/utils/firebasepath.dart
class FirebasePath {
  static CollectionReference get allVideosC =>
      FirebaseFirestore.instance.collection('videos');

  static CollectionReference get usersC =>
      FirebaseFirestore.instance.collection('users');

  static CollectionReference get channelsC =>
      FirebaseFirestore.instance.collection('channels');
}
```

---

## 13. Best Practices Summary

### Do's ✅

1. **Use Provider for State Management**: Established pattern, works well
2. **Separate UI and Business Logic**: Keep ViewModels separate from widgets
3. **Use Local Widgets**: Feature-specific widgets in local_widgets/ directories
4. **Optimize Images**: Use CachedNetworkImage with memory limits
5. **Handle Errors**: Always wrap async operations in try-catch
6. **Use Extensions**: Dart extensions for cleaner code
7. **Implement Pagination**: Don't load all data at once
8. **Track Performance**: Use AppOptimizer for slow operations

### Don'ts ❌

1. **Don't Create God Objects**: Split large services (looking at you, FirestoreService)
2. **Don't Put Business Logic in Models**: Models should be data containers only
3. **Don't Ignore Testing**: Add automated tests
4. **Don't Hardcode Secrets**: Use environment variables
5. **Don't Create Massive UI Files**: Extract components from 900+ line files
6. **Don't Skip Error Handling**: Always handle exceptions
7. **Don't Forget Memory Management**: Clean up listeners and subscriptions
8. **Don't Mix Navigation Patterns**: Stick to named routes

---

## 14. Pattern Migration Path

For new features, follow this improved pattern:

```dart
// 1. Create service interface
abstract class IVideoService {
  Future<List<Video>> loadVideos({String? category});
  Future<Video> getVideo(String id);
}

// 2. Implement service
class VideoService implements IVideoService {
  final FirebaseFirestore _firestore;

  VideoService(this._firestore);

  @override
  Future<List<Video>> loadVideos({String? category}) async {
    // Implementation
  }
}

// 3. Register in locator
void setupLocator() {
  locator.registerLazySingleton<IVideoService>(
    () => VideoService(FirebaseFirestore.instance)
  );
}

// 4. Use in ViewModel
class HomeViewModel extends BaseModel {
  final IVideoService _videoService;

  HomeViewModel(this._videoService);

  Future<void> loadVideos() async {
    final videos = await _videoService.loadVideos();
    // ...
  }
}

// 5. Add tests
void main() {
  group('HomeViewModel', () {
    late HomeViewModel viewModel;
    late MockVideoService mockService;

    setUp(() {
      mockService = MockVideoService();
      viewModel = HomeViewModel(mockService);
    });

    test('loads videos successfully', () async {
      // Test implementation
    });
  });
}
```

---

*Document maintained as living reference for JewTube mobile app development*
