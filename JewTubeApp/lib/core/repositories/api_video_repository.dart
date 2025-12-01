import 'package:dio/dio.dart';
import '../model/video.dart';
import '../services/api_service.dart';
import 'i_video_repository.dart';

/// REST API implementation of video repository
/// Uses Laravel backend with MySQL database
class ApiVideoRepository implements IVideoRepository {
  final ApiService _apiService;

  // Client-side cache for home videos to prevent duplicate API calls
  static PaginatedApiResponse<Video>? _homeVideosCache;
  static DateTime? _homeVideosCacheTime;
  static const Duration _cacheDuration = Duration(minutes: 2);

  // Cache for trending videos
  static PaginatedApiResponse<Video>? _trendingVideosCache;
  static DateTime? _trendingVideosCacheTime;

  // Track pending requests to avoid duplicate concurrent calls
  static Future<PaginatedApiResponse<Video>>? _pendingHomeRequest;
  static Future<PaginatedApiResponse<Video>>? _pendingTrendingRequest;

  ApiVideoRepository(this._apiService);

  /// Check if home videos cache is valid
  bool _isHomeCacheValid() {
    if (_homeVideosCacheTime == null || _homeVideosCache == null) return false;
    return DateTime.now().difference(_homeVideosCacheTime!) < _cacheDuration;
  }

  /// Check if trending videos cache is valid
  bool _isTrendingCacheValid() {
    if (_trendingVideosCacheTime == null || _trendingVideosCache == null) return false;
    return DateTime.now().difference(_trendingVideosCacheTime!) < _cacheDuration;
  }

  /// Clear all video caches (call on pull-to-refresh)
  static void clearCache() {
    _homeVideosCache = null;
    _homeVideosCacheTime = null;
    _trendingVideosCache = null;
    _trendingVideosCacheTime = null;
  }

  @override
  Future<PaginatedApiResponse<Video>> getHomeVideos({
    int page = 1,
    int perPage = 20,
    bool random = true, // Default to random for varied content
  }) async {
    // Return cached first page if valid (only cache first page)
    if (page == 1 && !random && _isHomeCacheValid()) {
      print('Home videos loaded from cache');
      return _homeVideosCache!;
    }

    // If there's already a pending request for page 1 non-random, wait for it
    if (page == 1 && !random && _pendingHomeRequest != null) {
      print('Home videos already loading, waiting for pending request');
      return _pendingHomeRequest!;
    }

    // Create the request
    final Future<PaginatedApiResponse<Video>> request = _fetchHomeVideos(page, perPage, random);

    // Track pending request only for page 1 non-random
    if (page == 1 && !random) {
      _pendingHomeRequest = request;
    }

    try {
      final result = await request;
      return result;
    } finally {
      if (page == 1 && !random) {
        _pendingHomeRequest = null;
      }
    }
  }

