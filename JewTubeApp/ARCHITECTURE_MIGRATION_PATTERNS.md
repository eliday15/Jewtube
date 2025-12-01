# Architecture Migration Patterns - Database Replacement Guide

This document outlines the established patterns from the Firebase-to-MySQL migration for replacing `database.method()` calls throughout the Flutter codebase.

## Overview

The migration follows a **Clean Architecture** pattern with clear separation of concerns:

```
UI Layer (Screens)
        ↓
ViewModel/Provider Layer (State Management)
        ↓
Repository Layer (Data Abstraction)
        ↓
API Service Layer (HTTP Client)
        ↓
Laravel Backend (REST API)
```

---

## Standard Patterns

### 1. Dependency Injection via Locator

**File**: `/lib/utils/locator.dart`

All dependencies are registered in a centralized service locator using `get_it` package:

```dart
GetIt locator = GetIt.instance;

void setupLocator() {
  // Core services
  locator.registerLazySingleton(() => NavigationService());
  locator.registerLazySingleton(() => ApiService());

  // Repositories (concrete implementations)
  locator.registerLazySingleton(() => ApiVideoRepository(locator<ApiService>()));
  locator.registerLazySingleton(() => ApiChannelRepository(locator<ApiService>()));
  locator.registerLazySingleton(() => ApiCategoryRepository(locator<ApiService>()));
  locator.registerLazySingleton(() => ApiCommentRepository(locator<ApiService>()));

  // Register interfaces (for dependency injection)
  locator.registerLazySingleton<IVideoRepository>(
    () => locator<ApiVideoRepository>(),
  );
  locator.registerLazySingleton<IChannelRepository>(
    () => locator<ApiChannelRepository>(),
  );

  // ViewModels
  locator.registerFactory(() => HomeViewModel(
    locator<IVideoRepository>(),
    locator<IChannelRepository>(),
  ));
  locator.registerFactory(() => ChannelViewModel(
    locator<IChannelRepository>(),
  ));
}
```

**Key Points**:
- **Lazy Singleton**: Services and repositories are created once and reused
- **Factory**: ViewModels are created fresh each time (important for state isolation)
- **Interface-based**: Use abstract interfaces for dependency injection
- **Hierarchical**: Services depend on ApiService, ViewModels depend on Repositories

---

### 2. Repository Pattern (Data Abstraction)

#### Interface Definition

**Example**: `/lib/core/repositories/i_video_repository.dart`

```dart
abstract class IVideoRepository {
  Future<PaginatedApiResponse<Video>> getHomeVideos({
    int page = 1,
    int perPage = 20,
    bool random = true,
  });

  Future<PaginatedApiResponse<Video>> getVideosByCategory(
    String categoryId, {
    int page = 1,
    int perPage = 20,
  });

  Future<Video> getVideoById(String id);
  Future<void> incrementView(String videoId);
  Future<bool> toggleLike(String videoId);
  Future<void> deleteVideo(String videoId);
}
```

**Pattern Rules**:
1. Define all methods as abstract
2. Use descriptive names aligned with API endpoints
3. Return typed responses (`Video`, `PaginatedApiResponse<Video>`, etc.)
4. Include pagination parameters (page, perPage) for list endpoints
5. Use optional parameters for filters
6. Document complex parameters with comments

#### Implementation (REST API)

**Example**: `/lib/core/repositories/api_video_repository.dart`

