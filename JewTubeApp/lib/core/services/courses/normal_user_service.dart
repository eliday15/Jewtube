import 'dart:convert';

import 'package:firebase_auth/firebase_auth.dart';
import 'package:http/http.dart' as http;
import 'package:jewtubefirestore/core/services/courses/courses_data.dart';

class NormalUserService {
  final String baseUrl = CoursesData.courseServerBaseUrl;

  Future<http.Response> postRequest(String endpoint, Map<String, dynamic> body) async {
    final url = Uri.parse('$baseUrl$endpoint');
    print(url);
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

  final String _getCoinsEndpoint = 'api/normalUsers/getCoins';
  Future<double> getCoins() async {
    final email = FirebaseAuth.instance.currentUser?.email;
    final response = await postRequest(_getCoinsEndpoint, {'email': email});
    if (response.statusCode == 200) {
      final Map<String, dynamic> json = jsonDecode(response.body);
      return double.parse(json['coins'] ?? '0');
    } else {
      throw Exception('Error al obtener las monedas: ${response.statusCode}');
    }
  }
}