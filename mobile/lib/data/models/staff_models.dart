import 'listing_models.dart';

class StaffRole {
  const StaffRole({required this.name, required this.label});

  final String name;
  final String label;

  factory StaffRole.fromJson(Map<String, dynamic> json) {
    return StaffRole(
      name: json['name']?.toString() ?? '',
      label: json['label']?.toString() ?? '',
    );
  }
}

class StaffUser {
  const StaffUser({
    required this.id,
    required this.name,
    required this.email,
    required this.status,
    required this.statusLabel,
    required this.roles,
    required this.permissions,
    required this.unreadNotificationsCount,
  });

  final int id;
  final String name;
  final String email;
  final String status;
  final String statusLabel;
  final List<StaffRole> roles;
  final List<String> permissions;
  final int unreadNotificationsCount;

  bool hasPermission(String permission) => permissions.contains(permission);

  factory StaffUser.fromJson(Map<String, dynamic> json) {
    final data = (json['data'] as Map<String, dynamic>?) ?? json;
    final rawRoles = (data['roles'] as List<dynamic>?) ?? const [];
    final rawPermissions = (data['permissions'] as List<dynamic>?) ?? const [];

    return StaffUser(
      id: (data['id'] as num?)?.toInt() ?? 0,
      name: data['name']?.toString() ?? '',
      email: data['email']?.toString() ?? '',
      status: data['status']?.toString() ?? 'active',
      statusLabel: data['status_label']?.toString() ?? '',
      roles: rawRoles
          .whereType<Map<String, dynamic>>()
          .map(StaffRole.fromJson)
          .toList(),
      permissions: rawPermissions.map((e) => e.toString()).toList(),
      unreadNotificationsCount:
          (data['unread_notifications_count'] as num?)?.toInt() ?? 0,
    );
  }
}

class StaffCustomer {
  const StaffCustomer({
    required this.id,
    required this.name,
    required this.maskedPhone,
    required this.preferredContactChannelLabel,
    this.budgetMin,
    this.budgetMax,
    this.requirementsNotes,
    this.assignedAgentName,
    required this.sourceLabel,
    required this.status,
    required this.statusLabel,
    required this.canRevealPhone,
  });

  final int id;
  final String name;
  final String maskedPhone;
  final String preferredContactChannelLabel;
  final String? budgetMin;
  final String? budgetMax;
  final String? requirementsNotes;
  final String? assignedAgentName;
  final String sourceLabel;
  final String status;
  final String statusLabel;
  final bool canRevealPhone;

  factory StaffCustomer.fromJson(Map<String, dynamic> json) {
    final agent = json['assigned_agent'];
    return StaffCustomer(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: json['name']?.toString() ?? '',
      maskedPhone: json['masked_phone']?.toString() ?? '',
      preferredContactChannelLabel:
          json['preferred_contact_channel_label']?.toString() ?? '',
      budgetMin: json['budget_min']?.toString(),
      budgetMax: json['budget_max']?.toString(),
      requirementsNotes: json['requirements_notes']?.toString(),
      assignedAgentName: agent is Map ? agent['name']?.toString() : null,
      sourceLabel: json['source_label']?.toString() ?? '',
      status: json['status']?.toString() ?? '',
      statusLabel: json['status_label']?.toString() ?? '',
      canRevealPhone: json['can_reveal_phone'] == true,
    );
  }
}

class StaffInquiry {
  const StaffInquiry({
    required this.id,
    required this.inquiryType,
    required this.inquiryTypeLabel,
    required this.status,
    required this.statusLabel,
    this.preferredDate,
    this.message,
    this.closedReason,
    this.customerId,
    this.customerName,
    this.customerMaskedPhone,
    this.propertyId,
    this.propertyCode,
    this.propertyTitleAr,
    this.listingId,
    this.assignedAgentName,
  });

  final int id;
  final String inquiryType;
  final String inquiryTypeLabel;
  final String status;
  final String statusLabel;
  final String? preferredDate;
  final String? message;
  final String? closedReason;
  final int? customerId;
  final String? customerName;
  final String? customerMaskedPhone;
  final int? propertyId;
  final String? propertyCode;
  final String? propertyTitleAr;
  final int? listingId;
  final String? assignedAgentName;