```dart
class ApiVideoRepository implements IVideoRepository {
  final ApiService _apiService;

  ApiVideoRepository(this._apiService);

  @override
  Future<PaginatedApiResponse<Video>> getHomeVideos({
    int page = 1,
    int perPage = 20,
    bool random = true,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/videos',
        queryParameters: {
          'page': page,
          'per_page': perPage,
          'random': random.toString(),
        },
      );

      return _apiService.handlePaginatedResponse(
        response,
        (json) => Video.fromApi(json),
      );
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  @override
  Future<Video> getVideoById(String id) async {
    try {
      final response = await _apiService.dio.get('/videos/$id');

      return _apiService.handleResponse(
        response,
        (json) => Video.fromApi(json),
      );
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  // Helper method for DioException handling
  ApiException _handleDioException(DioException e) {
    debugPrint('DioException: ${e.message}');

    if (e.response != null) {
      return ApiException(
        message: e.response?.data['message'] ?? e.message ?? 'Network error',
        errorCode: e.response?.statusCode.toString() ?? 'NETWORK_ERROR',
        statusCode: e.response?.statusCode ?? 0,
      );
    }

    return ApiException(
      message: e.message ?? 'Network error',
      errorCode: 'NETWORK_ERROR',
      statusCode: 0,
    );
  }
}
```

**Pattern Rules**:
1. Accept `ApiService` in constructor via DI
2. Use `try-catch` for all API calls
3. Wrap Dio exceptions properly with `_handleDioException()`
4. Use `_apiService.handleResponse()` or `_apiService.handlePaginatedResponse()`
5. Parse responses with model's `fromApi()` factory constructor
6. Keep logic minimal - focus on API mapping

---

### 3. API Service Layer

**File**: `/lib/core/services/api_service.dart`

```dart
class ApiService {
  late final Dio _dio;
  final FirebaseAuth _firebaseAuth = FirebaseAuth.instance;

  static const String baseUrl = 'https://mercadoprotest.bluemango.com.mx/api/v1';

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
    // Auth interceptor - adds Firebase token to all requests
    _dio.interceptors.add(InterceptorsWrapper(
      onRequest: (options, handler) async {
        final user = _firebaseAuth.currentUser;
        if (user != null) {
          try {
            final idToken = await user.getIdToken();
            options.headers['Authorization'] = 'Bearer $idToken';
          } catch (e) {
            debugPrint('Error getting Firebase token: $e');
          }
        }
        return handler.next(options);
      },

      onError: (error, handler) async {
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
              debugPrint('Token refresh failed: $e');
            }
          }
        }
        return handler.next(error);
      },
    ));
  }

  Dio get dio => _dio;

  /// Helper to handle success/error API responses
  T handleResponse<T>(Response response, T Function(dynamic) parser) {
    final data = response.data;

    if (data is Map<String, dynamic>) {
      if (data['success'] == true) {
        return parser(data['data']);
      } else {
        throw ApiException(
          message: data['message'] ?? 'Unknown error',
          errorCode: data['error'] ?? 'ERROR',
          statusCode: response.statusCode ?? 400,
        );
      }
    }

    throw ApiException(
      message: 'Invalid response format',
      errorCode: 'INVALID_RESPONSE',
      statusCode: response.statusCode ?? 500,
    );
  }

  /// Helper to handle paginated responses
  PaginatedApiResponse<T> handlePaginatedResponse<T>(
    Response response,
    T Function(dynamic) parser,
  ) {
    final data = response.data;

    if (data is Map<String, dynamic>) {
      if (data['success'] == true) {
        final items = (data['data'] as List).map((e) => parser(e)).toList();
        final pagination = PaginationInfo.fromJson(data['pagination']);

        return PaginatedApiResponse(
          items: items,
          pagination: pagination,
        );
      } else {
        throw ApiException(
          message: data['message'] ?? 'Unknown error',
          errorCode: data['error'] ?? 'ERROR',
          statusCode: response.statusCode ?? 400,
        );
      }
    }

    throw ApiException(
      message: 'Invalid response format',
      errorCode: 'INVALID_RESPONSE',
      statusCode: response.statusCode ?? 500,
    );
  }
}

// Custom exception for API errors
class ApiException implements Exception {
  final String message;
  final String errorCode;
  final int statusCode;

  ApiException({
    required this.message,
    required this.errorCode,
    required this.statusCode,
  });

  @override
  String toString() => 'ApiException: $message (Code: $errorCode)';
}
```

