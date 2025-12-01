import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import '../model/category.dart' as model;
import '../model/video.dart';
import '../services/api_service.dart';
import 'i_category_repository.dart';

/// REST API implementation of category repository
class ApiCategoryRepository implements ICategoryRepository {
  final ApiService _apiService;

  // Cache for categories
  static List<model.Category>? _categoriesCache;
  static DateTime? _categoriesCacheTime;
  static const Duration _cacheDuration = Duration(minutes: 5);

  // Track pending request to avoid duplicate concurrent calls
  static Future<List<model.Category>>? _pendingRequest;

  ApiCategoryRepository(this._apiService);

  /// Check if categories cache is valid
  bool _isCacheValid() {
    if (_categoriesCacheTime == null || _categoriesCache == null) return false;
    return DateTime.now().difference(_categoriesCacheTime!) < _cacheDuration;
  }

  /// Clear categories cache
  static void clearCache() {
    _categoriesCache = null;
    _categoriesCacheTime = null;
  }

  @override
  Future<List<model.Category>> getCategories() async {
    // Return cached categories if valid
    if (_isCacheValid() && _categoriesCache != null) {
      debugPrint('[API] Categories loaded from cache');
      return _categoriesCache!;
    }

    // If there's already a pending request, wait for it
    if (_pendingRequest != null) {
      debugPrint('[API] Categories already loading, waiting for pending request');
      return _pendingRequest!;
    }

    // Create the request and store it
    _pendingRequest = _fetchCategories();

    try {
      final categories = await _pendingRequest!;
      return categories;
    } finally {
      _pendingRequest = null;
    }
  }

  Future<List<model.Category>> _fetchCategories() async {
    try {
      debugPrint('[API] Fetching all categories');

      final response = await _apiService.dio.get('/categories');

      debugPrint('[API] Categories response received');

      if (response.data == null) {
        debugPrint('[API] No category data in response');
        return [];
      }

      // The API returns { success: true, data: [...], message: "..." }
      final data = response.data['data'] as List<dynamic>?;

      if (data == null) {
        debugPrint('[API] No categories array in data');
        return [];
      }

      final categories = data
          .map((json) => model.Category.fromJson(json as Map<String, dynamic>))
          .toList();

      // Cache the result
      _categoriesCache = categories;
      _categoriesCacheTime = DateTime.now();

      debugPrint('[API] Fetched ${categories.length} categories and cached');

      return categories;
    } on DioException catch (e) {
      debugPrint('[API] Error fetching categories: ${e.message}');
      throw _handleDioException(e);
    } catch (e) {
      debugPrint('[API] Unexpected error fetching categories: $e');
      throw ApiException(
        message: 'Failed to fetch categories: $e',
        errorCode: 'UNEXPECTED_ERROR',
        statusCode: 500,
      );
    }
  }

  @override
  Future<model.Category> getCategoryById(String id) async {
    try {
      debugPrint('[API] Fetching category: $id');

      final response = await _apiService.dio.get('/categories/$id');

      debugPrint('[API] Category response received');

      final data = response.data['data'] as Map<String, dynamic>;
      final category = model.Category.fromJson(data);

      debugPrint('[API] Fetched category: ${category.categoryName}');

      return category;
    } on DioException catch (e) {
      debugPrint('[API] Error fetching category: ${e.message}');
      throw _handleDioException(e);
    } catch (e) {
      debugPrint('[API] Unexpected error fetching category: $e');
      throw ApiException(
        message: 'Failed to fetch category: $e',
        errorCode: 'UNEXPECTED_ERROR',
        statusCode: 500,
      );
    }
  }

  @override
  Future<PaginatedApiResponse<Video>> getVideosByCategory(
    String categoryId, {
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      debugPrint('[API] Fetching videos for category: $categoryId');
      debugPrint('[API] Page: $page, Per Page: $perPage');

      final response = await _apiService.dio.get(
        '/categories/$categoryId/videos',
        queryParameters: {
          'page': page,
          'per_page': perPage,
        },
      );

      debugPrint('[API] Category videos response received');

      return _apiService.handlePaginatedResponse(
        response,
        (json) => Video.fromApi(json),
      );
    } on DioException catch (e) {
      debugPrint('[API] Error fetching category videos: ${e.message}');
      throw _handleDioException(e);
    } catch (e) {
      debugPrint('[API] Unexpected error fetching category videos: $e');
      throw ApiException(
        message: 'Failed to fetch category videos: $e',
        errorCode: 'UNEXPECTED_ERROR',
        statusCode: 500,
      );
    }
  }

  @override
  Future<void> deleteCategory(String categoryId) async {
    try {
      debugPrint('[API] Deleting category: $categoryId');

      await _apiService.dio.delete('/admin/categories/$categoryId');

      debugPrint('[API] Category deleted successfully');
    } on DioException catch (e) {
      debugPrint('[API] Error deleting category: ${e.message}');
      throw _handleDioException(e);
    } catch (e) {
      debugPrint('[API] Unexpected error deleting category: $e');
      throw ApiException(
        message: 'Failed to delete category: $e',
        errorCode: 'UNEXPECTED_ERROR',
        statusCode: 500,
      );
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
