import 'package:dio/dio.dart';
import 'package:jewtubefirestore/core/model/ad_model.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';

/// Repository for Ad API operations
/// Handles all ad-related API calls to Laravel backend
class AdApiRepository {
  final ApiService _apiService;

  AdApiRepository(this._apiService);

  /*
  |--------------------------------------------------------------------------
  | Public Methods (for regular users)
  |--------------------------------------------------------------------------
  */

  /// Get carousel ads for home screen
  /// Returns list of active ads with fair rotation
  Future<List<AdModel>> getCarouselAds({int limit = 10}) async {
    try {
      final response = await _apiService.dio.get(
        '/ads/carousel',
        queryParameters: {'limit': limit},
      );

      if (response.data['success'] == true) {
        final ads = response.data['data']['ads'] as List;
        return ads.map((json) => AdModel.fromApi(json)).toList();
      }

      return [];
    } on DioException catch (e) {
      print('Failed to get carousel ads: ${e.message}');
      return [];
    }
  }

  /// Get all active ads (with pagination)
  Future<Map<String, dynamic>> getAllAds({
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/ads',
        queryParameters: {
          'page': page,
          'per_page': perPage,
        },
      );

      return {
        'ads': (response.data['data'] as List)
            .map((json) => AdModel.fromApi(json))
            .toList(),
        'pagination': response.data['pagination'] as Map<String, dynamic>,
      };
    } on DioException catch (e) {
      print('Failed to get ads: ${e.message}');
      return {
        'ads': <AdModel>[],
        'pagination': {
          'current_page': 1,
          'last_page': 1,
          'per_page': perPage,
          'total': 0,
        },
      };
    }
  }

  /// Get video ads only
  Future<List<AdModel>> getVideoAds({int page = 1, int perPage = 20}) async {
    try {
      final response = await _apiService.dio.get(
        '/ads/videos',
        queryParameters: {
          'page': page,
          'per_page': perPage,
        },
      );

      if (response.data['success'] == true) {
        final ads = response.data['data'] as List;
        return ads.map((json) => AdModel.fromApi(json)).toList();
      }

      return [];
    } on DioException catch (e) {
      print('Failed to get video ads: ${e.message}');
      return [];
    }
  }

  /// Get image ads only
  Future<List<AdModel>> getImageAds({int page = 1, int perPage = 20}) async {
    try {
      final response = await _apiService.dio.get(
        '/ads/images',
        queryParameters: {
          'page': page,
          'per_page': perPage,
        },
      );

      if (response.data['success'] == true) {
        final ads = response.data['data'] as List;
        return ads.map((json) => AdModel.fromApi(json)).toList();
      }

      return [];
    } on DioException catch (e) {
      print('Failed to get image ads: ${e.message}');
      return [];
    }
  }

  /// Get ads by type (whatsapp, instagram, jewtube, browser)
  Future<List<AdModel>> getAdsByType(
    String adType, {
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/ads/type/$adType',
        queryParameters: {
          'page': page,
          'per_page': perPage,
        },
      );

      if (response.data['success'] == true) {
        final ads = response.data['data'] as List;
        return ads.map((json) => AdModel.fromApi(json)).toList();
      }

      return [];
    } on DioException catch (e) {
      print('Failed to get ads by type: ${e.message}');
      return [];
    }
  }

  /// Get single ad details
  Future<AdModel?> getAdById(String adId) async {
    try {
      final response = await _apiService.dio.get('/ads/$adId');

      if (response.data['success'] == true) {
        return AdModel.fromApi(response.data['data']['ad']);
      }

      return null;
    } on DioException catch (e) {
      print('Failed to get ad: ${e.message}');
      return null;
    }
  }

  /// Record ad impression
  Future<bool> recordImpression(String adId) async {
    try {
      final response = await _apiService.dio.post('/ads/$adId/impression');
      return response.data['success'] == true;
    } on DioException catch (e) {
      print('Failed to record impression: ${e.message}');
      return false;
    }
  }

  /// Record ad click
  Future<bool> recordClick(String adId) async {
    try {
      final response = await _apiService.dio.post('/ads/$adId/click');
      return response.data['success'] == true;
    } on DioException catch (e) {
      print('Failed to record click: ${e.message}');
      return false;
    }
  }

  /*
  |--------------------------------------------------------------------------
  | Admin Methods
  |--------------------------------------------------------------------------
  */

  /// Get all ads for admin (with filtering and sorting)
  Future<Map<String, dynamic>> getAllAdsAdmin({
    String filter = 'all', // all, image, video
    String sortBy = 'created_at', // created_at, impressions, clicks, ctr
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/admin/ads/all',
        queryParameters: {
          'filter': filter,
          'sort_by': sortBy,
          'page': page,
          'per_page': perPage,
        },
      );

      return {
        'ads': (response.data['data'] as List)
            .map((json) => AdModel.fromApi(json))
            .toList(),
        'pagination': response.data['pagination'] as Map<String, dynamic>,
      };
    } on DioException catch (e) {
      print('Failed to get admin ads: ${e.message}');
      return {
        'ads': <AdModel>[],
        'pagination': {
          'current_page': 1,
          'last_page': 1,
          'per_page': perPage,
          'total': 0,
        },
      };
    }
  }

  /// Create new ad (admin)
  Future<AdModel?> createAd({
    required String title,
    String? imageUrl,
    String? videoUrl,
    required bool isVideo,
    String? linkUrl,
    required String adType,
    DateTime? startDate,
    DateTime? endDate,
  }) async {
    try {
      final response = await _apiService.dio.post(
        '/admin/ads',
        data: {
          'title': title,
          'image_url': imageUrl,
          'video_url': videoUrl,
          'is_video': isVideo,
          'link_url': linkUrl,
          'ad_type': adType,
          if (startDate != null) 'start_date': startDate.toIso8601String(),
          if (endDate != null) 'end_date': endDate.toIso8601String(),
        },
      );

      if (response.data['success'] == true) {
        return AdModel.fromApi(response.data['data']['ad']);
      }

      return null;
    } on DioException catch (e) {
      print('Failed to create ad: ${e.message}');
      return null;
    }
  }

  /// Update ad (admin)
  Future<AdModel?> updateAd(
    String adId, {
    String? title,
    String? imageUrl,
    String? videoUrl,
    bool? isVideo,
    String? linkUrl,
    String? adType,
    bool? isActive,
    DateTime? startDate,
    DateTime? endDate,
  }) async {
    try {
      final response = await _apiService.dio.put(
        '/admin/ads/$adId',
        data: {
          if (title != null) 'title': title,
          if (imageUrl != null) 'image_url': imageUrl,
          if (videoUrl != null) 'video_url': videoUrl,
          if (isVideo != null) 'is_video': isVideo,
          if (linkUrl != null) 'link_url': linkUrl,
          if (adType != null) 'ad_type': adType,
          if (isActive != null) 'is_active': isActive,
          if (startDate != null) 'start_date': startDate.toIso8601String(),
          if (endDate != null) 'end_date': endDate.toIso8601String(),
        },
      );

      if (response.data['success'] == true) {
        return AdModel.fromApi(response.data['data']['ad']);
      }

      return null;
    } on DioException catch (e) {
      print('Failed to update ad: ${e.message}');
      return null;
    }
  }

  /// Delete ad (admin)
  Future<bool> deleteAd(String adId) async {
    try {
      final response = await _apiService.dio.delete('/admin/ads/$adId');
      return response.data['success'] == true;
    } on DioException catch (e) {
      print('Failed to delete ad: ${e.message}');
      return false;
    }
  }

  /// Get ad analytics (admin)
  Future<Map<String, dynamic>?> getAdAnalytics(String adId, {int days = 7}) async {
    try {
      final response = await _apiService.dio.get(
        '/admin/ads/$adId/analytics',
        queryParameters: {'days': days},
      );

      if (response.data['success'] == true) {
        return response.data['data'] as Map<String, dynamic>;
      }

      return null;
    } on DioException catch (e) {
      print('Failed to get analytics: ${e.message}');
      return null;
    }
  }
}