**Key Features**:
- **Singleton Pattern**: Single Dio instance for all requests
- **Auth Interceptor**: Automatically adds Firebase token to headers
- **Token Refresh**: Handles 401 errors by refreshing token
- **Response Handlers**: Standardized response parsing
- **Centralized Error Handling**: All API errors become ApiException

---

### 4. ViewModel Pattern

#### Complete ViewModel Example

**File**: `/lib/core/viewmodels/homeviewmodel.dart`

```dart
import 'package:provider/provider.dart';

class HomeViewModel extends BaseModel {
  // Dependency injection
  final IVideoRepository _videoRepository;
  final IChannelRepository _channelRepository;

  HomeViewModel(this._videoRepository, this._channelRepository);

  // State variables
  List<Video>? videosList = [];
  Set<String> loadedVideoIds = {};
  bool isFetchingMoreData = false;
  int _currentPage = 1;
  bool _hasMoreData = true;
  String? _lastError;

  /// Load initial videos (pull-to-refresh)
  Future<void> loadVideos({
    bool clearCachedData = false,
    String? category,
    bool notifyState = true,
    required BuildContext context,
  }) async {
    if (notifyState) setState(ViewState.Busy);

    // Reset pagination state if refreshing
    if (clearCachedData) {
      videosList?.clear();
      loadedVideoIds.clear();
      _currentPage = 1;
      _hasMoreData = true;
      _lastError = null;
    }

    try {
      final PaginatedApiResponse<Video> response;

      // Call repository method based on category filter
      if (category != null && category.isNotEmpty) {
        response = await _videoRepository.getVideosByCategory(
          category,
          page: 1,
          perPage: 20,
        );
      } else {
        response = await _videoRepository.getHomeVideos(
          page: 1,
          perPage: 20,
        );
      }

      videosList = response.items;
      loadedVideoIds.addAll(response.items.map((video) => video.id!));
      _currentPage = 1;
      _hasMoreData = response.hasMore;
      _lastError = null;

    } on ApiException catch (e) {
      _lastError = e.message;
      debugPrint('API Error: ${e.message}');

      if (notifyState) {
        setState(ViewState.Idle);
        if (context.mounted) {
          Methods.showSnackbar(
            context,
            message: 'Failed to load videos: ${e.message}',
          );
        }
      }
      return;

    } catch (e) {
      _lastError = 'Failed to load videos';
      debugPrint('Error: $e');

      if (notifyState) {
        setState(ViewState.Idle);
        if (context.mounted) {
          Methods.showSnackbar(context, message: 'Failed to load videos');
        }
      }
      return;
    }

    if (notifyState) setState(ViewState.Idle);
  }

  /// Load more videos (infinite scroll)
  Future<void> loadMoreVideos({required BuildContext context}) async {
    if (isFetchingMoreData || !_hasMoreData) return;

    isFetchingMoreData = true;
    notifyListeners();

    try {
      final response = await _videoRepository.getHomeVideos(
        page: _currentPage + 1,
        perPage: 20,
      );

      // Filter out duplicates
      final newVideos = response.items
          .where((video) => !loadedVideoIds.contains(video.id))
          .toList();

      if (newVideos.isNotEmpty) {
        videosList?.addAll(newVideos);
        loadedVideoIds.addAll(newVideos.map((video) => video.id!));
        _currentPage++;
      }

      _hasMoreData = response.hasMore;
      _lastError = null;

    } on ApiException catch (e) {
      _lastError = e.message;
      debugPrint('API Error: ${e.message}');
    } catch (e) {
      _lastError = 'Failed to load more videos';
      debugPrint('Error: $e');
    } finally {
      isFetchingMoreData = false;
      notifyListeners();
    }
  }

  /// Delete a video
  Future<void> deleteVideo(context, {required Video video}) async {
    try {
      await _videoRepository.deleteVideo(video.id!);

      // Update UI by removing video from list
      List<Video> dummylist = [];
      dummylist.addAll(videosList!);
      videosList = null;
      notifyListeners();

      dummylist.remove(video);

      Future.delayed(Duration(seconds: 1), () {
        videosList = [];
        videosList!.addAll(dummylist);
        setState(ViewState.Idle);
      });

    } catch (e) {
      debugPrint('Error deleting video: $e');
      Methods.showSnackbar(context, message: 'Delete failed: $e');
    }
  }

  /// Increment view count (fail-silent)
  Future<bool> increaseViewCountInFirestore(context, {required Video video}) async {
    try {
      // Optimistic update
      video.views = (video.views ?? 0) + 1;

      // Call API (fail-silent if it fails)
      await _videoRepository.incrementView(video.id!);
      return true;

    } catch (e) {
      debugPrint('Error incrementing view count: $e');
      return false;
    }
  }

  // Getters for UI
  bool get hasMoreVideos => _hasMoreData;
  String? get lastError => _lastError;
}
```

