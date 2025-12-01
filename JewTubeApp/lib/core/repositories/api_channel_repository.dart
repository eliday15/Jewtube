import 'dart:io';
import 'package:dio/dio.dart';
import 'package:flutter_image_compress/flutter_image_compress.dart';
import 'package:path_provider/path_provider.dart';
import '../model/channel.dart';
import '../model/video.dart';
import '../services/api_service.dart';
import 'i_channel_repository.dart';

/// REST API implementation of channel repository
/// Uses Laravel backend with MySQL database
class ApiChannelRepository implements IChannelRepository {
  final ApiService _apiService;

  // Client-side cache for channels to prevent duplicate API calls
  static final Map<String, Channel> _channelCache = {};
  static final Map<String, DateTime> _channelCacheTime = {};
  static const Duration _cacheDuration = Duration(minutes: 5);

  // Track pending requests to avoid duplicate concurrent calls
  static final Map<String, Future<Channel>> _pendingRequests = {};

  // Cache for channel list (getChannels)
  static final Map<String, PaginatedApiResponse<Channel>> _channelListCache =
      {};
  static final Map<String, DateTime> _channelListCacheTime = {};
  static final Map<String, Future<PaginatedApiResponse<Channel>>>
      _pendingListRequests = {};

  ApiChannelRepository(this._apiService);

  /// Check if cache is valid
  bool _isCacheValid(String id) {
    final cacheTime = _channelCacheTime[id];
    if (cacheTime == null) return false;
    return DateTime.now().difference(cacheTime) < _cacheDuration;
  }

  /// Check if channel list cache is valid
  bool _isListCacheValid(String cacheKey) {
    final cacheTime = _channelListCacheTime[cacheKey];
    if (cacheTime == null) return false;
    return DateTime.now().difference(cacheTime) < _cacheDuration;
  }

  /// Clear channel cache
  static void clearCache() {
    _channelCache.clear();
    _channelCacheTime.clear();
    _channelListCache.clear();
    _channelListCacheTime.clear();
  }

  @override
  Future<PaginatedApiResponse<Channel>> getChannels({
    int page = 1,
    int perPage = 20,
  }) async {
    final cacheKey = 'channels_${page}_$perPage';

    // Return cached response if valid
    if (_isListCacheValid(cacheKey) &&
        _channelListCache.containsKey(cacheKey)) {
      print('Channels list loaded from cache');
      return _channelListCache[cacheKey]!;
    }

    // If there's already a pending request, wait for it
    if (_pendingListRequests.containsKey(cacheKey)) {
      print('Channels list already loading, waiting for pending request');
      return _pendingListRequests[cacheKey]!;
    }

    // Create the request and store it
    final Future<PaginatedApiResponse<Channel>> request =
        _fetchChannels(page, perPage);
    _pendingListRequests[cacheKey] = request;

    try {
      final result = await request;
      // Cache the result
      _channelListCache[cacheKey] = result;
      _channelListCacheTime[cacheKey] = DateTime.now();
      return result;
    } finally {
      _pendingListRequests.remove(cacheKey);
    }
  }

