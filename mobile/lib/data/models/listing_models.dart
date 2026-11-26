import '../../core/config/app_config.dart';
import 'bootstrap_models.dart';

class MediaVariant {
  const MediaVariant({
    required this.id,
    required this.thumb,
    required this.card,
    required this.gallery,
  });

  final int id;
  final String thumb;
  final String card;
  final String gallery;

  factory MediaVariant.fromJson(Map<String, dynamic> json) {
    return MediaVariant(
      id: (json['id'] as num?)?.toInt() ?? 0,
      thumb: AppConfig.resolveMediaUrl(json['thumb']?.toString()) ?? '',
      card: AppConfig.resolveMediaUrl(json['card']?.toString()) ?? '',
      gallery: AppConfig.resolveMediaUrl(json['gallery']?.toString()) ?? '',
    );
  }
}

class ProjectSummary {
  const ProjectSummary({
    required this.id,
    required this.nameAr,
    this.developerName,
  });

  final int id;
  final String nameAr;
  final String? developerName;

  factory ProjectSummary.fromJson(Map<String, dynamic> json) {
    return ProjectSummary(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nameAr: json['name_ar']?.toString() ?? '',
      developerName: json['developer_name']?.toString(),
    );
  }
}

class InstallmentPlanModel {
  const InstallmentPlanModel({
    required this.id,
    required this.planNameAr,
    required this.isPrimary,
    required this.totalPrice,
    required this.downPayment,
    required this.remainingBalance,
    required this.installmentsCount,
    required this.installmentAmount,
    required this.frequency,
    required this.frequencyLabel,
    this.deliveryDate,
    this.extraFees,
    this.extraFeesNotes,
    this.developerOrSeller,
  });

  final int id;
  final String planNameAr;
  final bool isPrimary;
  final String totalPrice;
  final String downPayment;
  final String remainingBalance;
  final int installmentsCount;
  final String installmentAmount;
  final String frequency;
  final String frequencyLabel;
  final String? deliveryDate;
  final String? extraFees;
  final String? extraFeesNotes;
  final String? developerOrSeller;

  factory InstallmentPlanModel.fromJson(Map<String, dynamic> json) {
    return InstallmentPlanModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      planNameAr: json['plan_name_ar']?.toString() ?? '',
      isPrimary: json['is_primary'] == true,
      totalPrice: json['total_price']?.toString() ?? '0',
      downPayment: json['down_payment']?.toString() ?? '0',
      remainingBalance: json['remaining_balance']?.toString() ?? '0',
      installmentsCount: (json['installments_count'] as num?)?.toInt() ?? 0,
      installmentAmount: json['installment_amount']?.toString() ?? '0',
      frequency: json['frequency']?.toString() ?? '',
      frequencyLabel: json['frequency_label']?.toString() ?? '',
      deliveryDate: json['delivery_date']?.toString(),
      extraFees: json['extra_fees']?.toString(),
      extraFeesNotes: json['extra_fees_notes']?.toString(),
      developerOrSeller: json['developer_or_seller']?.toString(),
    );
  }
}

class PropertySummary {
  const PropertySummary({
    required this.id,
    required this.code,
    required this.slug,
    required this.titleAr,
    required this.category,
    required this.categoryLabel,
    required this.finishingStatus,
    required this.finishingStatusLabel,
    required this.availabilityStatus,
    required this.availabilityStatusLabel,
    required this.isReserved,
    required this.canRequestViewing,
    required this.areaSqm,
    this.roomsCount,
    this.bathroomsCount,
    this.floorNumber,
    this.totalFloors,
    this.lastVerifiedAt,
    required this.location,
    this.project,
    this.coverImage,
    required this.photosCount,
  });