**Pattern Rules for ViewModels**:
1. Accept repositories via constructor (DI)
2. Extend `BaseModel` for state management
3. Use `setState(ViewState.X)` for loading states
4. Call `notifyListeners()` when state changes
5. Handle both `ApiException` and generic `Exception`
6. Show error messages to user via `Methods.showSnackbar()`
7. Use `debugPrint()` for logging
8. Implement pagination with `_currentPage`, `_hasMoreData`
9. Filter duplicates using a `Set<String>` for IDs
10. Use `context.mounted` before showing dialogs/snackbars

---

### 5. TODO Comment Standard

Based on established patterns, use these TODO formats:

#### Implementation Needed
```dart
// TODO: Implement video upload via API
// This requires:
// 1. Direct AWS S3 upload from Flutter
// 2. API endpoint to create video record
// 3. Media conversion job integration
```

#### External API Check Needed
```dart
// TODO: Check if user exists via API
// bool userExists = await _userRepository.checkUserExists(user.uid);
```

#### Placeholder for Future
```dart
// TODO: Implement watch history API endpoint
debugPrint('Watch history tracking needs API implementation');
```

#### Feature-Specific TODOs
```dart
// TODO: Implement category repository
// This should use ICategoryRepository.getCategories()
debugPrint('loadAllCategories needs category repository implementation');
```

---

## How to Replace `database.method()` Calls

### Pattern 1: Loading Data

**Before (Firebase)**:
```dart
final video = await database.getVideo(videoId);
```

**After (REST API)**:
```dart
// In ViewModel
final video = await _videoRepository.getVideoById(videoId);
```

**Implementation Steps**:
1. Check if method exists in the repository interface (`IVideoRepository`)
2. If not, add it to the interface first
3. Implement in the concrete repository (`ApiVideoRepository`)
4. Call from ViewModel using the injected repository
5. Handle `ApiException` in try-catch

### Pattern 2: List Operations (Paginated)

**Before (Firebase)**:
```dart
final videos = await database.getHomeVideos();
```

**After (REST API)**:
```dart
// In ViewModel
final response = await _videoRepository.getHomeVideos(
  page: _currentPage,
  perPage: 20,
);

videosList = response.items;
_currentPage++;
_hasMoreData = response.hasMore;
```

**Implementation Steps**:
1. Define method in repository interface with pagination params
2. Track `_currentPage`, `_hasMoreData`, `_lastError` in ViewModel
3. Use `PaginatedApiResponse<T>` for responses
4. Filter duplicates with `Set<String>` for loaded IDs
5. Implement infinite scroll in UI with `loadMoreVideos()`

### Pattern 3: Write Operations

**Before (Firebase)**:
```dart
await database.createComment(comment);
```

**After (REST API)**:
```dart
// In Repository
@override
Future<void> createComment(Comment comment) async {
  try {
    final response = await _apiService.dio.post(
      '/comments',
      data: comment.toJson(),
    );

    _apiService.handleResponse(response, (json) => null);
  } on DioException catch (e) {
    throw _handleDioException(e);
  }
}

// In ViewModel
try {
  await _commentRepository.createComment(comment);
  notifyListeners();
} on ApiException catch (e) {
  debugPrint('Error: ${e.message}');
  Methods.showSnackbar(context, message: 'Failed: ${e.message}');
} catch (e) {
  Methods.showSnackbar(context, message: 'Failed to create comment');
}
```