  Future<PaginatedApiResponse<Channel>> _fetchChannels(
      int page, int perPage) async {
    try {
      final response = await _apiService.dio.get(
        '/channels',
        queryParameters: {
          'page': page,
          'per_page': perPage,
        },
      );

      return _apiService.handlePaginatedResponse(
        response,
        (json) => Channel.fromApi(json),
      );
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  @override
  Future<PaginatedApiResponse<Channel>> searchChannels(
    String query, {
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/channels/search',
        queryParameters: {
          'q': query,
          'page': page,
          'per_page': perPage,
        },
      );

      return _apiService.handlePaginatedResponse(
        response,
        (json) => Channel.fromApi(json),
      );
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  @override
  Future<Channel> getChannelById(String id) async {
    // Return cached channel if valid
    if (_isCacheValid(id) && _channelCache.containsKey(id)) {
      print('Channel $id loaded from cache');
      return _channelCache[id]!;
    }

    // If there's already a pending request for this channel, wait for it
    if (_pendingRequests.containsKey(id)) {
      print('Channel $id already loading, waiting for pending request');
      return _pendingRequests[id]!;
    }

    // Create the request and store it
    final Future<Channel> request = _fetchChannel(id);
    _pendingRequests[id] = request;

    try {
      final channel = await request;
      return channel;
    } finally {
      // Remove from pending requests when done
      _pendingRequests.remove(id);
    }
  }

  /// Internal method to fetch channel from API
  Future<Channel> _fetchChannel(String id) async {
    try {
      final response = await _apiService.dio.get('/channels/$id');

      final channel = _apiService.handleResponse(
        response,
        (json) => Channel.fromApi(json),
      );

      // Cache the channel
      _channelCache[id] = channel;
      _channelCacheTime[id] = DateTime.now();
      print('Channel $id loaded from API and cached');

      return channel;
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  @override
  Future<PaginatedApiResponse<Video>> getChannelVideos(
    String channelId, {
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/channels/$channelId/videos',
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
  Future<SubscriptionResponse> toggleSubscription(String channelId) async {
    try {
      final response =
          await _apiService.dio.post('/channels/$channelId/subscribe');

      final data = response.data;
      if (data is Map<String, dynamic> && data['success'] == true) {
        final responseData = data['data'];
        return SubscriptionResponse(
          isSubscribed: responseData['is_subscribed'] ?? false,
          subscriberCount: responseData['subscriber_count'] ?? 0,
        );
      }

      // Fallback if response format is unexpected
      return SubscriptionResponse(
        isSubscribed: false,
        subscriberCount: 0,
      );
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  @override
  Future<PaginatedApiResponse<Channel>> getSubscriptions({
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/channels/subscriptions/me',
        queryParameters: {
          'page': page,
          'per_page': perPage,
        },
      );

      return _apiService.handlePaginatedResponse(
        response,
        (json) => Channel.fromApi(json),
      );
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  /// Get user's own channels (channels they own)
  /// Requires authentication
  Future<List<Channel>> getMyChannels() async {
    try {
      final response = await _apiService.dio.get('/channels/me');

      final data = response.data;
      if (data is Map<String, dynamic> && data['success'] == true) {
        final channelList = (data['data'] as List)
            .map((json) => Channel.fromApi(json))
            .toList();
        return channelList;
      }

      return <Channel>[];
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  @override
  Future<PaginatedApiResponse<Video>> getSubscriptionFeed({
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/channels/feed/subscriptions',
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

  /*
  |--------------------------------------------------------------------------
  | Admin Methods for Channel Review
  |--------------------------------------------------------------------------
  */

  /// Get channels by status for admin review (includes owner data)
  /// [status] - 'pending', 'approved', 'rejected'
  /// [search] - Optional search term for channel name/description
  Future<Map<String, dynamic>> getPendingChannels({
    String status = 'pending',
    String? search,
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final queryParams = {
        'status': status,
        'page': page,
        'per_page': perPage,
      };

      if (search != null && search.isNotEmpty) {
        queryParams['search'] = search;
      }

      final response = await _apiService.dio.get(
        '/admin/channels/pending',
        queryParameters: queryParams,
      );

      final data = response.data;
      if (data is Map<String, dynamic> && data['success'] == true) {
        final channelList = (data['data'] as List)
            .map((json) => Channel.fromApi(json))
            .toList();

        return {
          'channels': channelList,
          'pagination': data['pagination'] ?? {},
        };
      }

      return {
        'channels': <Channel>[],
        'pagination': {},
      };
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  /// Approve a channel (admin only)
  Future<Map<String, dynamic>> approveChannel(String channelId) async {
    try {
      final response =
          await _apiService.dio.post('/admin/channels/$channelId/approve');

      return {
        'success': true,
        'message': response.data['message'] ?? 'Channel approved successfully',
        'data': response.data['data'],
      };
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  /// Reject a channel with reasons (admin only)
  Future<Map<String, dynamic>> rejectChannel(
    String channelId,
    List<String> reasons,
  ) async {
    try {
      final response = await _apiService.dio.post(
        '/admin/channels/$channelId/reject',
        data: {
          'reasons': reasons,
        },
      );

      return {
        'success': true,
        'message': response.data['message'] ?? 'Channel rejected successfully',
        'data': response.data['data'],
      };
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  /// Delete a channel permanently (admin only)
  /// WARNING: This will also delete all videos in the channel
  Future<Map<String, dynamic>> deleteChannel(String channelId) async {
    try {
      final response =
          await _apiService.dio.delete('/admin/channels/$channelId');

      return {
        'success': true,
        'message': response.data['message'] ?? 'Channel deleted successfully',
      };
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  /// Create a new channel
  /// Requires authentication
  /// [channelName] - Name of the channel (3-50 characters)
  /// [description] - Optional description (max 500 characters)
  /// [avatarPath] - Optional path to avatar image file
  /// [bannerPath] - Optional path to banner image file
  /// Convert HEIC/HEIF images to JPG for server compatibility
  Future<String> _convertToJpgIfNeeded(String imagePath) async {
    final extension = imagePath.split('.').last.toLowerCase();

    // Only convert HEIC/HEIF files
    if (extension != 'heic' && extension != 'heif') {
      return imagePath;
    }

    print('[API] Converting $extension to JPG...');

    try {
      final tempDir = await getTemporaryDirectory();
      final targetPath =
          '${tempDir.path}/converted_${DateTime.now().millisecondsSinceEpoch}.jpg';

      final result = await FlutterImageCompress.compressAndGetFile(
        imagePath,
        targetPath,
        format: CompressFormat.jpeg,
        quality: 85,
      );

      if (result != null) {
        print('[API] Converted successfully to: ${result.path}');
        return result.path;
      }
    } catch (e) {
      print('[API] Conversion failed: $e');
    }

    // Return original if conversion fails
    return imagePath;
  }

  @override
  Future<Channel> createChannel({
    required String channelName,
    String? description,
    String? avatarPath,
    String? bannerPath,
  }) async {
    try {
      print('[API] Creating channel with name: $channelName');
      print('[API] Avatar path: $avatarPath');

      final Map<String, dynamic> formDataMap = {
        'channel_name': channelName,
      };

      if (description != null) {
        formDataMap['description'] = description;
      }

      if (avatarPath != null) {
        // Convert HEIC/HEIF to JPG if needed
        final processedPath = await _convertToJpgIfNeeded(avatarPath);
        final extension = processedPath.split('.').last.toLowerCase();

        String contentType = 'image/jpeg';
        String filename = 'avatar.jpg';

        if (extension == 'png') {
          contentType = 'image/png';
          filename = 'avatar.png';
        }

        formDataMap['avatar'] = await MultipartFile.fromFile(
          processedPath,
          filename: filename,
          contentType: DioMediaType.parse(contentType),
        );
        print('[API] Avatar content type: $contentType');
      }

      if (bannerPath != null) {
        // Convert HEIC/HEIF to JPG if needed
        final processedPath = await _convertToJpgIfNeeded(bannerPath);
        final extension = processedPath.split('.').last.toLowerCase();

        String contentType = 'image/jpeg';
        String filename = 'banner.jpg';

        if (extension == 'png') {
          contentType = 'image/png';
          filename = 'banner.png';
        }

        formDataMap['banner'] = await MultipartFile.fromFile(
          processedPath,
          filename: filename,
          contentType: DioMediaType.parse(contentType),
        );
      }

      final formData = FormData.fromMap(formDataMap);

      print('[API] FormData fields: ${formData.fields}');
      print(
          '[API] FormData files: ${formData.files.map((f) => f.key).toList()}');

      final response = await _apiService.dio.post(
        '/channels',
        data: formData,
        options: Options(
          contentType: 'multipart/form-data',
          // Increase timeout for file upload (2 minutes)
          sendTimeout: const Duration(minutes: 2),
          receiveTimeout: const Duration(minutes: 2),
        ),
      );

      print('[API] Response: ${response.data}');

      return _apiService.handleResponse(
        response,
        (json) => Channel.fromApi(json),
      );
    } on DioException catch (e) {
      print('[API] DioException: ${e.message}');
      print('[API] Response data: ${e.response?.data}');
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
