import '../../core/config/app_config.dart';

class PlatformStats {
  const PlatformStats({
    required this.publishedListingsCount,
    required this.installmentListingsCount,
    required this.installmentPlansCount,
    required this.districtsCount,
  });

  final int publishedListingsCount;
  final int installmentListingsCount;
  final int installmentPlansCount;
  final int districtsCount;

  factory PlatformStats.fromJson(Map<String, dynamic> json) {
    return PlatformStats(
      publishedListingsCount: (json['published_listings_count'] as num?)?.toInt() ?? 0,
      installmentListingsCount: (json['installment_listings_count'] as num?)?.toInt() ?? 0,
      installmentPlansCount: (json['installment_plans_count'] as num?)?.toInt() ?? 0,
      districtsCount: (json['districts_count'] as num?)?.toInt() ?? 0,
    );
  }
}

class PlatformConfig {
  const PlatformConfig({
    required this.whatsappNumber,
    required this.currency,
    required this.privacyNoticeVersion,
  });

  final String whatsappNumber;
  final String currency;
  final String privacyNoticeVersion;

  factory PlatformConfig.fromJson(Map<String, dynamic> json) {
    return PlatformConfig(
      whatsappNumber: json['whatsapp_number']?.toString() ?? '201000000000',
      currency: json['currency']?.toString() ?? 'EGP',
      privacyNoticeVersion: json['privacy_notice_version']?.toString() ?? 'v1',
    );
  }
}

class LocationItem {
  const LocationItem({
    required this.id,
    this.parentId,
    required this.type,
    required this.typeLabel,
    required this.nameAr,
    required this.slug,
  });

  final int id;
  final int? parentId;
  final String type;
  final String typeLabel;
  final String nameAr;
  final String slug;

  factory LocationItem.fromJson(Map<String, dynamic> json) {
    return LocationItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      parentId: (json['parent_id'] as num?)?.toInt(),
      type: json['type']?.toString() ?? '',
      typeLabel: json['type_label']?.toString() ?? '',
      nameAr: json['name_ar']?.toString() ?? '',
      slug: json['slug']?.toString() ?? '',
    );
  }
}

class SpotlightDistrict {
  const SpotlightDistrict({
    required this.id,
    required this.slug,
    required this.nameAr,
    required this.count,
    this.minPrice,
    this.imageUrl,
  });

  final int id;
  final String slug;
  final String nameAr;
  final int count;
  final String? minPrice;
  final String? imageUrl;

  factory SpotlightDistrict.fromJson(Map<String, dynamic> json) {
    return SpotlightDistrict(
      id: (json['id'] as num?)?.toInt() ?? 0,
      slug: json['slug']?.toString() ?? '',
      nameAr: json['name_ar']?.toString() ?? '',
      count: (json['count'] as num?)?.toInt() ?? 0,
      minPrice: json['min_price']?.toString(),
      imageUrl: AppConfig.resolveMediaUrl(json['image']?.toString()),
    );
  }
}

class PlatformOptions {
  const PlatformOptions({
    required this.categories,
    required this.finishingStatuses,
    required this.offerTypes,
    required this.rentPeriods,
    required this.ownerTypes,
    required this.contactChannels,
    required this.ownerRequestTypes,
    required this.customerStatuses,
    required this.inquiryStatuses,
    required this.interactionChannels,
    required this.viewingStatuses,
  });

  final Map<String, String> categories;
  final Map<String, String> finishingStatuses;
  final Map<String, String> offerTypes;
  final Map<String, String> rentPeriods;
  final Map<String, String> ownerTypes;
  final Map<String, String> contactChannels;
  final Map<String, String> ownerRequestTypes;
  final Map<String, String> customerStatuses;
  final Map<String, String> inquiryStatuses;
  final Map<String, String> interactionChannels;
  final Map<String, String> viewingStatuses;

  static Map<String, String> _toStringMap(dynamic raw) {
    if (raw is! Map) {
      return const {};
    }
    return raw.map((k, v) => MapEntry(k.toString(), v.toString()));
  }

  factory PlatformOptions.fromJson(Map<String, dynamic> json) {
    return PlatformOptions(
      categories: _toStringMap(json['categories']),
      finishingStatuses: _toStringMap(json['finishing_statuses']),
      offerTypes: _toStringMap(json['offer_types']),
      rentPeriods: _toStringMap(json['rent_periods']),
      ownerTypes: _toStringMap(json['owner_types']),
      contactChannels: _toStringMap(json['contact_channels']),
      ownerRequestTypes: _toStringMap(json['owner_request_types']),
      customerStatuses: _toStringMap(json['customer_statuses']),
      inquiryStatuses: _toStringMap(json['inquiry_statuses']),
      interactionChannels: _toStringMap(json['interaction_channels']),
      viewingStatuses: _toStringMap(json['viewing_statuses']),
    );
  }
}

class BootstrapData {
  const BootstrapData({
    required this.stats,
    required this.config,
    required this.locations,
    required this.spotlightDistricts,
    required this.options,
  });

  final PlatformStats stats;
  final PlatformConfig config;
  final List<LocationItem> locations;
  final List<SpotlightDistrict> spotlightDistricts;
  final PlatformOptions options;

  factory BootstrapData.fromJson(Map<String, dynamic> json) {
    final data = (json['data'] as Map<String, dynamic>?) ?? json;
    final rawLocations = (data['locations'] as List<dynamic>?) ?? const [];
    final rawDistricts = (data['spotlight_districts'] as List<dynamic>?) ?? const [];

    return BootstrapData(
      stats: PlatformStats.fromJson(
        (data['stats'] as Map<String, dynamic>?) ?? const {},
      ),
      config: PlatformConfig.fromJson(
        (data['config'] as Map<String, dynamic>?) ?? const {},
      ),
      locations: rawLocations
          .whereType<Map<String, dynamic>>()
          .map(LocationItem.fromJson)
          .toList(),
      spotlightDistricts: rawDistricts
          .whereType<Map<String, dynamic>>()
          .map(SpotlightDistrict.fromJson)
          .toList(),
      options: PlatformOptions.fromJson(
        (data['options'] as Map<String, dynamic>?) ?? const {},
      ),
    );
  }
}
