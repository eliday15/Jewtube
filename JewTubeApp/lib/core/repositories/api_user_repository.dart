import 'package:dio/dio.dart';
import 'package:jewtubefirestore/core/model/user.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';

/// Repository for user profile API calls
class ApiUserRepository {
  final ApiService _apiService;

  ApiUserRepository(this._apiService);

  /// Get current user profile from API
  /// Returns AppUser with admin status populated
  Future<AppUser?> getUserProfile() async {
    try {
      final response = await _apiService.dio.get('/user/me');

      if (response.data['success'] == true) {
        final userData = response.data['data']['user'];

        print('📦 Raw API response userData:');
        print('   ${userData.toString()}');
        print('   isadmin field: ${userData['isadmin']}');

        // Create AppUser from API response using fromApi constructor
        final user = AppUser.fromApi(userData);

        print('✅ User profile loaded: ${user.email}, isAdmin: ${user.isAdmin}');
        print('   firstname: ${user.firstname}');
        print('   subscribedTo: ${user.subscribedTo.length} channels');

        return user;
      }

      print('❌ Failed to get user profile: success = false');
      return null;
    } on DioException catch (e) {
      print('❌ API error getting user profile: ${e.message}');
      if (e.response != null) {
        print('Response data: ${e.response?.data}');
      }
      return null;
    } catch (e) {
      print('❌ Error getting user profile: $e');
      return null;
    }
  }

  /// Update current user profile
  Future<bool> updateUserProfile({
    String? name,
  }) async {
    try {
      final response = await _apiService.dio.put(
        '/user/me',
        data: {
          if (name != null) 'name': name,
        },
      );

      if (response.data['success'] == true) {
        print('✅ User profile updated successfully');
        return true;
      }

      return false;
    } on DioException catch (e) {
      print('❌ Failed to update user profile: ${e.message}');
      return false;
    }
  }
}
