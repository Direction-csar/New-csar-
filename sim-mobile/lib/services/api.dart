import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

class ApiException implements Exception {
  final String message;
  final int? statusCode;
  ApiException(this.message, {this.statusCode});
  @override
  String toString() => message;
}

class Api {
  static const String baseUrl = String.fromEnvironment(
    'SIM_API_URL',
    defaultValue: 'https://www.csar.sn/mobile/v1',
  );

  static const Duration timeout = Duration(seconds: 20);

  static Future<String?> get token async =>
      (await SharedPreferences.getInstance()).getString('token');

  static Future<void> saveToken(String token) async =>
      (await SharedPreferences.getInstance()).setString('token', token);

  static Future<void> clearSession() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove('token');
    await prefs.remove('collector');
  }

  static Future<void> saveCollector(Map<String, dynamic> collector) async =>
      (await SharedPreferences.getInstance())
          .setString('collector', jsonEncode(collector));

  static Future<Map<String, dynamic>?> collector() async {
    final raw = (await SharedPreferences.getInstance()).getString('collector');
    return raw == null ? null : jsonDecode(raw) as Map<String, dynamic>;
  }

  static Future<Map<String, String>> _headers({bool auth = true}) async {
    final h = {'Accept': 'application/json', 'Content-Type': 'application/json'};
    if (auth) {
      final t = await token;
      if (t != null) h['Authorization'] = 'Bearer $t';
    }
    return h;
  }

  static Future<Map<String, dynamic>> _decode(http.Response r) async {
    Map<String, dynamic> body;
    try {
      body = jsonDecode(r.body) as Map<String, dynamic>;
    } catch (_) {
      throw ApiException('Réponse invalide du serveur', statusCode: r.statusCode);
    }
    if (r.statusCode >= 400 || body['success'] != true) {
      throw ApiException(body['message']?.toString() ?? 'Erreur ${r.statusCode}',
          statusCode: r.statusCode);
    }
    return body;
  }

  static Future<Map<String, dynamic>> login(String email, String password) async {
    final r = await http
        .post(Uri.parse('$baseUrl/login'),
            headers: await _headers(auth: false),
            body: jsonEncode({'email': email, 'password': password}))
        .timeout(timeout);
    return _decode(r);
  }

  static Future<Map<String, dynamic>> get(String path) async {
    final r = await http
        .get(Uri.parse('$baseUrl$path'), headers: await _headers())
        .timeout(timeout);
    return _decode(r);
  }

  static Future<Map<String, dynamic>> post(String path, Map<String, dynamic> body) async {
    final r = await http
        .post(Uri.parse('$baseUrl$path'),
            headers: await _headers(), body: jsonEncode(body))
        .timeout(timeout);
    return _decode(r);
  }

  static Future<Map<String, dynamic>> put(String path, Map<String, dynamic> body) async {
    final r = await http
        .put(Uri.parse('$baseUrl$path'),
            headers: await _headers(), body: jsonEncode(body))
        .timeout(timeout);
    return _decode(r);
  }

  static Future<void> logout() async {
    try {
      await post('/logout', {});
    } catch (_) {}
    await clearSession();
  }
}
