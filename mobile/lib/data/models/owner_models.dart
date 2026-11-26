class OwnerSubmissionResult {
  const OwnerSubmissionResult({
    required this.message,
    required this.trackingCode,
    this.propertyCode,
    required this.status,
  });

  final String message;
  final String trackingCode;
  final String? propertyCode;
  final String status;

  factory OwnerSubmissionResult.fromJson(Map<String, dynamic> json) {
    final data = (json['data'] as Map<String, dynamic>?) ?? const {};
    return OwnerSubmissionResult(
      message: json['message']?.toString() ?? '',
      trackingCode: data['tracking_code']?.toString() ?? '',
      propertyCode: data['property_code']?.toString(),
      status: data['status']?.toString() ?? '',
    );
  }
}

class OwnerTrackResult {
  const OwnerTrackResult({
    required this.trackingCode,
    required this.status,
    required this.statusLabel,
    required this.requestType,
    required this.requestTypeLabel,
    this.propertyCode,
    this.submittedAt,
    this.reviewedAt,
    this.reviewNotes,
  });

  final String trackingCode;
  final String status;
  final String statusLabel;
  final String requestType;
  final String requestTypeLabel;
  final String? propertyCode;
  final String? submittedAt;
  final String? reviewedAt;
  final String? reviewNotes;

  factory OwnerTrackResult.fromJson(Map<String, dynamic> json) {
    final data = (json['data'] as Map<String, dynamic>?) ?? json;
    return OwnerTrackResult(
      trackingCode: data['tracking_code']?.toString() ?? '',
      status: data['status']?.toString() ?? '',
      statusLabel: data['status_label']?.toString() ?? '',
      requestType: data['request_type']?.toString() ?? '',
      requestTypeLabel: data['request_type_label']?.toString() ?? '',
      propertyCode: data['property_code']?.toString(),
      submittedAt: data['submitted_at']?.toString(),
      reviewedAt: data['reviewed_at']?.toString(),
      reviewNotes: data['review_notes']?.toString(),
    );
  }
}

class OwnerPortalSession {
  const OwnerPortalSession({
    required this.token,
    required this.expiresAt,
    required this.ownerId,
    required this.ownerName,
    required this.maskedPhone,
  });

  final String token;
  final String expiresAt;
  final int ownerId;
  final String ownerName;
  final String maskedPhone;

  factory OwnerPortalSession.fromJson(Map<String, dynamic> json) {
    final owner = (json['owner'] as Map<String, dynamic>?) ?? const {};
    return OwnerPortalSession(
      token: json['token']?.toString() ?? '',
      expiresAt: json['expires_at']?.toString() ?? '',
      ownerId: (owner['id'] as num?)?.toInt() ?? 0,
      ownerName: owner['name']?.toString() ?? '',
      maskedPhone: owner['masked_phone']?.toString() ?? '',
    );
  }
}

class OwnerPortalListing {
  const OwnerPortalListing({
    required this.id,
    required this.offerType,
    required this.offerTypeLabel,
    required this.status,
    required this.statusLabel,
    required this.askingPrice,
    this.rentPeriod,
    required this.isPublic,
  });

  final int id;
  final String offerType;
  final String offerTypeLabel;
  final String status;
  final String statusLabel;
  final String askingPrice;
  final String? rentPeriod;
  final bool isPublic;

  factory OwnerPortalListing.fromJson(Map<String, dynamic> json) {
    return OwnerPortalListing(
      id: (json['id'] as num?)?.toInt() ?? 0,
      offerType: json['offer_type']?.toString() ?? '',
      offerTypeLabel: json['offer_type_label']?.toString() ?? '',
      status: json['status']?.toString() ?? '',
      statusLabel: json['status_label']?.toString() ?? '',
      askingPrice: json['asking_price']?.toString() ?? '0',
      rentPeriod: json['rent_period']?.toString(),
      isPublic: json['is_public'] == true,
    );
  }
}

class OwnerPortalProperty {
  const OwnerPortalProperty({
    required this.propertyId,
    required this.code,
    required this.titleAr,
    required this.locationNameAr,
    required this.categoryLabel,
    required this.reviewStatusLabel,
    required this.availabilityStatusLabel,
    required this.areaSqm,
    required this.viewingsCount,
    required this.inquiriesCount,
    required this.listings,
  });

