import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

class ApiException implements Exception {
  final String message;
  final int? statusCode;
  const ApiException(this.message, [this.statusCode]);
  @override
  String toString() => message;
}

class ApiClient {
  ApiClient({required this.baseUrl, required this.storage, http.Client? client})
      : _client = client ?? http.Client();
  final String baseUrl;
  final FlutterSecureStorage storage;
  final http.Client _client;
  String? token;

  Uri _uri(String path, [Map<String, String>? query]) {
    if (baseUrl.trim().isEmpty) {
      throw const ApiException(
          'L’API n’est pas configurée. Définissez API_BASE_URL au lancement.');
    }
    final root = baseUrl.endsWith('/')
        ? baseUrl.substring(0, baseUrl.length - 1)
        : baseUrl;
    final uri = Uri.parse('$root$path');
    return query == null ? uri : uri.replace(queryParameters: query);
  }

  Future<Map<String, dynamic>> get(String path, {Map<String, String>? query}) =>
      _send('GET', path, query: query);
  Future<Map<String, dynamic>> post(String path,
          [Map<String, dynamic>? body]) =>
      _send('POST', path, body: body);
  Future<Map<String, dynamic>> patch(String path, Map<String, dynamic> body) =>
      _send('PATCH', path, body: body);

  Future<Map<String, dynamic>> _send(String method, String path,
      {Map<String, String>? query, Map<String, dynamic>? body}) async {
    try {
      final uri = _uri(path, query);
      final headers = <String, String>{
        'Accept': 'application/json',
        'Content-Type': 'application/json'
      };
      if (token != null) headers['Authorization'] = 'Bearer $token';
      late http.Response response;
      switch (method) {
        case 'GET':
          response = await _client
              .get(uri, headers: headers)
              .timeout(const Duration(seconds: 20));
          break;
        case 'POST':
          response = await _client
              .post(uri, headers: headers, body: jsonEncode(body ?? const {}))
              .timeout(const Duration(seconds: 20));
          break;
        case 'PATCH':
          response = await _client
              .patch(uri, headers: headers, body: jsonEncode(body ?? const {}))
              .timeout(const Duration(seconds: 20));
          break;
        default:
          throw const ApiException('Unsupported request method.');
      }
      final decoded = response.body.isEmpty
          ? <String, dynamic>{}
          : jsonDecode(response.body) as Map<String, dynamic>;
      if (response.statusCode < 200 || response.statusCode >= 300) {
        final error = decoded['error'];
        throw ApiException(
            error is Map
                ? '${error['message'] ?? 'Erreur serveur'}'
                : 'Erreur serveur (${response.statusCode}).',
            response.statusCode);
      }
      return decoded;
    } on ApiException {
      rethrow;
    } on FormatException {
      throw const ApiException('Réponse invalide reçue du serveur.');
    } catch (_) {
      throw const ApiException(
          'Serveur injoignable. Vérifiez la connexion et l’URL de l’API.');
    }
  }
}
