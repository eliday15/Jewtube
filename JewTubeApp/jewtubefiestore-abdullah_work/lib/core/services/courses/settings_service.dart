import 'dart:convert';

import 'package:firebase_auth/firebase_auth.dart';
import 'package:http/http.dart' as http;

import 'courses_data.dart';

class SettingsService {
  final String baseUrl = CoursesData.courseServerBaseUrl;

  Future<http.Response> getRequest(String endpoint,
      {Map<String, dynamic>? queryParameters}) async {
    final uri = Uri.parse(baseUrl).replace(
      path: '$endpoint',
      queryParameters: queryParameters?.map((key, value) =>
          MapEntry(key, value.toString())),
    );
    print(uri);

    try {
      final response = await http.get(uri);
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
  Future<String> fetchMainBanner() async {
    final email = FirebaseAuth.instance.currentUser?.email;
    final response = await getRequest(_fetchMainBannerEndpoint, queryParameters: {'email': email});
    if (response.statusCode == 200) {
      final Map<String, dynamic> json = jsonDecode(response.body);
      return json['url'];
    } else {
      return "https://placehold.co/1920x1080.png";
    }
  }
}