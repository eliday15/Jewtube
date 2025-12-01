# Real Examples from the Migration

Actual code examples from files that have already been successfully migrated.

---

## Example 1: HomeViewModel (Complete Migration)

**File**: `/lib/core/viewmodels/homeviewmodel.dart`

### Repository Injection
```dart
class HomeViewModel extends BaseModel {
  // Dependency injection via constructor
  final IVideoRepository _videoRepository;
  final IChannelRepository _channelRepository;

  HomeViewModel(this._videoRepository, this._channelRepository);
```

### Loading Videos (Initial + Pagination)
```dart
  Future<void> loadVideos({
    bool clearCachedData = false,
    String? category,
    bool notifyState = true,
    required BuildContext context,
  }) async {
    if (notifyState) setState(ViewState.Busy);

    // Reset pagination when refreshing
    if (clearCachedData) {
      clearVideoList();
      _currentPage = 1;
      _hasMoreData = true;
      _lastError = null;
    }

    try {
      final PaginatedApiResponse<Video> response;

      // API call via repository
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

      // State update
      videosList = response.items;
      loadedVideoIds.clear();
      loadedVideoIds.addAll(response.items.map((video) => video.id!));

      _currentPage = 1;
      _hasMoreData = response.hasMore;
      _lastError = null;

    } on ApiException catch (e) {
      _lastError = e.message;
      debugPrint('API Error loading videos: ${e.message}');

      // User feedback
      if (notifyState) {
        setState(ViewState.Idle);
        if (context.mounted) {
          Methods.showSnackbar(context, message: 'Failed to load videos: ${e.message}');
        }
      }
      return;

    } catch (e) {
      _lastError = 'Failed to load videos';
      debugPrint('Error loading videos: $e');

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
```

### Load More (Infinite Scroll)
```dart
  Future<void> loadMoreVideos({required BuildContext context}) async {
    if (isFetchingMoreData || !_hasMoreData) return;

    isFetchingMoreData = true;
    notifyListeners();

    try {
      final PaginatedApiResponse<Video> response;

      // Use category filter if selected
      if (selectedCategory != null && selectedCategory!.isNotEmpty) {
        response = await _videoRepository.getVideosByCategory(
          selectedCategory!,
          page: _currentPage + 1,
          perPage: 20,
        );
      } else {
        response = await _videoRepository.getHomeVideos(
          page: _currentPage + 1,
          perPage: 20,
        );
      }

      // Filter out duplicates
      final newVideos = response.items
          .where((video) => !loadedVideoIds.contains(video.id))
          .toList();

      if (newVideos.isNotEmpty) {
        // Check memory limits
        if (videosList!.length >= _maxVideoListSize) {
          _trimVideoList();
        }

        videosList?.addAll(newVideos);
        loadedVideoIds.addAll(newVideos.map((video) => video.id!));
        _currentPage++;
      }

      _hasMoreData = response.hasMore;
      _lastError = null;
    } on ApiException catch (e) {
      _lastError = e.message;
      debugPrint('API Error loading more videos: ${e.message}');
    } catch (e) {
      _lastError = 'Failed to load more videos';
      debugPrint('Error loading more videos: $e');
    } finally {
      isFetchingMoreData = false;
      notifyListeners();
    }
  }
```

### Delete Video
```dart
  Future<void> deleteVideo(context, {required Video video}) async {
    try {
      await _videoRepository.deleteVideo(video.id!);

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
```

### Increment View Count (Fail-Silent)
```dart
  Future<bool> increaseViewCountInFirestore(context,
      {required Video video}) async {
    try {
      // Optimistically update local count
      video.views = (video.views ?? 0) + 1;

      // Call API to increment view (fail-silent)
      await _videoRepository.incrementView(video.id!);

      return true;
    } catch (e) {
      debugPrint('Error incrementing view count: $e');
      // Don't show error to user, fail silently
      return false;
    }
  }
```

---

## Example 2: ChannelViewModel

**File**: `/lib/core/viewmodels/channelpagemodel.dart`

### Simple Repository Injection
```dart
class ChannelViewModel extends BaseModel {
  final IChannelRepository _channelRepository;

  ChannelViewModel(this._channelRepository);
```