  Future<PaginatedApiResponse<Video>> _fetchHomeVideos(int page, int perPage, bool random) async {
    try {
      final response = await _apiService.dio.get(
        '/videos',
        queryParameters: {
          'page': page,
          'per_page': perPage,
          'random': random.toString(), // Send random parameter to API
        },
      );

      final result = _apiService.handlePaginatedResponse(
        response,
        (json) => Video.fromApi(json),
      );

      // Cache first page for quick subsequent loads
      if (page == 1 && !random) {
        _homeVideosCache = result;
        _homeVideosCacheTime = DateTime.now();
        print('Home videos cached');
      }

      return result;
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  @override
  Future<PaginatedApiResponse<Video>> getTrendingVideos({
    int page = 1,
    int perPage = 20,
  }) async {
    // Return cached first page if valid
    if (page == 1 && _isTrendingCacheValid()) {
      print('Trending videos loaded from cache');
      return _trendingVideosCache!;
    }

    // If there's already a pending request for page 1, wait for it
    if (page == 1 && _pendingTrendingRequest != null) {
      print('Trending videos already loading, waiting for pending request');
      return _pendingTrendingRequest!;
    }

    // Create the request
    final Future<PaginatedApiResponse<Video>> request = _fetchTrendingVideos(page, perPage);

    // Track pending request only for page 1
    if (page == 1) {
      _pendingTrendingRequest = request;
    }

    try {
      final result = await request;
      return result;
    } finally {
      if (page == 1) {
        _pendingTrendingRequest = null;
      }
    }
  }

  Future<PaginatedApiResponse<Video>> _fetchTrendingVideos(int page, int perPage) async {
    try {
      final response = await _apiService.dio.get(
        '/videos/trending',
        queryParameters: {
          'page': page,
          'per_page': perPage,
        },
      );

      final result = _apiService.handlePaginatedResponse(
        response,
        (json) => Video.fromApi(json),
      );

      // Cache first page
      if (page == 1) {
        _trendingVideosCache = result;
        _trendingVideosCacheTime = DateTime.now();
        print('Trending videos cached');
      }

      return result;
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  @override
  Future<PaginatedApiResponse<Video>> searchVideos(
    String query, {
    int page = 1,
    int perPage = 20,
    String? categoryId,
    bool? audioOnly,
  }) async {
    try {
      final queryParams = {
        'q': query,
        'page': page,
        'per_page': perPage,
      };

      if (categoryId != null) queryParams['category_id'] = categoryId;
      if (audioOnly != null) queryParams['audio_only'] = audioOnly.toString();

      final response = await _apiService.dio.get(
        '/videos/search',
        queryParameters: queryParams,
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
  Future<PaginatedApiResponse<Video>> getVideosByCategory(
    String categoryId, {
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/videos/category/$categoryId',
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
  Future<void> incrementView(String videoId) async {
    try {
      await _apiService.dio.post('/videos/$videoId/view');
    } on DioException catch (e) {
      // Don't throw for view increment failures - fail silently
      print('⚠️ Failed to increment view: ${e.message}');
    }
  }

  @override
  Future<bool> toggleLike(String videoId) async {
    try {
      final response = await _apiService.dio.post('/videos/$videoId/like');

      final data = response.data;
      if (data is Map<String, dynamic> && data['success'] == true) {
        return data['data']['is_liked'] ?? false;
      }

      return false;
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  /// Get like status for a video (whether current user liked it and total count)
  Future<Map<String, dynamic>> getLikeStatus(String videoId) async {
    try {
      final response = await _apiService.dio.get('/videos/$videoId/like-status');

      final data = response.data;
      if (data is Map<String, dynamic> && data['success'] == true) {
        return {
          'is_liked': data['data']['is_liked'] ?? false,
          'like_count': data['data']['like_count'] ?? 0,
        };
      }

      return {'is_liked': false, 'like_count': 0};
    } on DioException catch (e) {
      // Don't throw - return default values
      print('⚠️ Failed to get like status: ${e.message}');
      return {'is_liked': false, 'like_count': 0};
    }
  }

  @override
  Future<PaginatedApiResponse<Video>> getLikedVideos({
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/videos/liked/me',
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
  Future<PaginatedApiResponse<Video>> getWatchHistory({
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/videos/history/me',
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

  /// Remove video from watch history
  Future<bool> removeFromWatchHistory(String videoId) async {
    try {
      await _apiService.dio.delete('/watch-history/$videoId');
      return true;
    } on DioException catch (e) {
      print('Failed to remove from watch history: ${e.message}');
      return false;
    }
  }

  /*
  |--------------------------------------------------------------------------
  | Admin Methods for Video Review
  |--------------------------------------------------------------------------
  */

  /// Get pending videos for admin review (includes channel data)
  /// [status] - 'pending', 'approved'
  Future<Map<String, dynamic>> getPendingVideos({
    String status = 'pending',
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/admin/videos/pending',
        queryParameters: {
          'status': status,
          'page': page,
          'per_page': perPage,
        },
      );

      final data = response.data;
      if (data is Map<String, dynamic> && data['success'] == true) {
        final videoList = (data['data'] as List)
            .map((json) => Video.fromApi(json))
            .toList();

        return {
          'videos': videoList,
          'pagination': data['pagination'] ?? {},
        };
      }

      return {
        'videos': <Video>[],
        'pagination': {},
      };
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  /// Approve a video (admin only)
  Future<Map<String, dynamic>> approveVideo(String videoId) async {
    try {
      final response = await _apiService.dio.post('/admin/videos/$videoId/approve');

      return {
        'success': true,
        'message': response.data['message'] ?? 'Video approved successfully',
        'data': response.data['data'],
      };
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  /// Reject a video (admin only)
  Future<Map<String, dynamic>> rejectVideo(String videoId) async {
    try {
      final response = await _apiService.dio.post('/admin/videos/$videoId/reject');

      return {
        'success': true,
        'message': response.data['message'] ?? 'Video rejected successfully',
        'data': response.data['data'],
      };
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  @override
  Future<void> deleteVideo(String videoId) async {
    try {
      await _apiService.dio.delete('/admin/videos/$videoId');
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  /// Handle Dio exceptions and convert to ApiException
  ApiException _handleDioException(DioException e) {
    if (e.response != null && e.response!.data is Map<String, dynamic>) {
      final data = e.response!.data as Map<String, dynamic>;
      return ApiException(
        message: data['message'] ?? 'An error occurred',
        errorCode: data['error'] ?? 'ERROR',
        statusCode: e.response!.statusCode ?? 500,
        errors: data['errors'],
      );
    }

    // Network or other errors
    return ApiException(
      message: e.message ?? 'Network error',
      errorCode: 'NETWORK_ERROR',
      statusCode: 0,
    );
  }
}
