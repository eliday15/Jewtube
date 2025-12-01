import 'package:dio/dio.dart';
import 'package:firebase_auth/firebase_auth.dart';
import 'package:flutter/foundation.dart';
import 'package:jewtubefirestore/utils/config/app_config.dart';

/// Core API service for making HTTP requests to Laravel backend
/// Handles authentication, token refresh, and error handling
class ApiService {
  late final Dio _dio;
  final FirebaseAuth _firebaseAuth = FirebaseAuth.instance;

  /// Base URL for API requests - configured via AppConfig
  /// Change AppConfig.isProduction to switch between environments
  static String get baseUrl => AppConfig.apiBaseUrl;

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
          debugPrint(
              '📥 RESPONSE[${response.statusCode}] => ${response.requestOptions.uri}');
        }
        return handler.next(response);
      },

      onError: (error, handler) async {
        debugPrint(
            '❌ ERROR[${error.response?.statusCode}] => ${error.requestOptions.uri}');

        // Handle 401 - refresh token and retry
        if (error.response?.statusCode == 401) {
          final user = _firebaseAuth.currentUser;
          if (user != null) {
            try {
              debugPrint('🔄 Refreshing Firebase token...');
              final newToken = await user.getIdToken(true);
              error.requestOptions.headers['Authorization'] =
                  'Bearer $newToken';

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
        responseBody: false, // Don't log response body (too verbose)
        error: true,
        requestHeader: false,
        responseHeader: false,
      ));
    }
  }

  /// Get the Dio instance for making requests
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

/// API Exception with error details
class ApiException implements Exception {
  final String message;
  final String errorCode;
  final int statusCode;
  final Map<String, dynamic>? errors;

  ApiException({
    required this.message,
    required this.errorCode,
    required this.statusCode,
    this.errors,
  });

  @override
  String toString() =>
      'ApiException($errorCode): $message (Status: $statusCode)';

  bool get isAuthError => statusCode == 401 || errorCode == 'UNAUTHORIZED';
  bool get isNotFound => statusCode == 404 || errorCode == 'NOT_FOUND';
  bool get isValidationError =>
      statusCode == 422 || errorCode == 'VALIDATION_ERROR';
  bool get isServerError => statusCode >= 500;
}

/// Paginated API response wrapper
class PaginatedApiResponse<T> {
  final List<T> items;
  final PaginationInfo pagination;

  PaginatedApiResponse({
    required this.items,
    required this.pagination,
  });

  bool get hasMore => pagination.hasMore;
  int get currentPage => pagination.currentPage;
  int get totalPages => pagination.lastPage;
}

/// Pagination information
class PaginationInfo {
  final int currentPage;
  final int perPage;
  final int total;
  final int lastPage;
  final int? from;
  final int? to;
  final bool hasMore;

  PaginationInfo({
    required this.currentPage,
    required this.perPage,
    required this.total,
    required this.lastPage,
    this.from,
    this.to,
    required this.hasMore,
  });

  factory PaginationInfo.fromJson(Map<String, dynamic> json) {
    return PaginationInfo(
      currentPage: json['current_page'],
      perPage: json['per_page'],
      total: json['total'],
      lastPage: json['last_page'],
      from: json['from'],
      to: json['to'],
      hasMore: json['has_more'],
    );
  }
}
