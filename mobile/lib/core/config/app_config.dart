import 'package:flutter/foundation.dart';

class AppConfig {
  const AppConfig._();

  static const String _envBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: '',
  );

  static String get apiBaseUrl {
    if (_envBaseUrl.isNotEmpty) {
      final cleaned = _envBaseUrl.replaceAll(RegExp(r'/+$'), '');
      return cleaned.endsWith('/api/v1') ? cleaned : '$cleaned/api/v1';
    }

    if (kIsWeb) {
      return 'http://localhost:8088/api/v1';
    }

    if (defaultTargetPlatform == TargetPlatform.android) {
      return 'http://10.0.2.2:8088/api/v1';
    }

    return 'http://localhost:8088/api/v1';
  }

  static String get originBaseUrl {
    final uri = Uri.parse(apiBaseUrl);
    final port = uri.hasPort ? ':${uri.port}' : '';
    return '${uri.scheme}://${uri.host}$port';
  }

  static String? resolveMediaUrl(String? rawUrl) {
    if (rawUrl == null || rawUrl.trim().isEmpty) {
      return null;
    }

    final trimmed = rawUrl.trim();
    final activeOrigin = Uri.parse(originBaseUrl);

    if (trimmed.startsWith('/')) {
      return '$originBaseUrl$trimmed';
    }

    final parsed = Uri.tryParse(trimmed);
    if (parsed == null) {
      return trimmed;
    }

    if ((parsed.host == 'localhost' || parsed.host == '127.0.0.1') &&
        activeOrigin.host != parsed.host) {
      return parsed
          .replace(
            scheme: activeOrigin.scheme,
            host: activeOrigin.host,
            port: activeOrigin.hasPort ? activeOrigin.port : null,
          )
          .toString();
    }

    return trimmed;
  }
}
