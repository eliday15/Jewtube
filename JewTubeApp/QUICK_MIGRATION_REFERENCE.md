# Quick Migration Reference

Quick lookup for common patterns and solutions.

---

## The 4-Step Migration Pattern

### Step 1: Check Repository Interface
```dart
// Does this method exist in the interface?
// lib/core/repositories/i_video_repository.dart

abstract class IVideoRepository {
  Future<Video> getVideoById(String id);  // ← Check if here
}
```

### Step 2: Implement in Repository
```dart
// If not, add to: lib/core/repositories/api_video_repository.dart

@override
Future<Video> getVideoById(String id) async {
  try {
    final response = await _apiService.dio.get('/videos/$id');
    return _apiService.handleResponse(response, (json) => Video.fromApi(json));
  } on DioException catch (e) {
    throw _handleDioException(e);
  }
}
```

### Step 3: Inject in ViewModel
```dart
// Constructor injection pattern
class HomeViewModel extends BaseModel {
  final IVideoRepository _videoRepository;

  HomeViewModel(this._videoRepository);
}
```

### Step 4: Call from ViewModel
```dart
// Use the injected repository
try {
  final video = await _videoRepository.getVideoById(videoId);
  // Update state
  notifyListeners();
} on ApiException catch (e) {
  Methods.showSnackbar(context, message: 'Error: ${e.message}');
}
```

---

## Common Replacements

### Getting Single Item
```dart
// OLD
final video = await database.getVideo(videoId);

// NEW
final video = await _videoRepository.getVideoById(videoId);
```

### Getting List (Paginated)
```dart
// OLD
final videos = await database.getHomeVideos();

// NEW
final response = await _videoRepository.getHomeVideos(
  page: 1,
  perPage: 20,
);
final videos = response.items;
```

### Creating Item
```dart
// OLD
await database.createVideo(video);

// NEW
final created = await _videoRepository.create(video);
```

### Updating Item
```dart
// OLD
await database.updateVideo(video);

// NEW
final updated = await _videoRepository.update(video);
```

### Deleting Item
```dart
// OLD
await database.deleteVideo(videoId);

// NEW
await _videoRepository.deleteVideo(videoId);
```

### Toggling Boolean (Like/Subscribe)
```dart
// OLD
final liked = await database.toggleLike(videoId);

// NEW
final isLiked = await _videoRepository.toggleLike(videoId);
```

---

## Error Handling Quick Pattern

```dart
try {
  final result = await _repository.doSomething();
  // Success - update state
  notifyListeners();
} on ApiException catch (e) {
  // API error - show to user
  debugPrint('API Error: ${e.message}');
  Methods.showSnackbar(context, message: e.message);
} catch (e) {
  // Unexpected error - log and show generic message
  debugPrint('Error: $e');
  Methods.showSnackbar(context, message: 'Something went wrong');
}
```

---

## Repository Access Methods

### From ViewModel (Constructor - PREFERRED)
```dart
class HomeViewModel extends BaseModel {
  final IVideoRepository _videoRepository;

  HomeViewModel(this._videoRepository);

  // Use _videoRepository anywhere in the class
}
```

### From Service/Utility (Via Locator - FALLBACK)
```dart
import 'package:jewtubefirestore/utils/locator.dart';

final videoRepository = locator<IVideoRepository>();
final video = await videoRepository.getVideoById(id);
```

### From Screen (Via Provider - NOT PREFERRED)
```dart
// Only if ViewModel is not available
final repository = Provider.of<IVideoRepository>(context);
```

---

## Available Repositories Quick List

```dart
// Access all repositories via locator or constructor injection
locator<IVideoRepository>()      // Videos, likes, views
locator<IChannelRepository>()    // Channels, subscriptions
locator<ICommentRepository>()    // Comments
locator<ICategoryRepository>()   // Categories
locator<ApiReportRepository>()   // Reports
locator<AdApiRepository>()       // Ads
```

