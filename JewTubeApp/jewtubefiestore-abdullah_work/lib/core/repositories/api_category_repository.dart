import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import '../model/category.dart' as model;
import '../model/video.dart';
import '../services/api_service.dart';
import 'i_category_repository.dart';

/// REST API implementation of category repository
class ApiCategoryRepository implements ICategoryRepository {
  final ApiService _apiService;

  ApiCategoryRepository(this._apiService);

  @override
  Future<List<model.Category>> getCategories() async {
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

      debugPrint('[API] Fetched ${categories.length} categories');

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
