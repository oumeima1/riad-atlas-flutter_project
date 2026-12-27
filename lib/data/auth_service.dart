import 'package:flutter/foundation.dart';

import 'api_client.dart';

class AuthService extends ChangeNotifier {
  AuthService(this.api);
  final ApiClient api;
  Map<String, dynamic>? profile;
  bool get isSignedIn => api.token != null;
  bool get isAdmin => profile?['actor_type'] == 'admin';

  Future<void> initialize() async {
    api.token = await api.storage.read(key: 'riad_api_token');
    if (api.token == null) return;
    try {
      final result = await api.get('/api/me');
      profile = result['data'] as Map<String, dynamic>?;
    } on ApiException {
      await logout();
    }
    notifyListeners();
  }

  Future<void> login(String email, String password) async =>
      _authenticate('/api/auth/login', {'email': email, 'password': password});
  Future<void> register(
          String name, String email, String phone, String password) async =>
      _authenticate('/api/auth/register',
          {'name': name, 'email': email, 'phone': phone, 'password': password});
  Future<void> _authenticate(String path, Map<String, dynamic> body) async {
    final result = await api.post(path, body);
    final data = result['data'] as Map<String, dynamic>;
    api.token = data['token'] as String;
    await api.storage.write(key: 'riad_api_token', value: api.token);
    profile = {
      'actor_type': data['actor_type'],
      ...(data['user'] as Map<String, dynamic>)
    };
    notifyListeners();
  }

  Future<void> logout() async {
    if (api.token != null) {
      try {
        await api.post('/api/auth/logout');
      } on ApiException {/* clear local session even if offline */}
    }
    api.token = null;
    profile = null;
    await api.storage.delete(key: 'riad_api_token');
    notifyListeners();
  }
}