  final int propertyId;
  final String code;
  final String titleAr;
  final String locationNameAr;
  final String categoryLabel;
  final String reviewStatusLabel;
  final String availabilityStatusLabel;
  final String areaSqm;
  final int viewingsCount;
  final int inquiriesCount;
  final List<OwnerPortalListing> listings;

  factory OwnerPortalProperty.fromJson(Map<String, dynamic> json) {
    final rawListings = (json['listings'] as List<dynamic>?) ?? const [];
    return OwnerPortalProperty(
      propertyId: (json['property_id'] as num?)?.toInt() ?? 0,
      code: json['code']?.toString() ?? '',
      titleAr: json['title_ar']?.toString() ?? '',
      locationNameAr: json['location_name_ar']?.toString() ?? '',
      categoryLabel: json['category_label']?.toString() ?? '',
      reviewStatusLabel: json['review_status_label']?.toString() ?? '',
      availabilityStatusLabel: json['availability_status_label']?.toString() ?? '',
      areaSqm: json['area_sqm']?.toString() ?? '0',
      viewingsCount: (json['viewings_count'] as num?)?.toInt() ?? 0,
      inquiriesCount: (json['inquiries_count'] as num?)?.toInt() ?? 0,
      listings: rawListings
          .whereType<Map<String, dynamic>>()
          .map(OwnerPortalListing.fromJson)
          .toList(),
    );
  }
}

class OwnerPortalRequestItem {
  const OwnerPortalRequestItem({
    required this.trackingCode,
    required this.requestTypeLabel,
    required this.statusLabel,
    this.propertyCode,
    this.reviewNotes,
  });

  final String trackingCode;
  final String requestTypeLabel;
  final String statusLabel;
  final String? propertyCode;
  final String? reviewNotes;

  factory OwnerPortalRequestItem.fromJson(Map<String, dynamic> json) {
    return OwnerPortalRequestItem(
      trackingCode: json['tracking_code']?.toString() ?? '',
      requestTypeLabel: json['request_type_label']?.toString() ?? '',
      statusLabel: json['status_label']?.toString() ?? '',
      propertyCode: json['property_code']?.toString(),
      reviewNotes: json['review_notes']?.toString(),
    );
  }
}

class OwnerPortalDashboard {
  const OwnerPortalDashboard({
    required this.ownerName,
    required this.maskedPhone,
    required this.totalProperties,
    required this.publishedListings,
    required this.totalViewings,
    required this.totalInquiries,
    required this.pendingRequests,
    required this.properties,
    required this.requests,
  });

  final String ownerName;
  final String maskedPhone;
  final int totalProperties;
  final int publishedListings;
  final int totalViewings;
  final int totalInquiries;
  final int pendingRequests;
  final List<OwnerPortalProperty> properties;
  final List<OwnerPortalRequestItem> requests;

  factory OwnerPortalDashboard.fromJson(Map<String, dynamic> json) {
    final data = (json['data'] as Map<String, dynamic>?) ?? json;
    final owner = (data['owner'] as Map<String, dynamic>?) ?? const {};
    final stats = (data['stats'] as Map<String, dynamic>?) ?? const {};
    final rawProps = (data['properties'] as List<dynamic>?) ?? const [];
    final rawReqs = (data['requests'] as List<dynamic>?) ?? const [];

    return OwnerPortalDashboard(
      ownerName: owner['name']?.toString() ?? '',
      maskedPhone: owner['masked_phone']?.toString() ?? '',
      totalProperties: (stats['total_properties'] as num?)?.toInt() ?? 0,
      publishedListings: (stats['published_listings'] as num?)?.toInt() ?? 0,
      totalViewings: (stats['total_viewings'] as num?)?.toInt() ?? 0,
      totalInquiries: (stats['total_inquiries'] as num?)?.toInt() ?? 0,
      pendingRequests: (stats['pending_requests'] as num?)?.toInt() ?? 0,
      properties: rawProps
          .whereType<Map<String, dynamic>>()
          .map(OwnerPortalProperty.fromJson)
          .toList(),
      requests: rawReqs
          .whereType<Map<String, dynamic>>()
          .map(OwnerPortalRequestItem.fromJson)
          .toList(),
    );
  }
}