  final int id;
  final String code;
  final String slug;
  final String titleAr;
  final String category;
  final String categoryLabel;
  final String finishingStatus;
  final String finishingStatusLabel;
  final String availabilityStatus;
  final String availabilityStatusLabel;
  final bool isReserved;
  final bool canRequestViewing;
  final String areaSqm;
  final int? roomsCount;
  final int? bathroomsCount;
  final int? floorNumber;
  final int? totalFloors;
  final String? lastVerifiedAt;
  final LocationItem location;
  final ProjectSummary? project;
  final MediaVariant? coverImage;
  final int photosCount;

  factory PropertySummary.fromJson(Map<String, dynamic> json) {
    final cover = json['cover_image'];
    final proj = json['project'];

    return PropertySummary(
      id: (json['id'] as num?)?.toInt() ?? 0,
      code: json['code']?.toString() ?? '',
      slug: json['slug']?.toString() ?? '',
      titleAr: json['title_ar']?.toString() ?? '',
      category: json['category']?.toString() ?? '',
      categoryLabel: json['category_label']?.toString() ?? '',
      finishingStatus: json['finishing_status']?.toString() ?? '',
      finishingStatusLabel: json['finishing_status_label']?.toString() ?? '',
      availabilityStatus: json['availability_status']?.toString() ?? '',
      availabilityStatusLabel: json['availability_status_label']?.toString() ?? '',
      isReserved: json['is_reserved'] == true,
      canRequestViewing: json['can_request_viewing'] == true,
      areaSqm: json['area_sqm']?.toString() ?? '0',
      roomsCount: (json['rooms_count'] as num?)?.toInt(),
      bathroomsCount: (json['bathrooms_count'] as num?)?.toInt(),
      floorNumber: (json['floor_number'] as num?)?.toInt(),
      totalFloors: (json['total_floors'] as num?)?.toInt(),
      lastVerifiedAt: json['last_verified_at']?.toString(),
      location: LocationItem.fromJson(
        (json['location'] as Map<String, dynamic>?) ?? const {},
      ),
      project: proj is Map<String, dynamic> ? ProjectSummary.fromJson(proj) : null,
      coverImage: cover is Map<String, dynamic> ? MediaVariant.fromJson(cover) : null,
      photosCount: (json['photos_count'] as num?)?.toInt() ?? 0,
    );
  }
}

class ListingSummary {
  const ListingSummary({
    required this.id,
    required this.offerType,
    required this.offerTypeLabel,
    required this.askingPrice,
    required this.currency,
    this.pricePerSqm,
    required this.acceptsCash,
    this.cashPrice,
    required this.acceptsInstallments,
    this.rentPeriod,
    this.rentPeriodLabel,
    required this.isNegotiable,
    required this.disclosesActiveTenancy,
    this.publishedAt,
    required this.property,
    this.primaryInstallmentPlan,
  });

  final int id;
  final String offerType;
  final String offerTypeLabel;
  final String askingPrice;
  final String currency;
  final String? pricePerSqm;
  final bool acceptsCash;
  final String? cashPrice;
  final bool acceptsInstallments;
  final String? rentPeriod;
  final String? rentPeriodLabel;
  final bool isNegotiable;
  final bool disclosesActiveTenancy;
  final String? publishedAt;
  final PropertySummary property;
  final InstallmentPlanModel? primaryInstallmentPlan;

  bool get isSale => offerType == 'sale';
  bool get isRent => offerType == 'rent';