### Load Channel Videos
```dart
  loadChannelVideosById({bool clearCachedData = false}) async {
    setState(ViewState.Busy);
    try {
      final selectedLanguages = SharedPreferencesService.instance.languageFilter;

      if (clearCachedData) {
        channelVideoList = [];
        _currentPage = 1;
        _hasMoreData = true;
      }

      debugPrint("[API] Loading channel videos for channelID: $channelID");
      debugPrint("[API] Selected languages: $selectedLanguages");
      debugPrint("[API] Current page: $_currentPage");

      // Use API to load channel videos with pagination
      final response = await _channelRepository.getChannelVideos(
        channelID,
        page: _currentPage,
        perPage: 20,
      );

      debugPrint("[API] Loaded ${response.items.length} videos from channel $channelID");
      debugPrint("[API] Has more videos: ${response.hasMore}");

      if (clearCachedData) {
        channelVideoList = response.items;
      } else {
        channelVideoList.addAll(response.items);
      }

      _hasMoreData = response.hasMore;
      if (response.items.isNotEmpty) {
        _currentPage++;
      }

    } on ApiException catch (e) {
      debugPrint('[API] Error loading channel videos: ${e.message}');
    } catch (e) {
      debugPrint('loadChannelVideosById Exception: $e');
    }
    setState(ViewState.Idle);
  }
```

### Navigate to Channel Page
```dart
  void moveToChannelPage(context, Video video, {bool isFromHome = true}) async {
    debugPrint('[API] moveToChannelPage for channel: ${video.channelID}');
    channelID = video.channelID;
    loadChannelVideosById(clearCachedData: true);

    try {
      // Load channel from API
      Channel channel = await _channelRepository.getChannelById(channelID);
      debugPrint("[API] Channel loaded successfully: ${channel.channelName}");
      debugPrint("Before push to OpenChannelRoute");

      Navigator.pushNamed(context, OpenChannelRoute, arguments: {
        'channel': channel,
        'isFromHome': isFromHome
      });
    } on ApiException catch (e) {
      debugPrint('[API] Error loading channel: ${e.message}');
      // Show error to user if channel can't be loaded
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Failed to load channel: ${e.message}')),
        );
      }
    } catch (e) {
      debugPrint('moveToChannelPage Exception: $e');
    }
  }
```

---

## Example 3: ApiVideoRepository Implementation

**File**: `/lib/core/repositories/api_video_repository.dart`

