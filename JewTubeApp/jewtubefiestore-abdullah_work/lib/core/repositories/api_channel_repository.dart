import 'package:dio/dio.dart';
import '../model/channel.dart';
import '../model/video.dart';
import '../services/api_service.dart';
import 'i_channel_repository.dart';

/// REST API implementation of channel repository
/// Uses Laravel backend with MySQL database
class ApiChannelRepository implements IChannelRepository {
  final ApiService _apiService;

  ApiChannelRepository(this._apiService);

  @override
  Future<PaginatedApiResponse<Channel>> getChannels({
    int page = 1,
    int perPage = 20,
  }) async {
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
    try {
      final response = await _apiService.dio.get('/channels/$id');

      return _apiService.handleResponse(
        response,
        (json) => Channel.fromApi(json),
      );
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
      final response = await _apiService.dio.post('/admin/channels/$channelId/approve');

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
      final response = await _apiService.dio.delete('/admin/channels/$channelId');

      return {
        'success': true,
        'message': response.data['message'] ?? 'Channel deleted successfully',
      };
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
