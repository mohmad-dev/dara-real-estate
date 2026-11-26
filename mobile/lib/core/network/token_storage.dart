import 'package:flutter_secure_storage/flutter_secure_storage.dart';

abstract class TokenStore {
  Future<String?> readToken();
  Future<void> writeToken(String token);
  Future<void> deleteToken();

  Future<String?> readOwnerToken();
  Future<void> writeOwnerToken(String token);
  Future<void> deleteOwnerToken();
}

class SecureTokenStore implements TokenStore {
  SecureTokenStore([FlutterSecureStorage? storage])
      : _storage = storage ?? const FlutterSecureStorage();

  static const _tokenKey = 'sanctum_bearer_token';
  static const _ownerTokenKey = 'owner_portal_token';
  final FlutterSecureStorage _storage;

  @override
  Future<String?> readToken() => _storage.read(key: _tokenKey);

  @override
  Future<void> writeToken(String token) =>
      _storage.write(key: _tokenKey, value: token);

  @override
  Future<void> deleteToken() => _storage.delete(key: _tokenKey);

  @override
  Future<String?> readOwnerToken() => _storage.read(key: _ownerTokenKey);

  @override
  Future<void> writeOwnerToken(String token) =>
      _storage.write(key: _ownerTokenKey, value: token);

  @override
  Future<void> deleteOwnerToken() => _storage.delete(key: _ownerTokenKey);
}

class InMemoryTokenStore implements TokenStore {
  String? _token;
  String? _ownerToken;

  @override
  Future<String?> readToken() async => _token;

  @override
  Future<void> writeToken(String token) async {
    _token = token;
  }

  @override
  Future<void> deleteToken() async {
    _token = null;
  }

  @override
  Future<String?> readOwnerToken() async => _ownerToken;

  @override
  Future<void> writeOwnerToken(String token) async {
    _ownerToken = token;
  }

  @override
  Future<void> deleteOwnerToken() async {
    _ownerToken = null;
  }
}