### Pattern 4: Boolean Operations (Like/Subscribe)

**Before (Firebase)**:
```dart
await database.toggleLike(videoId, userId);
```

**After (REST API)**:
```dart
// In Repository
@override
Future<bool> toggleLike(String videoId) async {
  try {
    final response = await _apiService.dio.post('/videos/$videoId/like');

    return _apiService.handleResponse(
      response,
      (json) => json['liked'] as bool,
    );
  } on DioException catch (e) {
    throw _handleDioException(e);
  }
}

// In ViewModel
try {
  final isLiked = await _videoRepository.toggleLike(videoId);
  video.isLiked = isLiked;
  notifyListeners();
} on ApiException catch (e) {
  debugPrint('Error: ${e.message}');
}
```

---

## Available Repositories (Locator)

Access repositories from anywhere in the app:

```dart
// From ViewModel (via constructor DI - preferred)
final _videoRepository = locator<IVideoRepository>();

// From Screen (if not using ViewModel)
final repo = locator<IVideoRepository>();

// From any service
final channelRepo = locator<IChannelRepository>();
final commentRepo = locator<ICommentRepository>();
final categoryRepo = locator<ICategoryRepository>();
```

### Available Repositories

| Interface | Implementation | Purpose |
|-----------|----------------|---------|
| `IVideoRepository` | `ApiVideoRepository` | Videos, views, likes, watch history |
| `IChannelRepository` | `ApiChannelRepository` | Channels, subscriptions, channel videos |
| `ICommentRepository` | `ApiCommentRepository` | Comments, comment operations |
| `ICategoryRepository` | `ApiCategoryRepository` | Categories, category videos |
| `ApiReportRepository` | Direct usage | Video/comment reports |
| `AdApiRepository` | Direct usage | Ads and advertising |

---

## Error Handling Strategy

### Exception Hierarchy

```dart
// ApiException - all API errors become this
try {
  final video = await _videoRepository.getVideoById(videoId);
} on ApiException catch (e) {
  // Handle API-specific errors
  debugPrint('API Error: ${e.message}');
  Methods.showSnackbar(context, message: 'Error: ${e.message}');
} catch (e) {
  // Handle unexpected errors
  Methods.showSnackbar(context, message: 'Unexpected error');
}
```

### Error Messages to Users

**Use Methods.showSnackbar()** for error messages:

```dart
Methods.showSnackbar(
  context,
  message: 'Failed to load videos: ${e.message}',
  isError: true, // Optional: style as error
);
```

### Logging

Use **debugPrint()** with prefixes:

```dart
debugPrint('[API] Loading videos');
debugPrint('[ERROR] Failed to load: $error');
debugPrint('[VIDEO] Deleting video $videoId');
```

---

## State Management Patterns

### ViewState Enum

```dart
enum ViewState {
  Idle,      // No operation
  Busy,      // Loading/processing
  Error,     // Error occurred
}
```

### Using ViewState in ViewModel

```dart
class MyViewModel extends BaseModel {
  // Use ViewState for loading indicators
  void loadData() {
    setState(ViewState.Busy);
    try {
      // Load data
    } catch (e) {
      setState(ViewState.Error);
    }
  }
}

// In UI
Consumer<MyViewModel>(
  builder: (context, viewModel, _) {
    if (viewModel.state == ViewState.Busy) {
      return LoadingWidget();
    }
    // Show normal UI
  },
)
```

### Using notifyListeners()

```dart
// For partial state updates (not full refresh)
data.property = newValue;
notifyListeners(); // Notify listeners of change
```

---

## Pagination Pattern

### Complete Pagination Implementation