---

## State Management Quick Patterns

### Loading State
```dart
// Use ViewState for loading indicators
setState(ViewState.Busy);  // Show loading
setState(ViewState.Idle);  // Hide loading
setState(ViewState.Error); // Show error

// In UI
if (viewModel.state == ViewState.Busy) {
  return CircularProgressIndicator();
}
```

### Notify Listeners
```dart
// Whenever state changes
myVariable = newValue;
notifyListeners();  // Tell UI to rebuild
```

### Pagination State
```dart
int _currentPage = 1;           // Track current page
bool _hasMoreData = true;       // Track if more data exists
Set<String> loadedIds = {};     // Track loaded item IDs
bool isFetchingMore = false;    // Track loading state
```

---

## ViewModel Constructor Pattern

```dart
// OLD WAY - Direct database access
class MyViewModel extends BaseModel {
  Future<void> loadData() {
    final video = await database.getVideo(id);  // ❌ Not testable
  }
}

// NEW WAY - Dependency injection
class MyViewModel extends BaseModel {
  final IVideoRepository _videoRepository;

  MyViewModel(this._videoRepository);  // ✓ Testable, flexible

  Future<void> loadData() {
    final video = await _videoRepository.getVideoById(id);
  }
}

// Registration in locator
locator.registerFactory(
  () => MyViewModel(locator<IVideoRepository>())
);
```

---

## Pagination Implementation Pattern

```dart
class ListViewModel extends BaseModel {
  List<Item> items = [];
  Set<String> loadedIds = {};
  int _page = 1;
  bool _hasMore = true;
  bool _loading = false;

  Future<void> loadMore() async {
    if (_loading || !_hasMore) return;

    _loading = true;
    notifyListeners();

    try {
      final response = await _repository.getItems(page: _page + 1);

      final newItems = response.items
          .where((item) => !loadedIds.contains(item.id))
          .toList();

      if (newItems.isNotEmpty) {
        items.addAll(newItems);
        loadedIds.addAll(newItems.map((i) => i.id!));
        _page++;
      }

      _hasMore = response.hasMore;
    } catch (e) {
      debugPrint('Error: $e');
    } finally {
      _loading = false;
      notifyListeners();
    }
  }
}
```

---

## TODO Comment Standards

### Need to Implement API Method
```dart
// TODO: Implement video upload via API
// This requires:
// 1. AWS S3 upload capability
// 2. API endpoint to create video record
// 3. Media conversion integration
```

### Need Repository Method
```dart
// TODO: Implement watch history via API
// Method: _watchHistoryRepository.addToHistory(videoId)
debugPrint('Watch history needs implementation');
```

### External Check Needed
```dart
// TODO: Check if user exists via API
// Current: Assume user exists if authenticated
// Required: Call user repository to verify
```

### Placeholder Feature
```dart
// TODO: Implement category filtering
// Currently showing all categories - needs filter UI
debugPrint('Category filtering not yet implemented');
```

---

## Data Model Pattern

```dart
class MyEntity {
  final String? id;
  final String? name;

  MyEntity({this.id, this.name});

  // Parse from API
  factory MyEntity.fromApi(Map<String, dynamic> json) {
    return MyEntity(
      id: json['id'] as String?,
      name: json['name'] as String?,
    );
  }

  // Convert to JSON
  Map<String, dynamic> toJson() => {
    'id': id,
    'name': name,
  };
}
```

---

## Common API Patterns

### GET Single Item
```dart
// API: GET /videos/123
final response = await _apiService.dio.get('/videos/$id');
return _apiService.handleResponse(response, (json) => Video.fromApi(json));
```

### GET List (Paginated)
```dart
// API: GET /videos?page=1&per_page=20
final response = await _apiService.dio.get(
  '/videos',
  queryParameters: {'page': page, 'per_page': perPage},
);
return _apiService.handlePaginatedResponse(response, (json) => Video.fromApi(json));
```

