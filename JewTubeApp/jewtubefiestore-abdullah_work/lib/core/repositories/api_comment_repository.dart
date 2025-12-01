import 'package:dio/dio.dart';
import 'package:jewtubefirestore/core/model/comment.dart';
import 'package:jewtubefirestore/core/repositories/i_comment_repository.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';

/// API implementation of comment repository
/// Connects to Laravel REST API for all comment operations
class ApiCommentRepository implements ICommentRepository {
  final ApiService _apiService;

  ApiCommentRepository(this._apiService);

  @override
  Future<CommentsResponse> getCommentsForVideo(
    String videoId, {
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/comments/video/$videoId',
        queryParameters: {
          'page': page,
          'per_page': perPage,
        },
      );

      if (response.data['success'] == true) {
        return CommentsResponse.fromJson(response.data);
      } else {
        throw Exception(response.data['message'] ?? 'Failed to load comments');
      }
    } on DioException catch (e) {
      throw _handleDioError(e, 'Failed to load comments');
    }
  }

  @override
  Future<CommentsResponse> getRepliesForComment(
    String commentId, {
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/comments/$commentId/replies',
        queryParameters: {
          'page': page,
          'per_page': perPage,
        },
      );

      if (response.data['success'] == true) {
        return CommentsResponse.fromJson(response.data);
      } else {
        throw Exception(response.data['message'] ?? 'Failed to load replies');
      }
    } on DioException catch (e) {
      throw _handleDioError(e, 'Failed to load replies');
    }
  }

  @override
  Future<Comment> createComment({
    required String videoId,
    required String commentText,
  }) async {
    try {
      final response = await _apiService.dio.post(
        '/comments',
        data: {
          'video_id': videoId,
          'comment_text': commentText,
        },
      );

      if (response.data['success'] == true) {
        return Comment.fromJson(response.data['data']);
      } else {
        throw Exception(response.data['message'] ?? 'Failed to post comment');
      }
    } on DioException catch (e) {
      throw _handleDioError(e, 'Failed to post comment');
    }
  }

  @override
  Future<Comment> replyToComment({
    required String commentId,
    required String commentText,
  }) async {
    try {
      final response = await _apiService.dio.post(
        '/comments/$commentId/reply',
        data: {
          'comment_text': commentText,
        },
      );

      if (response.data['success'] == true) {
        return Comment.fromJson(response.data['data']);
      } else {
        throw Exception(response.data['message'] ?? 'Failed to post reply');
      }
    } on DioException catch (e) {
      throw _handleDioError(e, 'Failed to post reply');
    }
  }

  @override
  Future<Comment> updateComment({
    required String commentId,
    required String commentText,
  }) async {
    try {
      final response = await _apiService.dio.put(
        '/comments/$commentId',
        data: {
          'comment_text': commentText,
        },
      );

      if (response.data['success'] == true) {
        return Comment.fromJson(response.data['data']);
      } else {
        throw Exception(response.data['message'] ?? 'Failed to update comment');
      }
    } on DioException catch (e) {
      throw _handleDioError(e, 'Failed to update comment');
    }
  }

  @override
  Future<bool> deleteComment(String commentId) async {
    try {
      final response = await _apiService.dio.delete(
        '/comments/$commentId',
      );

      if (response.data['success'] == true) {
        return true;
      } else {
        throw Exception(response.data['message'] ?? 'Failed to delete comment');
      }
    } on DioException catch (e) {
      throw _handleDioError(e, 'Failed to delete comment');
    }
  }

  @override
  Future<LikeResponse> toggleLike(String commentId) async {
    try {
      final response = await _apiService.dio.post(
        '/comments/$commentId/like',
      );

      if (response.data['success'] == true) {
        return LikeResponse.fromJson(response.data['data']);
      } else {
        throw Exception(response.data['message'] ?? 'Failed to toggle like');
      }
    } on DioException catch (e) {
      throw _handleDioError(e, 'Failed to toggle like');
    }
  }

  @override
  Future<LikesResponse> getLikesForComment(
    String commentId, {
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/comments/$commentId/likes',
        queryParameters: {
          'page': page,
          'per_page': perPage,
        },
      );

      if (response.data['success'] == true) {
        return LikesResponse.fromJson(response.data);
      } else {
        throw Exception(response.data['message'] ?? 'Failed to load likes');
      }
    } on DioException catch (e) {
      throw _handleDioError(e, 'Failed to load likes');
    }
  }

  /*
  |--------------------------------------------------------------------------
  | Admin Methods for Comment Review
  |--------------------------------------------------------------------------
  */

  /// Get comments by status for admin review (includes user and video data)
  /// [status] - 'underreview', 'approved', 'rejected'
  Future<Map<String, dynamic>> getPendingComments({
    String status = 'underreview',
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/admin/comments/pending',
        queryParameters: {
          'status': status,
          'page': page,
          'per_page': perPage,
        },
      );

      if (response.data['success'] == true) {
        final commentList = (response.data['data'] as List)
            .map((json) => Comment.fromJson(json))
            .toList();

        return {
          'comments': commentList,
          'pagination': response.data['pagination'] ?? {},
        };
      }

      return {
        'comments': <Comment>[],
        'pagination': {},
      };
    } on DioException catch (e) {
      throw _handleDioError(e, 'Failed to load comments');
    }
  }

  /// Approve a comment (admin only)
  Future<Map<String, dynamic>> approveComment(String commentId) async {
    try {
      final response = await _apiService.dio.post('/admin/comments/$commentId/approve');

      return {
        'success': true,
        'message': response.data['message'] ?? 'Comment approved successfully',
        'data': response.data['data'],
      };
    } on DioException catch (e) {
      throw _handleDioError(e, 'Failed to approve comment');
    }
  }

  /// Reject a comment with optional reason (admin only)
  Future<Map<String, dynamic>> rejectComment(
    String commentId, {
    String? reason,
  }) async {
    try {
      final data = <String, dynamic>{};
      if (reason != null && reason.isNotEmpty) {
        data['reason'] = reason;
      }

      final response = await _apiService.dio.post(
        '/admin/comments/$commentId/reject',
        data: data,
      );

      return {
        'success': true,
        'message': response.data['message'] ?? 'Comment rejected successfully',
        'data': response.data['data'],
      };
    } on DioException catch (e) {
      throw _handleDioError(e, 'Failed to reject comment');
    }
  }

  /// Delete a comment permanently (admin only)
  /// WARNING: This will also delete all replies to this comment
  Future<Map<String, dynamic>> deleteCommentAdmin(String commentId) async {
    try {
      final response = await _apiService.dio.delete('/admin/comments/$commentId');

      return {
        'success': true,
        'message': response.data['message'] ?? 'Comment deleted successfully',
      };
    } on DioException catch (e) {
      throw _handleDioError(e, 'Failed to delete comment');
    }
  }

  /// Handle Dio errors and convert to user-friendly messages
  Exception _handleDioError(DioException error, String defaultMessage) {
    if (error.response != null) {
      final statusCode = error.response!.statusCode;
      final data = error.response!.data;

      // Try to extract error message from response
      if (data is Map<String, dynamic> && data['message'] != null) {
        return Exception(data['message']);
      }

      // Handle common HTTP status codes
      switch (statusCode) {
        case 400:
          return Exception('Invalid request. Please check your input.');
        case 401:
          return Exception('Authentication required. Please log in.');
        case 403:
          return Exception('You do not have permission to perform this action.');
        case 404:
          return Exception('Comment not found.');
        case 422:
          return Exception('Validation error. Please check your input.');
        case 500:
          return Exception('Server error. Please try again later.');
        default:
          return Exception('$defaultMessage (Error $statusCode)');
      }
    }

    // Handle network errors
    if (error.type == DioExceptionType.connectionTimeout ||
        error.type == DioExceptionType.receiveTimeout) {
      return Exception('Connection timeout. Please check your internet connection.');
    }

    if (error.type == DioExceptionType.connectionError) {
      return Exception('No internet connection. Please check your network.');
    }

    return Exception(defaultMessage);
  }
}