  factory StaffInquiry.fromJson(Map<String, dynamic> json) {
    final customer = json['customer'];
    final prop = json['property'];
    final listing = json['listing'];
    final agent = json['assigned_agent'];

    return StaffInquiry(
      id: (json['id'] as num?)?.toInt() ?? 0,
      inquiryType: json['inquiry_type']?.toString() ?? '',
      inquiryTypeLabel: json['inquiry_type_label']?.toString() ?? '',
      status: json['status']?.toString() ?? '',
      statusLabel: json['status_label']?.toString() ?? '',
      preferredDate: json['preferred_date']?.toString(),
      message: json['message']?.toString(),
      closedReason: json['closed_reason']?.toString(),
      customerId: customer is Map ? (customer['id'] as num?)?.toInt() : null,
      customerName: customer is Map ? customer['name']?.toString() : null,
      customerMaskedPhone:
          customer is Map ? customer['masked_phone']?.toString() : null,
      propertyId: prop is Map ? (prop['id'] as num?)?.toInt() : null,
      propertyCode: prop is Map ? prop['code']?.toString() : null,
      propertyTitleAr: prop is Map ? prop['title_ar']?.toString() : null,
      listingId: listing is Map ? (listing['id'] as num?)?.toInt() : null,
      assignedAgentName: agent is Map ? agent['name']?.toString() : null,
    );
  }
}

class StaffViewing {
  const StaffViewing({
    required this.id,
    required this.status,
    required this.statusLabel,
    required this.scheduledAt,
    this.rescheduledFrom,
    this.customerFeedback,
    this.agentNotes,
    this.propertyCode,
    this.propertyTitleAr,
    this.locationNameAr,
    this.customerName,
    this.customerMaskedPhone,
    this.agentName,
  });

  final int id;
  final String status;
  final String statusLabel;
  final String scheduledAt;
  final String? rescheduledFrom;
  final String? customerFeedback;
  final String? agentNotes;
  final String? propertyCode;
  final String? propertyTitleAr;
  final String? locationNameAr;
  final String? customerName;
  final String? customerMaskedPhone;
  final String? agentName;

  factory StaffViewing.fromJson(Map<String, dynamic> json) {
    final prop = json['property'];
    final customer = json['customer'];
    final agent = json['agent'];

    return StaffViewing(
      id: (json['id'] as num?)?.toInt() ?? 0,
      status: json['status']?.toString() ?? '',
      statusLabel: json['status_label']?.toString() ?? '',
      scheduledAt: json['scheduled_at']?.toString() ?? '',
      rescheduledFrom: json['rescheduled_from']?.toString(),
      customerFeedback: json['customer_feedback']?.toString(),
      agentNotes: json['agent_notes']?.toString(),
      propertyCode: prop is Map ? prop['code']?.toString() : null,
      propertyTitleAr: prop is Map ? prop['title_ar']?.toString() : null,
      locationNameAr: prop is Map ? prop['location_name_ar']?.toString() : null,
      customerName: customer is Map ? customer['name']?.toString() : null,
      customerMaskedPhone:
          customer is Map ? customer['masked_phone']?.toString() : null,
      agentName: agent is Map ? agent['name']?.toString() : null,
    );
  }
}

class StaffNotification {
  const StaffNotification({
    required this.id,
    required this.title,
    this.body,
    this.readAt,
    this.createdAt,
  });

  final String id;
  final String title;
  final String? body;
  final String? readAt;
  final String? createdAt;

  bool get isUnread => readAt == null || readAt!.isEmpty;

  factory StaffNotification.fromJson(Map<String, dynamic> json) {
    return StaffNotification(
      id: json['id']?.toString() ?? '',
      title: json['title']?.toString() ?? '',
      body: json['body']?.toString(),
      readAt: json['read_at']?.toString(),
      createdAt: json['created_at']?.toString(),
    );
  }
}

class StaffMatchItem {
  const StaffMatchItem({
    required this.score,
    required this.matchedCriteria,
    required this.customerId,
    required this.customerName,
    required this.customerMaskedPhone,
    required this.listing,
  });

  final int score;
  final List<String> matchedCriteria;
  final int customerId;
  final String customerName;
  final String customerMaskedPhone;
  final ListingSummary listing;

  factory StaffMatchItem.fromJson(Map<String, dynamic> json) {
    final customer = (json['customer'] as Map<String, dynamic>?) ?? const {};
    final listingMap = (json['listing'] as Map<String, dynamic>?) ?? const {};
    final criteriaRaw = (json['matched_criteria'] as List<dynamic>?) ?? const [];

    return StaffMatchItem(
      score: (json['score'] as num?)?.toInt() ?? 0,
      matchedCriteria: criteriaRaw.map((e) => e.toString()).toList(),
      customerId: (customer['id'] as num?)?.toInt() ?? 0,
      customerName: customer['name']?.toString() ?? '',
      customerMaskedPhone: customer['masked_phone']?.toString() ?? '',
      listing: ListingSummary.fromJson(listingMap),
    );
  }
}
