import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'package:firebase_auth/firebase_auth.dart';
import 'package:http/http.dart' as http;
import 'package:jewtubefirestore/core/model/courses/category.dart';

import '../../model/courses/course.dart';
import '../../model/courses/episode.dart';
import 'courses_data.dart';

class CourseService {
  final String baseUrl = CoursesData.courseServerBaseUrl;

  // Cache for categories and courses
  static List<CourseCategory>? _cachedCategories;
  static List<Course>? _cachedCourses;
  static DateTime? _categoriesCacheTime;
  static DateTime? _coursesCacheTime;
  static const Duration _cacheDuration = Duration(minutes: 5);

  // Cache for trailer URLs to avoid repeated requests
  static final Map<int, String> _trailerUrlCache = {};

  // Cache for courses to avoid repeated fetches
  static final Map<int, Course> _courseCache = {};

  /// Clear all cache
  static void clearCache() {
    _cachedCategories = null;
    _cachedCourses = null;
    _categoriesCacheTime = null;
    _coursesCacheTime = null;
    _trailerUrlCache.clear();
    _courseCache.clear();
  }

  /// Check if cache is valid
  bool _isCacheValid(DateTime? cacheTime) {
    if (cacheTime == null) return false;
    return DateTime.now().difference(cacheTime) < _cacheDuration;
  }