### POST Create
```dart
// API: POST /videos
final response = await _apiService.dio.post(
  '/videos',
  data: video.toJson(),
);
return _apiService.handleResponse(response, (json) => Video.fromApi(json));
```

### PUT Update
```dart
// API: PUT /videos/123
final response = await _apiService.dio.put(
  '/videos/${video.id}',
  data: video.toJson(),
);
return _apiService.handleResponse(response, (json) => Video.fromApi(json));
```

### DELETE
```dart
// API: DELETE /videos/123
await _apiService.dio.delete('/videos/$id');
```

### POST Action (Like, Subscribe, etc.)
```dart
// API: POST /videos/123/like
final response = await _apiService.dio.post('/videos/$id/like');
return _apiService.handleResponse(response, (json) => json['liked'] as bool);
```

---

## Debugging & Logging

```dart
// Always use debugPrint with PREFIX
debugPrint('[API] Loading videos');
debugPrint('[ERROR] Failed to load: $error');
debugPrint('[VIDEO] Deleted video $videoId');

// Example in repository method
@override
Future<Video> getVideoById(String id) async {
  debugPrint('[API] Fetching video: $id');
  try {
    final response = await _apiService.dio.get('/videos/$id');
    debugPrint('[API] Video fetched successfully');
    return _apiService.handleResponse(response, (json) => Video.fromApi(json));
  } on DioException catch (e) {
    debugPrint('[API] Error fetching video: ${e.message}');
    throw _handleDioException(e);
  }
}
```

---

## Testing Checklist

- [ ] Method exists in repository interface
- [ ] Method implemented in API repository
- [ ] Repository registered in locator
- [ ] ViewModel receives repository via constructor
- [ ] Error handling includes both `ApiException` and generic exceptions
- [ ] User gets feedback via `Methods.showSnackbar()`
- [ ] State updates with `notifyListeners()` or `setState()`
- [ ] Pagination state tracked (`_currentPage`, `_hasMoreData`)
- [ ] Duplicates filtered with `Set<String>`
- [ ] All API calls wrapped in try-catch
- [ ] Logging added with `debugPrint()`
- [ ] TODOs added for incomplete features

---

## File Location Reference

```
lib/
├── core/
│   ├── repositories/
│   │   ├── i_video_repository.dart          (Interface)
│   │   ├── api_video_repository.dart        (Implementation)
│   │   └── i_[entity]_repository.dart       (Add new here)
│   │
│   ├── viewmodels/
│   │   ├── homeviewmodel.dart               (Example)
│   │   └── [entity]_view_model.dart         (Add new here)
│   │
│   ├── model/
│   │   ├── video.dart
│   │   └── [entity].dart
│   │
│   └── services/
│       └── api_service.dart                 (Core HTTP service)
│
├── screens/
│   ├── home/
│   ├── [feature]/
│   │   ├── [entity]_list_screen.dart
│   │   └── local_widgets/
│   │       └── [entity]_card.dart
│
└── utils/
    ├── locator.dart                         (DI registration)
    └── methods.dart                         (showSnackbar, etc.)
```

---

## One-Minute Reference

| What | Where | Pattern |
|------|-------|---------|
| Define API methods | `i_*_repository.dart` | abstract methods |
| Implement API | `api_*_repository.dart` | class with `@override` |
| Register DI | `locator.dart` | `setupLocator()` function |
| Use in ViewModel | constructor | `MyViewModel(this._repo)` |
| Call API | ViewModel method | `await _repo.method()` |
| Show result | UI | `Consumer<ViewModel>` |
| Handle error | try-catch | `ApiException` + `Methods.showSnackbar()` |
| Update state | notifyListeners() | called in catch or finally |
| Pagination | ViewModel | `_currentPage`, `_hasMoreData` |
| Duplicates | `Set<String>` | track loaded IDs |

