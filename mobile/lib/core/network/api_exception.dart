import 'package:dio/dio.dart';

import '../l10n/app_strings.dart';

class ApiException implements Exception {
  ApiException({
    required this.message,
    this.statusCode,
    this.fieldErrors = const {},
  });

  final String message;
  final int? statusCode;
  final Map<String, List<String>> fieldErrors;

  bool get isUnauthorized => statusCode == 401;
  bool get isForbidden => statusCode == 403;
  bool get isRateLimited => statusCode == 429;
  bool get isValidationError => statusCode == 422;

  String? firstFieldError(String field) {
    final list = fieldErrors[field];
    if (list == null || list.isEmpty) {
      return null;
    }
    return list.first;
  }

  static ApiException fromDioException(DioException error) {
    final response = error.response;
    final statusCode = response?.statusCode;
    final data = response?.data;

    String message = AppStrings.genericError;
    final parsedFields = <String, List<String>>{};

    if (data is Map<String, dynamic>) {
      final rawMessage = data['message'];
      if (rawMessage is String && rawMessage.trim().isNotEmpty) {
        message = rawMessage.trim();
      }

      final rawErrors = data['errors'];
      if (rawErrors is Map) {
        for (final entry in rawErrors.entries) {
          final key = entry.key.toString();
          final value = entry.value;
          if (value is List) {
            parsedFields[key] = value.map((e) => e.toString()).toList();
          } else if (value != null) {
            parsedFields[key] = [value.toString()];
          }
        }
      }
    } else if (error.type == DioExceptionType.connectionTimeout ||
        error.type == DioExceptionType.receiveTimeout ||
        error.type == DioExceptionType.connectionError) {
      message = 'تعذر الاتصال بالخادم. تأكد من تشغيل الخدمة والشبكة.';
    }

    return ApiException(
      message: message,
      statusCode: statusCode,
      fieldErrors: parsedFields,
    );
  }

  @override
  String toString() => message;
}