### Complete Repository with Multiple Methods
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
  Future<PaginatedApiResponse<Video>> getVideosByCategory(
    String categoryId, {
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/categories/$categoryId/videos',
        queryParameters: {
          'page': page,
          'per_page': perPage,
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

  @override
  Future<void> incrementView(String videoId) async {
    try {
      await _apiService.dio.post('/videos/$videoId/view');
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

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

  @override
  Future<void> deleteVideo(String videoId) async {
    try {
      await _apiService.dio.delete('/videos/$videoId');
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  // Helper for consistent error handling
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

---

## Example 4: Repository Interface Definition

**File**: `/lib/core/repositories/i_video_repository.dart`

```dart
abstract class IVideoRepository {
  /// Get home feed videos (paginated)
  /// Set [random] to true for randomized content discovery
  Future<PaginatedApiResponse<Video>> getHomeVideos({
    int page = 1,
    int perPage = 20,
    bool random = true,
  });

  /// Get trending videos sorted by view count (paginated)
  Future<PaginatedApiResponse<Video>> getTrendingVideos({
    int page = 1,
    int perPage = 20,
  });

  /// Search videos by query (paginated)
  Future<PaginatedApiResponse<Video>> searchVideos(
    String query, {
    int page = 1,
    int perPage = 20,
    String? categoryId,
    bool? audioOnly,
  });

  /// Get video by ID
  Future<Video> getVideoById(String id);

  /// Get videos by category (paginated)
  Future<PaginatedApiResponse<Video>> getVideosByCategory(
    String categoryId, {
    int page = 1,
    int perPage = 20,
  });

  /// Increment video view count
  Future<void> incrementView(String videoId);

  /// Toggle like status for a video
  Future<bool> toggleLike(String videoId);

  /// Get user's liked videos (paginated)
  Future<PaginatedApiResponse<Video>> getLikedVideos({
    int page = 1,
    int perPage = 20,
  });

  /// Get user's watch history (paginated)
  Future<PaginatedApiResponse<Video>> getWatchHistory({
    int page = 1,
    int perPage = 20,
  });

  /// Remove video from watch history
  Future<bool> removeFromWatchHistory(String videoId);

  /// Delete a video (admin only)
  Future<void> deleteVideo(String videoId);
}
```

---

## Example 5: Locator Registration

**File**: `/lib/utils/locator.dart`

```dart
void setupLocator() {
  // Core services
  locator.registerLazySingleton(() => NavigationService());
  locator.registerLazySingleton(() => ApiService());

  // Download provider (singleton for app-wide download management)
  locator.registerLazySingleton(() => VideoDownloadProvider());

  // Repositories (concrete implementations)
  locator.registerLazySingleton(() => ApiVideoRepository(locator<ApiService>()));
  locator.registerLazySingleton(() => ApiChannelRepository(locator<ApiService>()));
  locator.registerLazySingleton(() => ApiCategoryRepository(locator<ApiService>()));
  locator.registerLazySingleton(() => ApiCommentRepository(locator<ApiService>()));
  locator.registerLazySingleton(() => ApiReportRepository(locator<ApiService>()));
  locator.registerLazySingleton(() => AdApiRepository(locator<ApiService>()));

  // Register interface types (for existing code that uses interfaces)
  locator.registerLazySingleton<IVideoRepository>(
    () => locator<ApiVideoRepository>(),
  );
  locator.registerLazySingleton<IChannelRepository>(
    () => locator<ApiChannelRepository>(),
  );
  locator.registerLazySingleton<ICategoryRepository>(
    () => locator<ApiCategoryRepository>(),
  );
  locator.registerLazySingleton<ICommentRepository>(
    () => locator<ApiCommentRepository>(),
  );

  // ViewModels (factories for fresh instances)
  locator.registerFactory(() => HomeViewModel(
    locator<IVideoRepository>(),
    locator<IChannelRepository>(),
  ));
  locator.registerFactory(() => VideoPlayViewModel(
    locator<IVideoRepository>(),
    locator<IChannelRepository>(),
    locator<ICommentRepository>(),
  ));
  locator.registerFactory(() => ChannelViewModel(
    locator<IChannelRepository>(),
  ));
  locator.registerFactory(() => SubscriptionViewModel(
    locator<IChannelRepository>(),
  ));
  locator.registerFactory(() => SearchViewModel(
    locator<IVideoRepository>(),
  ));
  locator.registerFactory(() => CategoryViewModel(
    locator<ICategoryRepository>(),
    locator<IVideoRepository>(),
  ));
}
```

---

## Example 6: Video Model with API Parsing

**File**: `/lib/core/model/video.dart`

```dart
class Video {
  final String? id;
  final String? title;
  final String? description;
  final String? thumbnailUrl;
  final String? videoUrl;
  final String? channelID;
  final String? channelName;
  int views;
  bool isLiked;
  int likeCount;
  DateTime? uploadedAt;

  Video({
    this.id,
    this.title,
    this.description,
    this.thumbnailUrl,
    this.videoUrl,
    this.channelID,
    this.channelName,
    this.views = 0,
    this.isLiked = false,
    this.likeCount = 0,
    this.uploadedAt,
  });

  /// Factory constructor for parsing API JSON responses
  factory Video.fromApi(Map<String, dynamic> json) {
    return Video(
      id: json['id'] as String?,
      title: json['title'] as String?,
      description: json['description'] as String?,
      thumbnailUrl: json['thumbnail_url'] as String?,
      videoUrl: json['video_url'] as String?,
      channelID: json['channel_id'] as String?,
      channelName: json['channel_name'] as String?,
      views: (json['views'] ?? 0) as int,
      isLiked: (json['is_liked'] ?? false) as bool,
      likeCount: (json['like_count'] ?? 0) as int,
      uploadedAt: json['uploaded_at'] != null
          ? DateTime.parse(json['uploaded_at'] as String)
          : null,
    );
  }

  /// Convert to JSON for API requests
  Map<String, dynamic> toJson() => {
    'id': id,
    'title': title,
    'description': description,
    'channel_id': channelID,
    'thumbnail_url': thumbnailUrl,
    'video_url': videoUrl,
  };

  /// Copy with modifications
  Video copyWith({
    String? id,
    String? title,
    String? description,
    String? thumbnailUrl,
    String? videoUrl,
    String? channelID,
    String? channelName,
    int? views,
    bool? isLiked,
    int? likeCount,
    DateTime? uploadedAt,
  }) {
    return Video(
      id: id ?? this.id,
      title: title ?? this.title,
      description: description ?? this.description,
      thumbnailUrl: thumbnailUrl ?? this.thumbnailUrl,
      videoUrl: videoUrl ?? this.videoUrl,
      channelID: channelID ?? this.channelID,
      channelName: channelName ?? this.channelName,
      views: views ?? this.views,
      isLiked: isLiked ?? this.isLiked,
      likeCount: likeCount ?? this.likeCount,
      uploadedAt: uploadedAt ?? this.uploadedAt,
    );
  }
}
```

---

## Example 7: API Service with Authentication

**File**: `/lib/core/services/api_service.dart` (excerpt)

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

        if (kDebugMode) {
          debugPrint('📤 REQUEST[${options.method}] => ${options.uri}');
        }
        return handler.next(options);
      },

      onError: (error, handler) async {
        debugPrint('❌ ERROR[${error.response?.statusCode}] => ${error.requestOptions.uri}');

        // Handle 401 - refresh token and retry
        if (error.response?.statusCode == 401) {
          final user = _firebaseAuth.currentUser;
          if (user != null) {
            try {
              debugPrint('🔄 Refreshing Firebase token...');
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

  /// Helper method to handle API responses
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

  /// Helper method to handle paginated responses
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

---

## Example 8: Using FirebaseAuthViewModel (Still Uses Firebase)

**File**: `/lib/core/viewmodels/firebase_auth_view_model.dart`

Note: This shows the pattern for Firebase-specific code that hasn't been migrated yet:

```dart
class FirebaseAuthViewModel extends BaseModel {
  final _firebaseAuth = FirebaseAuth.instance;
  UserAuth _userAuth = UserAuth(authStatus: null, error: null, user: null);

  // Still using Firebase directly for auth (not migrated to API)
  Stream<User?> get authStateChanges => _firebaseAuth.authStateChanges();

  Future<bool> signInWithEmailAndPassword(String email, String password) async {
    try {
      _userAuth = UserAuth(authStatus: AuthStatus.LogingInProgress);
      notifyListeners();

      final UserCredential userCredential =
          await _firebaseAuth.signInWithCredential(
        EmailAuthProvider.credential(email: email, password: password),
      );

      _userAuth = UserAuth(
        authStatus: AuthStatus.LoggedInSuccess,
        user: userCredential.user,
      );
      notifyListeners();
      return true;

    } catch (e) {
      print('exception message: $e');
      _userAuth.error = e.toString();
      _userAuth.authStatus = AuthStatus.RegistrationFail;
      notifyListeners();
      return false;
    }
  }

  // TODO: Check if user exists via API
  // bool userExists = await _userRepository.checkUserExists(user.uid);
  // For now, assume user exists (they're authenticated via Firebase Auth)
}
```

---

## Key Patterns Summary from Real Code

1. **Always inject repositories** via constructor (not direct instantiation)
2. **Use `try-catch` for all API calls** with separate handling for `ApiException`
3. **Track pagination state** with `_currentPage`, `_hasMoreData`, `loadedVideoIds`
4. **Filter duplicates** when loading more items
5. **Call `notifyListeners()`** whenever state changes
6. **Use `debugPrint()`** with prefixes like `[API]`, `[ERROR]`
7. **Show user feedback** with `Methods.showSnackbar()`
8. **Use `setState(ViewState.X)`** for loading/idle/error states
9. **Handle `context.mounted`** before showing dialogs/snackbars
10. **Parse API responses** with model's `fromApi()` factory

