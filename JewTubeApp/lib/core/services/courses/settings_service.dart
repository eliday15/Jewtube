import 'dart:async';
import 'dart:convert';

import 'package:firebase_auth/firebase_auth.dart';
import 'package:http/http.dart' as http;

import 'courses_data.dart';

class SettingsService {
  final String baseUrl = CoursesData.courseServerBaseUrl;

  // Cache for banner URL
  static String? _cachedBannerUrl;
  static DateTime? _bannerCacheTime;
  static const Duration _cacheDuration = Duration(minutes: 30);

  /// Clear banner cache
  static void clearCache() {
    _cachedBannerUrl = null;
    _bannerCacheTime = null;
  }

  /// Check if cache is valid
  bool _isCacheValid(DateTime? cacheTime) {
    if (cacheTime == null) return false;
    return DateTime.now().difference(cacheTime) < _cacheDuration;
  }

  Future<http.Response> getRequest(String endpoint,
      {Map<String, dynamic>? queryParameters}) async {
    final uri = Uri.parse(baseUrl).replace(
      path: '$endpoint',
      queryParameters: queryParameters?.map((key, value) =>
          MapEntry(key, value.toString())),
    );
    print(uri);

    try {
      final response = await http.get(uri).timeout(
        const Duration(seconds: 30), // Increased timeout for cold cache
        onTimeout: () {
          throw TimeoutException('Request timed out after 30 seconds');
        },
      );
      return response;
    } catch (e) {
      throw Exception('Error al realizar la solicitud GET: $e');
    }
  }

  Future<http.Response> postRequest(String endpoint,
      Map<String, dynamic> body) async {
    final url = Uri.parse('$baseUrl$endpoint');
    try {
      final response = await http.post(
        url,
        headers: {'Content-Type': 'application/json'},
        body: jsonEncode(body),
      );
      return response;
    } catch (e) {
      throw Exception('Error al realizar la solicitud POST: $e');
    }
  }

  Future<http.Response> putRequest(String endpoint,
      Map<String, dynamic> body) async {
    final url = Uri.parse('$baseUrl/$endpoint');
    try {
      final response = await http.put(
        url,
        headers: {'Content-Type': 'application/json'},
        body: jsonEncode(body),
      );
      return response;
    } catch (e) {
      throw Exception('Error al realizar la solicitud PUT: $e');
    }
  }

  Future<http.Response> deleteRequest(String endpoint) async {
    final url = Uri.parse('$baseUrl/$endpoint');
    try {
      final response = await http.delete(url);
      return response;
    } catch (e) {
      throw Exception('Error al realizar la solicitud DELETE: $e');
    }
  }

  final String _fetchMainBannerEndpoint = 'api/settings/fetchMainBanner';
  Future<String> fetchMainBanner({bool forceRefresh = false}) async {
    // Return cached banner if valid
    if (!forceRefresh && _isCacheValid(_bannerCacheTime) && _cachedBannerUrl != null) {
      print('[Cache] Returning cached banner URL');
      return _cachedBannerUrl!;
    }

    try {
      final email = FirebaseAuth.instance.currentUser?.email;
      final response = await getRequest(_fetchMainBannerEndpoint, queryParameters: {'email': email});
      if (response.statusCode == 200) {
        final Map<String, dynamic> json = jsonDecode(response.body);
        final url = json['url'] ?? '';

        if (url.isNotEmpty) {
          // Cache the banner URL
          _cachedBannerUrl = url;
          _bannerCacheTime = DateTime.now();
          print('[Cache] Cached banner URL');
          return url;
        }
      }
    } catch (e) {
      print('Error fetching banner: $e');
    }

    // Return empty string instead of placeholder - the UI should handle this
    return '';
  }
}