  Future<http.Response> getRequest(String endpoint, {Map<String, dynamic>? queryParameters}) async {
    final uri = Uri.parse(baseUrl).replace(
      path: '$endpoint',
      queryParameters: queryParameters?.map((key, value) => MapEntry(key, value.toString())),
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

  Future<http.Response> postRequest(String endpoint, Map<String, dynamic> body) async {
    final url = Uri.parse('$baseUrl$endpoint');
    print("POST Request to: $url");
    print("Request body: ${jsonEncode(body)}");
    try {
      final response = await http.post(
        url,
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
        },
        body: jsonEncode(body),
      ).timeout(
        Duration(seconds: 20),
        onTimeout: () {
          throw TimeoutException('Request timed out after 20 seconds');
        }
      );

      print("Response status: ${response.statusCode}");
      if (response.statusCode >= 400) {
        print("Error response body: ${response.body}");
      }

      return response;
    } on SocketException catch (e) {
      throw Exception('Network error - please check your connection: $e');
    } on TimeoutException catch (e) {
      throw Exception('Request timeout: $e');
    } catch (e) {
      throw Exception('Error al realizar la solicitud POST: $e');
    }
  }

  Future<http.Response> putRequest(String endpoint, Map<String, dynamic> body) async {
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

  final String _fetchCategoriesEndpoint = 'api/categories/fetch';
  Future<List<CourseCategory>> fetchCategories({bool forceRefresh = false}) async {
    // Return cached data if valid
    if (!forceRefresh && _isCacheValid(_categoriesCacheTime) && _cachedCategories != null) {
      print('[Cache] Returning cached categories (${_cachedCategories!.length} items)');
      return _cachedCategories!;
    }

    final email = FirebaseAuth.instance.currentUser?.email;
    final response = await getRequest(_fetchCategoriesEndpoint, queryParameters: {'email': email});
    if (response.statusCode == 200) {
      final Map<String, dynamic> json = jsonDecode(response.body);
      final List<dynamic> data = json['categories'];
      final categories = data.map((category) => CourseCategory.fromMap(category)).toList();

      // Update cache
      _cachedCategories = categories;
      _categoriesCacheTime = DateTime.now();
      print('[Cache] Cached ${categories.length} categories');

      return categories;
    } else {
      throw Exception('Error al obtener las categorías: ${response.statusCode}');
    }
  }

  final String _fetchCoursesEndpoint = 'api/courses/fetch';
  Future<List<Course>> fetchCourses({bool forceRefresh = false}) async {
    // Return cached data if valid
    if (!forceRefresh && _isCacheValid(_coursesCacheTime) && _cachedCourses != null) {
      print('[Cache] Returning cached courses (${_cachedCourses!.length} items)');
      return _cachedCourses!;
    }

    final email = FirebaseAuth.instance.currentUser?.email;
    final response = await getRequest(_fetchCoursesEndpoint, queryParameters: {'email': email});
    if (response.statusCode == 200) {
      final Map<String, dynamic> json = jsonDecode(response.body);
      final List<dynamic> data = json['courses'];
      final courses = data.map((course) => Course.fromMap(course)).toList();

      // Update cache
      _cachedCourses = courses;
      _coursesCacheTime = DateTime.now();
      print('[Cache] Cached ${courses.length} courses');

      return courses;
    } else {
      throw Exception('Error al obtener los cursos: ${response.statusCode}');
    }
  }

  Future<Map<String, dynamic>> fetchCategoriesAndCourses({bool forceRefresh = false}) async {
    // Load both in parallel for better performance
    final results = await Future.wait([
      fetchCategories(forceRefresh: forceRefresh),
      fetchCourses(forceRefresh: forceRefresh),
    ]);
    return {'categories': results[0], 'courses': results[1]};
  }

  final String _generateTrailerUrlEndpoint = 'api/courses/generateTrailerUrl';

  Future<String> generateTrailerUrl(int courseId, {String? trailerPath}) async {
    // Return cached URL if available and still valid
    if (_trailerUrlCache.containsKey(courseId)) {
      print("Returning cached trailer URL for course $courseId");
      return _trailerUrlCache[courseId]!;
    }

    final email = FirebaseAuth.instance.currentUser?.email;
    if (email == null) {
      throw Exception('User not authenticated');
    }

    // If trailerPath not provided, we need to fetch course details first
    String? actualTrailerPath = trailerPath;
    if (actualTrailerPath == null || actualTrailerPath.isEmpty) {
      // Check if we have the course cached
      Course? course = _courseCache[courseId];

      if (course == null) {
        // Fetch all courses to find this one
        print("Fetching courses to get trailer path for course $courseId");
        final courses = await fetchCourses();
        course = courses.firstWhere(
          (c) => c.id == courseId,
          orElse: () => throw Exception('Course not found'),
        );
        _courseCache[courseId] = course;
      }

      actualTrailerPath = course.trailerPath;
      if (actualTrailerPath.isEmpty) {
        throw Exception('Course has no trailer');
      }
    }

    print("Fetching trailer URL for course $courseId with path: $actualTrailerPath");

    try {
      final response = await postRequest(_generateTrailerUrlEndpoint, {
        'trailer_path': actualTrailerPath,
        'time': '30 minutes', // Request longer expiration for trailers
      }).timeout(
        Duration(seconds: 10),
        onTimeout: () {
          throw Exception('Trailer request timed out');
        }
      );

      if (response.statusCode == 200) {
        final Map<String, dynamic> json = jsonDecode(response.body);
        final url = json['url'];

        if (url == null || url.isEmpty) {
          throw Exception('Server returned empty trailer URL');
        }

        // Cache the URL for future use
        _trailerUrlCache[courseId] = url;
        print("Trailer URL cached successfully");

        return url;
      } else if (response.statusCode == 400) {
        final errorBody = response.body;
        if (errorBody.contains('validation.required')) {
          throw Exception('Trailer path is required but not found');
        }
        throw Exception('Invalid request: $errorBody');
      } else if (response.statusCode == 404) {
        // Course may not have a trailer - this is normal
        throw Exception('No trailer available for this course');
      } else {
        throw Exception('Error al generar la URL del trailer: ${response.statusCode}');
      }
    } catch (e) {
      print("Error generating trailer URL: $e");
      rethrow;
    }
  }

  final String _fetchEpisodesEndpoint = 'api/episodes/fetch/';
  Future<List<Episode>> fetchEpisodes(String courseId) async {
    final response = await getRequest('$_fetchEpisodesEndpoint$courseId');
    if (response.statusCode == 200) {
      final Map<String, dynamic> json = jsonDecode(response.body);
      final List<dynamic> data = json['episodes'];
      return data.map((episode) => Episode.fromMap(episode)).toList();
    } else {
      throw Exception('Error al obtener los episodios: ${response.statusCode}');
    }
  }

  final String _generateVideoUrlEndpoint = 'api/episodes/generateVideoUrl';
  Future<String> generateVideoUrl(int courseId, int episodeId, {bool forDownload = false}) async {
    final email = FirebaseAuth.instance.currentUser?.email;
    if (email == null) {
      throw Exception('User not authenticated');
    }

    final queryParams = {
      'email': email,
      'course_id': courseId,
      'episode_id': episodeId,
      'for_download': forDownload,
    };

    print("Requesting video URL for course: $courseId, episode: $episodeId, download: $forDownload");

    try {
      // Note: generateVideoUrl is a GET endpoint, not POST
      final response = await getRequest(_generateVideoUrlEndpoint, queryParameters: queryParams).timeout(
        Duration(seconds: 25),
        onTimeout: () {
          throw Exception('Server request timed out');
        }
      );

      print("Server response status: ${response.statusCode}");

      if (response.statusCode == 200) {
        final Map<String, dynamic> json = jsonDecode(response.body);
        final url = json['url'];

        if (url == null || url.isEmpty) {
          throw Exception('Server returned empty URL');
        }

        // CloudFront URLs are already optimized and don't expire quickly
        print("CloudFront video URL generated successfully");
        return url;
      } else if (response.statusCode == 403) {
        throw Exception('Access denied - verify course purchase (403)');
      } else if (response.statusCode == 404) {
        throw Exception('Episode not found on server (404)');
      } else {
        final errorBody = response.body.isNotEmpty ? response.body : 'No error details';
        throw Exception('Server error ${response.statusCode}: $errorBody');
      }
    } catch (e) {
      print("Error generating video URL: $e");
      rethrow;
    }
  }
}