```dart
class VideoListViewModel extends BaseModel {
  List<Video> videos = [];
  Set<String> loadedVideoIds = {};

  int _currentPage = 1;
  bool _hasMoreData = true;
  bool isFetchingMore = false;

  Future<void> loadMore() async {
    if (isFetchingMore || !_hasMoreData) return;

    isFetchingMore = true;
    notifyListeners();

    try {
      final response = await _videoRepository.getVideos(
        page: _currentPage + 1,
        perPage: 20,
      );

      // Add new videos (avoid duplicates)
      final newVideos = response.items
          .where((v) => !loadedVideoIds.contains(v.id))
          .toList();

      if (newVideos.isNotEmpty) {
        videos.addAll(newVideos);
        loadedVideoIds.addAll(newVideos.map((v) => v.id!));
        _currentPage++;
      }

      _hasMoreData = response.hasMore;

    } catch (e) {
      debugPrint('Error loading more: $e');
    } finally {
      isFetchingMore = false;
      notifyListeners();
    }
  }

  bool get hasMore => _hasMoreData;
  bool get isLoading => isFetchingMore;
}
```

### UI Implementation with ListView

```dart
Consumer<VideoListViewModel>(
  builder: (context, viewModel, _) {
    return ListView.builder(
      itemCount: viewModel.videos.length + (viewModel.hasMore ? 1 : 0),
      itemBuilder: (context, index) {
        // Load more when reaching end
        if (index == viewModel.videos.length) {
          viewModel.loadMore();
          return Center(child: CircularProgressIndicator());
        }

        final video = viewModel.videos[index];
        return VideoCard(video: video);
      },
    );
  },
)
```

---

## Data Model Patterns

### Model with API Parsing

```dart
class Video {
  final String? id;
  final String? title;
  final String? description;
  int views;
  bool isLiked;

  Video({
    this.id,
    this.title,
    this.description,
    this.views = 0,
    this.isLiked = false,
  });

  // Factory constructor for parsing API responses
  factory Video.fromApi(Map<String, dynamic> json) {
    return Video(
      id: json['id'] as String?,
      title: json['title'] as String?,
      description: json['description'] as String?,
      views: (json['views'] ?? 0) as int,
      isLiked: (json['is_liked'] ?? false) as bool,
    );
  }

  // Convert to JSON for API requests
  Map<String, dynamic> toJson() => {
    'id': id,
    'title': title,
    'description': description,
    'views': views,
  };
}
```

---

## Quick Reference: From `database.X()` to Repository

| Database Call | Repository Pattern |
|---------------|-------------------|
| `database.getVideo(id)` | `_videoRepository.getVideoById(id)` |
| `database.getHomeVideos()` | `_videoRepository.getHomeVideos(page: 1, perPage: 20)` |
| `database.deleteVideo(id)` | `_videoRepository.deleteVideo(id)` |
| `database.incrementViews(id)` | `_videoRepository.incrementView(id)` |
| `database.toggleLike(id)` | `_videoRepository.toggleLike(id)` |
| `database.getChannel(id)` | `_channelRepository.getChannelById(id)` |
| `database.getComments(videoId)` | `_commentRepository.getVideoComments(videoId)` |
| `database.createComment(comment)` | `_commentRepository.createComment(comment)` |
| `database.getCategories()` | `_categoryRepository.getCategories()` |

---

## Summary: Best Practices

1. **Always use repositories**, never call `ApiService` directly from screens
2. **Inject dependencies** via constructor, use locator for services
3. **Handle exceptions properly** - catch `ApiException` separately from generic exceptions
4. **Show user feedback** - use `Methods.showSnackbar()` for errors
5. **Implement pagination** - use `_currentPage`, `_hasMoreData`, `Set<String>` for IDs
6. **Use ViewState** - manage loading/idle/error states
7. **Filter duplicates** - prevent duplicate items in infinite scroll
8. **Log operations** - use `debugPrint('[PREFIX]')` for debugging
9. **Optimize UI updates** - use `notifyListeners()` only when needed
10. **Add TODOs** - document unimplemented features with clear explanations
