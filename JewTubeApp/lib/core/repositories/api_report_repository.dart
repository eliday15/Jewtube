import 'package:dio/dio.dart';
import '../services/api_service.dart';

/// Repository for video/comment/channel/user report operations via Laravel API
class ApiReportRepository {
  final ApiService _apiService;

  ApiReportRepository(this._apiService);

  /// Submit a report for video, comment, channel, or user
  ///
  /// [reportableType] - Type of item: 'video', 'comment', 'channel', or 'user'
  /// [reportableId] - Firebase ID of the item being reported
  /// [reason] - Report reason from predefined list or 'Other'
  /// [description] - Optional description (required if reason is 'Other')
  Future<Map<String, dynamic>> submitReport({
    required String reportableType,
    required String reportableId,
    required String reason,
    String? description,
  }) async {
    try {
      final response = await _apiService.dio.post(
        '/reports',
        data: {
          'reportable_type': reportableType,
          'reportable_id': reportableId,
          'reason': reason,
          if (description != null && description.isNotEmpty) 'description': description,
        },
      );

      return {
        'success': true,
        'data': response.data['data'],
        'message': response.data['message'] ?? 'Report submitted successfully',
      };
    } on DioException catch (e) {
      if (e.response?.statusCode == 422) {
        // Validation error (duplicate report within 24 hours)
        final errors = e.response?.data['errors'] as Map<String, dynamic>?;
        final message = e.response?.data['message'] ?? 'Validation error';

        return {
          'success': false,
          'error': message,
          'errors': errors,
        };
      } else if (e.response?.statusCode == 404) {
        return {
          'success': false,
          'error': 'Item not found or has been deleted',
        };
      }

      return {
        'success': false,
        'error': e.message ?? 'Failed to submit report',
      };
    } catch (e) {
      return {
        'success': false,
        'error': 'An unexpected error occurred',
      };
    }
  }

  /// Get current user's submitted reports
  Future<List<Map<String, dynamic>>> getMyReports({
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/reports/my-reports',
        queryParameters: {
          'page': page,
          'per_page': perPage,
        },
      );

      final data = response.data['data'] as List;
      return data.cast<Map<String, dynamic>>();
    } on DioException catch (e) {
      print('Failed to get reports: ${e.message}');
      return [];
    }
  }

  /// Get available report reasons
  /// This endpoint doesn't require authentication
  Future<List<String>> getReportReasons() async {
    try {
      final response = await _apiService.dio.get('/reports/reasons');
      final data = response.data['data'] as List;
      return data.cast<String>();
    } catch (e) {
      // Return default reasons if API fails
      return [
        'Sexual Content',
        'Violent or repulsive content',
        'Misinformation',
        'Promotes terrorism',
        'Infringes my rights',
        'Spam or misleading',
        'Harmful or dangerous acts',
        'Harassment or bullying',
        'Hateful or abusive content',
        'Other'
      ];
    }
  }

  /// Get report details by ID
  Future<Map<String, dynamic>?> getReportDetails(String reportId) async {
    try {
      final response = await _apiService.dio.get('/reports/$reportId');
      return response.data['data'];
    } on DioException catch (e) {
      print('Failed to get report details: ${e.message}');
      return null;
    }
  }

  /*
  |--------------------------------------------------------------------------
  | Admin Report Management Methods
  |--------------------------------------------------------------------------
  */

  /// Get all reports (admin only)
  ///
  /// [status] - Filter by status: 'pending', 'under_review', 'resolved', 'dismissed', or 'all'
  /// [type] - Filter by type: 'video', 'comment', 'channel', 'user', or 'all'
  /// [page] - Page number for pagination
  /// [perPage] - Number of reports per page
  Future<Map<String, dynamic>> getAllReports({
    String? status,
    String? type,
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/admin/reports/all',
        queryParameters: {
          if (status != null) 'status': status,
          if (type != null) 'type': type,
          'page': page,
          'per_page': perPage,
        },
      );

      return {
        'reports': response.data['reports'] as List,
        'pagination': response.data['pagination'] as Map<String, dynamic>,
      };
    } on DioException catch (e) {
      print('Failed to get reports: ${e.message}');
      return {
        'reports': [],
        'pagination': {
          'current_page': 1,
          'last_page': 1,
          'per_page': perPage,
          'total': 0,
        },
      };
    }
  }

  /// Resolve a report (admin only)
  ///
  /// [reportId] - ID of the report (MySQL ID, not Firebase ID)
  /// [adminNotes] - Optional notes from admin
  Future<Map<String, dynamic>> resolveReport(int reportId, {String? adminNotes}) async {
    try {
      final response = await _apiService.dio.post(
        '/admin/reports/$reportId/resolve',
        data: {
          if (adminNotes != null && adminNotes.isNotEmpty) 'admin_notes': adminNotes,
        },
      );

      return {
        'success': true,
        'data': response.data['data'],
        'message': response.data['message'] ?? 'Report resolved successfully',
      };
    } on DioException catch (e) {
      if (e.response?.statusCode == 404) {
        return {
          'success': false,
          'error': 'Report not found',
        };
      }

      return {
        'success': false,
        'error': e.message ?? 'Failed to resolve report',
      };
    } catch (e) {
      return {
        'success': false,
        'error': 'An unexpected error occurred',
      };
    }
  }

  /// Dismiss a report (admin only)
  ///
  /// [reportId] - ID of the report (MySQL ID, not Firebase ID)
  /// [adminNotes] - Optional notes from admin
  Future<Map<String, dynamic>> dismissReport(int reportId, {String? adminNotes}) async {
    try {
      final response = await _apiService.dio.post(
        '/admin/reports/$reportId/dismiss',
        data: {
          if (adminNotes != null && adminNotes.isNotEmpty) 'admin_notes': adminNotes,
        },
      );

      return {
        'success': true,
        'data': response.data['data'],
        'message': response.data['message'] ?? 'Report dismissed successfully',
      };
    } on DioException catch (e) {
      if (e.response?.statusCode == 404) {
        return {
          'success': false,
          'error': 'Report not found',
        };
      }

      return {
        'success': false,
        'error': e.message ?? 'Failed to dismiss report',
      };
    } catch (e) {
      return {
        'success': false,
        'error': 'An unexpected error occurred',
      };
    }
  }

  /// Delete reported video (admin only)
  ///
  /// [reportId] - ID of the report (MySQL ID, not Firebase ID)
  Future<Map<String, dynamic>> deleteReportedVideo(int reportId) async {
    try {
      final response = await _apiService.dio.post(
        '/admin/reports/$reportId/delete-video',
      );

      return {
        'success': true,
        'message': response.data['message'] ?? 'Reported video deleted successfully',
      };
    } on DioException catch (e) {
      if (e.response?.statusCode == 404) {
        return {
          'success': false,
          'error': e.response?.data['message'] ?? 'Report or video not found',
        };
      }

      return {
        'success': false,
        'error': e.message ?? 'Failed to delete reported video',
      };
    } catch (e) {
      return {
        'success': false,
        'error': 'An unexpected error occurred',
      };
    }
  }
}
