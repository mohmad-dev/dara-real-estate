import '../../core/network/api_client.dart';
import '../models/listing_models.dart';
import '../models/staff_models.dart';

class StaffRepository {
  const StaffRepository(this._client);

  final ApiClient _client;

  Future<StaffUser> login({
    required String email,
    required String password,
    String deviceName = 'flutter-mobile',
  }) async {
    final json = await _client.postMap(
      '/auth/login',
      data: {
        'email': email,
        'password': password,
        'device_name': deviceName,
      },
    );

    final token = json['token']?.toString() ?? '';
    if (token.isNotEmpty) {
      await _client.tokenStore.writeToken(token);
    }

    return StaffUser.fromJson(
      (json['user'] as Map<String, dynamic>?) ?? const {},
    );
  }

  Future<void> logout() async {
    try {
      await _client.postMap('/auth/logout');
    } finally {
      await _client.tokenStore.deleteToken();
    }
  }

  Future<StaffUser> me() async {
    final json = await _client.getMap('/auth/me');
    return StaffUser.fromJson(json);
  }

  Future<PaginatedResponse<StaffCustomer>> fetchCustomers({
    String? status,
    String? q,
    int page = 1,
  }) async {
    final query = <String, dynamic>{'page': page};
    if (status != null && status.isNotEmpty) query['status'] = status;
    if (q != null && q.trim().isNotEmpty) query['q'] = q.trim();

    final json = await _client.getMap('/staff/customers', queryParameters: query);
    return PaginatedResponse.fromJson(json, StaffCustomer.fromJson);
  }

  Future<String> revealCustomerPhone({
    required int customerId,
    required String reason,
  }) async {
    final json = await _client.postMap(
      '/staff/customers/$customerId/reveal-phone',
      data: {'reason': reason},
    );
    final data = (json['data'] as Map<String, dynamic>?) ?? const {};
    return data['phone']?.toString() ?? '';
  }

  Future<String> logInteraction({
    required int customerId,
    required String channel,
    required String summary,
    String? nextFollowUpAt,
  }) async {
    final json = await _client.postMap(
      '/staff/customers/$customerId/interactions',
      data: {
        'channel': channel,
        'summary': summary,
        if (nextFollowUpAt != null && nextFollowUpAt.isNotEmpty)
          'next_follow_up_at': nextFollowUpAt,
      },
    );
    return json['message']?.toString() ?? '';
  }

  Future<PaginatedResponse<StaffInquiry>> fetchInquiries({
    String? status,
    int page = 1,
  }) async {
    final query = <String, dynamic>{'page': page};
    if (status != null && status.isNotEmpty) query['status'] = status;

    final json = await _client.getMap('/staff/inquiries', queryParameters: query);
    return PaginatedResponse.fromJson(json, StaffInquiry.fromJson);
  }

  Future<StaffInquiry> updateInquiryStatus({
    required int inquiryId,
    required String status,
    String? closedReason,
  }) async {
    final json = await _client.patchMap(
      '/staff/inquiries/$inquiryId/status',
      data: {
        'status': status,
        if (closedReason != null && closedReason.isNotEmpty)
          'closed_reason': closedReason,
      },
    );
    return StaffInquiry.fromJson(
      (json['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  Future<PaginatedResponse<StaffViewing>> fetchViewings({
    String? status,
    bool upcoming = false,
    int page = 1,
  }) async {
    final query = <String, dynamic>{
      'page': page,
      if (upcoming) 'upcoming': 1,
      if (status != null && status.isNotEmpty) 'status': status,
    };

    final json = await _client.getMap('/staff/viewings', queryParameters: query);
    return PaginatedResponse.fromJson(json, StaffViewing.fromJson);
  }

  Future<StaffViewing> scheduleViewing({
    required int propertyId,
    required int customerId,
    required String scheduledAt,
    int? listingId,
    int? inquiryId,
    String? agentNotes,
  }) async {
    final json = await _client.postMap(
      '/staff/viewings',
      data: {
        'property_id': propertyId,
        'customer_id': customerId,
        'scheduled_at': scheduledAt,
        'listing_id': ?listingId,
        'inquiry_id': ?inquiryId,
        if (agentNotes != null && agentNotes.isNotEmpty)
          'agent_notes': agentNotes,
      },
    );
    return StaffViewing.fromJson(
      (json['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  Future<StaffViewing> updateViewingStatus({
    required int viewingId,
    required String status,
    String? customerFeedback,
    String? agentNotes,
  }) async {
    final json = await _client.patchMap(
      '/staff/viewings/$viewingId/status',
      data: {
        'status': status,
        if (customerFeedback != null && customerFeedback.isNotEmpty)
          'customer_feedback': customerFeedback,
        if (agentNotes != null && agentNotes.isNotEmpty)
          'agent_notes': agentNotes,
      },
    );
    return StaffViewing.fromJson(
      (json['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  Future<StaffViewing> rescheduleViewing({
    required int viewingId,
    required String scheduledAt,
    String? agentNotes,
  }) async {
    final json = await _client.patchMap(
      '/staff/viewings/$viewingId/reschedule',
      data: {
        'scheduled_at': scheduledAt,
        if (agentNotes != null && agentNotes.isNotEmpty)
          'agent_notes': agentNotes,
      },
    );
    return StaffViewing.fromJson(
      (json['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  Future<PaginatedResponse<StaffNotification>> fetchNotifications({
    int page = 1,
  }) async {
    final json = await _client.getMap(
      '/staff/notifications',
      queryParameters: {'page': page},
    );
    return PaginatedResponse.fromJson(json, StaffNotification.fromJson);
  }

  Future<StaffNotification> markNotificationRead(String id) async {
    final json = await _client.postMap('/staff/notifications/$id/read');
    return StaffNotification.fromJson(
      (json['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  Future<List<StaffMatchItem>> fetchMatches({int limit = 30}) async {
    final json = await _client.getMap(
      '/staff/matches',
      queryParameters: {'limit': limit},
    );
    final raw = (json['data'] as List<dynamic>?) ?? const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(StaffMatchItem.fromJson)
        .toList();
  }

  Future<void> registerDeviceToken({
    required String platform,
    required String token,
    String? deviceName,
  }) async {
    await _client.postMap(
      '/staff/device-tokens',
      data: {
        'platform': platform,
        'token': token,
        if (deviceName != null && deviceName.isNotEmpty)
          'device_name': deviceName,
      },
    );
  }
}