  factory ListingSummary.fromJson(Map<String, dynamic> json) {
    final plan = json['primary_installment_plan'];
    return ListingSummary(
      id: (json['id'] as num?)?.toInt() ?? 0,
      offerType: json['offer_type']?.toString() ?? 'sale',
      offerTypeLabel: json['offer_type_label']?.toString() ?? '',
      askingPrice: json['asking_price']?.toString() ?? '0',
      currency: json['currency']?.toString() ?? 'EGP',
      pricePerSqm: json['price_per_sqm']?.toString(),
      acceptsCash: json['accepts_cash'] != false,
      cashPrice: json['cash_price']?.toString(),
      acceptsInstallments: json['accepts_installments'] == true,
      rentPeriod: json['rent_period']?.toString(),
      rentPeriodLabel: json['rent_period_label']?.toString(),
      isNegotiable: json['is_negotiable'] == true,
      disclosesActiveTenancy: json['discloses_active_tenancy'] == true,
      publishedAt: json['published_at']?.toString(),
      property: PropertySummary.fromJson(
        (json['property'] as Map<String, dynamic>?) ?? const {},
      ),
      primaryInstallmentPlan:
          plan is Map<String, dynamic> ? InstallmentPlanModel.fromJson(plan) : null,
    );
  }
}

class ListingDetail {
  const ListingDetail({
    required this.summary,
    this.descriptionAr,
    this.addressDetailsAr,
    this.tenancyDisclosureSummary,
    this.leaseEndDate,
    this.tenantVacatesOnSale,
    required this.gallery,
    required this.installmentPlans,
  });

  final ListingSummary summary;
  final String? descriptionAr;
  final String? addressDetailsAr;
  final String? tenancyDisclosureSummary;
  final String? leaseEndDate;
  final bool? tenantVacatesOnSale;
  final List<MediaVariant> gallery;
  final List<InstallmentPlanModel> installmentPlans;

  factory ListingDetail.fromJson(Map<String, dynamic> json) {
    final rawGallery = (json['gallery'] as List<dynamic>?) ?? const [];
    final rawPlans = (json['installment_plans'] as List<dynamic>?) ?? const [];

    return ListingDetail(
      summary: ListingSummary.fromJson(json),
      descriptionAr: json['description_ar']?.toString(),
      addressDetailsAr: json['address_details_ar']?.toString(),
      tenancyDisclosureSummary: json['tenancy_disclosure_summary']?.toString(),
      leaseEndDate: json['lease_end_date']?.toString(),
      tenantVacatesOnSale: json['tenant_vacates_on_sale'] as bool?,
      gallery: rawGallery
          .whereType<Map<String, dynamic>>()
          .map(MediaVariant.fromJson)
          .toList(),
      installmentPlans: rawPlans
          .whereType<Map<String, dynamic>>()
          .map(InstallmentPlanModel.fromJson)
          .toList(),
    );
  }
}

class ListingDetailResponse {
  const ListingDetailResponse({
    required this.detail,
    required this.similarListings,
  });

  final ListingDetail detail;
  final List<ListingSummary> similarListings;

  factory ListingDetailResponse.fromJson(Map<String, dynamic> json) {
    final rawSimilar = (json['similar_listings'] as List<dynamic>?) ?? const [];
    return ListingDetailResponse(
      detail: ListingDetail.fromJson(
        (json['data'] as Map<String, dynamic>?) ?? const {},
      ),
      similarListings: rawSimilar
          .whereType<Map<String, dynamic>>()
          .map(ListingSummary.fromJson)
          .toList(),
    );
  }
}

class PaginatedResponse<T> {
  const PaginatedResponse({
    required this.items,
    required this.currentPage,
    required this.lastPage,
    required this.total,
  });

  final List<T> items;
  final int currentPage;
  final int lastPage;
  final int total;

  bool get hasMore => currentPage < lastPage;

  factory PaginatedResponse.fromJson(
    Map<String, dynamic> json,
    T Function(Map<String, dynamic>) mapper,
  ) {
    final rawList = (json['data'] as List<dynamic>?) ?? const [];
    final meta = (json['meta'] as Map<String, dynamic>?) ?? const {};
    return PaginatedResponse(
      items: rawList.whereType<Map<String, dynamic>>().map(mapper).toList(),
      currentPage: (meta['current_page'] as num?)?.toInt() ?? 1,
      lastPage: (meta['last_page'] as num?)?.toInt() ?? 1,
      total: (meta['total'] as num?)?.toInt() ?? rawList.length,
    );
  }
}
