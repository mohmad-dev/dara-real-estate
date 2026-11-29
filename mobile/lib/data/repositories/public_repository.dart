import 'package:dio/dio.dart';
import 'package:image_picker/image_picker.dart';

import '../../core/network/api_client.dart';
import '../../core/network/api_exception.dart';
import '../models/bootstrap_models.dart';
import '../models/listing_models.dart';
import '../models/owner_models.dart';

class PublicRepository {
  const PublicRepository(this._client);

  final ApiClient _client;

  static String normalizeDigits(String input) {
    const arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    const persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    var out = input;
    for (var i = 0; i < 10; i++) {
      out = out.replaceAll(arabic[i], '$i').replaceAll(persian[i], '$i');
    }
    return out.replaceAll(',', '').replaceAll('٬', '').trim();
  }

  Future<BootstrapData> fetchBootstrap() async {
    final json = await _client.getMap('/bootstrap');
    return BootstrapData.fromJson(json);
  }

  Future<PaginatedResponse<ListingSummary>> fetchListings({
    String? section,
    String? offerType,
    bool installmentsOnly = false,
    String? q,
    int? locationId,
    String? category,
    String? finishingStatus,
    String? minPrice,
    String? maxPrice,
    String? minArea,
    String? maxArea,
    List<String>? codes,
    String sort = 'latest',
    int page = 1,
    int perPage = 12,
  }) async {
    final query = <String, dynamic>{
      'sort': sort,
      'page': page,
      'per_page': perPage,
    };

    if (section != null && section.isNotEmpty) query['section'] = section;
    if (offerType != null && offerType.isNotEmpty) {
      query['offer_type'] = offerType;
    }
    if (installmentsOnly) query['installments_only'] = 1;
    if (q != null && q.trim().isNotEmpty) query['q'] = q.trim();
    if (locationId != null) query['location_id'] = locationId;
    if (category != null && category.isNotEmpty) query['category'] = category;
    if (finishingStatus != null && finishingStatus.isNotEmpty) {
      query['finishing_status'] = finishingStatus;
    }
    if (minPrice != null && minPrice.trim().isNotEmpty) {
      query['min_price'] = minPrice.trim();
    }
    if (maxPrice != null && maxPrice.trim().isNotEmpty) {
      query['max_price'] = maxPrice.trim();
    }
    if (minArea != null && minArea.trim().isNotEmpty) {
      query['min_area'] = minArea.trim();
    }
    if (maxArea != null && maxArea.trim().isNotEmpty) {
      query['max_area'] = maxArea.trim();
    }
    if (codes != null && codes.isNotEmpty) {
      query['codes'] = codes.join(',');
    }

    final json = await _client.getMap('/listings', queryParameters: query);
    return PaginatedResponse.fromJson(json, ListingSummary.fromJson);
  }

  Future<ListingDetailResponse> fetchListingDetail(
    String code, {
    String? offerType,
  }) async {
    final query = <String, dynamic>{};
    if (offerType != null && offerType.isNotEmpty) {
      query['offer_type'] = offerType;
    }
    final json = await _client.getMap(
      '/listings/${Uri.encodeComponent(code)}',
      queryParameters: query.isEmpty ? null : query,
    );
    return ListingDetailResponse.fromJson(json);
  }

  Future<String> requestViewing({
    required String code,
    String? offerType,
    required String customerName,
    required String customerPhone,
    String? preferredDate,
    String preferredContactChannel = 'phone',
    String? message,
    required bool contactConsentGranted,
    bool marketingConsentGranted = false,
  }) async {
    final json = await _client.postMap(
      '/listings/${Uri.encodeComponent(code)}/viewings',
      data: {
        'offer_type': ?offerType,
        'customer_name': customerName,
        'customer_phone': customerPhone,
        if (preferredDate != null && preferredDate.isNotEmpty)
          'preferred_date': preferredDate,
        'preferred_contact_channel': preferredContactChannel,
        if (message != null && message.isNotEmpty) 'message': message,
        'contact_consent_granted': contactConsentGranted,
        'marketing_consent_granted': marketingConsentGranted,
      },
    );
    return json['message']?.toString() ?? '';
  }

  Future<String> submitCallbackInquiry({
    required String customerName,
    required String customerPhone,
    String preferredContactChannel = 'phone',
    String? message,
    required bool contactConsentGranted,
    bool marketingConsentGranted = false,
  }) async {
    final json = await _client.postMap(
      '/inquiries',
      data: {
        'customer_name': customerName,
        'customer_phone': customerPhone,
        'preferred_contact_channel': preferredContactChannel,
        if (message != null && message.isNotEmpty) 'message': message,
        'contact_consent_granted': contactConsentGranted,
        'marketing_consent_granted': marketingConsentGranted,
      },
    );
    return json['message']?.toString() ?? '';
  }

  Future<OwnerSubmissionResult> submitOwnerProperty({
    required String ownerName,
    required String ownerPhone,
    String? ownerSecondaryPhone,
    required String ownerType,
    required int locationId,
    required String category,
    required String finishingStatus,
    required String areaSqm,
    required String titleAr,
    String? descriptionAr,
    required String offerType,
    required String askingPrice,
    String? rentPeriod,
    bool acceptsInstallments = false,
    bool isNegotiable = false,
    required bool ownerConsentGranted,
    bool marketingConsentGranted = false,
    List<XFile> photos = const [],
  }) async {
    final photoFiles = <MultipartFile>[];
    for (final file in photos.take(6)) {
      final bytes = await file.readAsBytes();
      photoFiles.add(
        MultipartFile.fromBytes(
          bytes,
          filename: file.name.isNotEmpty ? file.name : 'photo.jpg',
        ),
      );
    }

    final formData = FormData.fromMap(
      {
        'owner_name': ownerName.trim(),
        'owner_phone': normalizeDigits(ownerPhone),
        if (ownerSecondaryPhone != null && ownerSecondaryPhone.trim().isNotEmpty)
          'owner_secondary_phone': normalizeDigits(ownerSecondaryPhone),
        'owner_type': ownerType,
        'location_id': locationId,
        'category': category,
        'finishing_status': finishingStatus,
        'area_sqm': normalizeDigits(areaSqm),
        'title_ar': titleAr.trim(),
        if (descriptionAr != null && descriptionAr.trim().isNotEmpty)
          'description_ar': descriptionAr.trim(),
        'offer_type': offerType,
        'asking_price': normalizeDigits(askingPrice),
        if (offerType == 'rent' && rentPeriod != null && rentPeriod.isNotEmpty)
          'rent_period': rentPeriod,
        'accepts_cash': '1',
        'accepts_installments': acceptsInstallments ? '1' : '0',
        'is_negotiable': isNegotiable ? '1' : '0',
        'owner_consent_granted': ownerConsentGranted ? '1' : '0',
        'marketing_consent_granted': marketingConsentGranted ? '1' : '0',
        if (photoFiles.isNotEmpty) 'photos': photoFiles,
      },
      ListFormat.multiCompatible,
    );

    final json = await _client.postMap('/owner-submissions', data: formData);
    return OwnerSubmissionResult.fromJson(json);
  }

  Future<OwnerSubmissionResult> submitOwnerChangeRequest({
    required String ownerPhone,
    required String propertyCode,
    required String requestType,
    String? offerType,
    String? newAskingPrice,
    String? notes,
  }) async {
    final json = await _client.postMap(
      '/owner-requests',
      data: {
        'owner_phone': ownerPhone,
        'property_code': propertyCode,
        'request_type': requestType,
        if (offerType != null && offerType.isNotEmpty) 'offer_type': offerType,
        if (newAskingPrice != null && newAskingPrice.isNotEmpty)
          'new_asking_price': newAskingPrice,
        if (notes != null && notes.isNotEmpty) 'notes': notes,
      },
    );
    return OwnerSubmissionResult.fromJson(json);
  }

  Future<OwnerTrackResult> trackOwnerRequest(String trackingCode) async {
    final json = await _client.getMap(
      '/owner-requests/${Uri.encodeComponent(trackingCode.trim().toUpperCase())}',
    );
    return OwnerTrackResult.fromJson(json);
  }

  Future<OwnerPortalSession> ownerPortalLogin({
    required String ownerPhone,
    required String referenceCode,
    String deviceName = 'flutter-mobile',
  }) async {
    final json = await _client.postMap(
      '/owner/portal/login',
      data: {
        'owner_phone': ownerPhone,
        'reference_code': referenceCode,
        'device_name': deviceName,
      },
    );
    final session = OwnerPortalSession.fromJson(json);
    if (session.token.isNotEmpty) {
      await _client.tokenStore.writeOwnerToken(session.token);
    }
    return session;
  }

  Future<OwnerPortalDashboard?> fetchOwnerPortalDashboard() async {
    final token = await _client.tokenStore.readOwnerToken();
    if (token == null || token.isEmpty) {
      return null;
    }

    try {
      final json = await _client.getMap(
        '/owner/portal/dashboard',
        headers: {'X-Owner-Token': token},
      );
      return OwnerPortalDashboard.fromJson(json);
    } on ApiException catch (e) {
      if (e.statusCode == 401) {
        await _client.tokenStore.deleteOwnerToken();
        return null;
      }
      rethrow;
    }
  }

  Future<OwnerSubmissionResult> submitOwnerPortalRequest({
    required String propertyCode,
    required String requestType,
    String? offerType,
    String? newAskingPrice,
    String? notes,
  }) async {
    final token = await _client.tokenStore.readOwnerToken();
    if (token == null || token.isEmpty) {
      throw ApiException(
        message: 'يرجى تسجيل الدخول لبوابة المالك أولاً.',
        statusCode: 401,
      );
    }

    final json = await _client.postMap(
      '/owner/portal/requests',
      headers: {'X-Owner-Token': token},
      data: {
        'property_code': propertyCode,
        'request_type': requestType,
        if (offerType != null && offerType.isNotEmpty) 'offer_type': offerType,
        if (newAskingPrice != null && newAskingPrice.isNotEmpty)
          'new_asking_price': newAskingPrice,
        if (notes != null && notes.isNotEmpty) 'notes': notes,
      },
    );
    return OwnerSubmissionResult.fromJson(json);
  }

  Future<void> ownerPortalLogout() async {
    final token = await _client.tokenStore.readOwnerToken();
    try {
      if (token != null && token.isNotEmpty) {
        await _client.postMap(
          '/owner/portal/logout',
          headers: {'X-Owner-Token': token},
        );
      }
    } finally {
      await _client.tokenStore.deleteOwnerToken();
    }
  }

  Future<MatchListingsResponse> matchListings({
    required String goal,
    int? maxBudget,
    int? locationId,
    int limit = 3,
  }) async {
    final json = await _client.getMap(
      '/listings/match',
      queryParameters: {
        'goal': goal,
        'max_budget': ?maxBudget,
        'location_id': ?locationId,
        'limit': limit,
      },
    );

    final rawList = (json['data'] as List<dynamic>? ?? const []);
    final meta = (json['meta'] as Map<String, dynamic>? ?? const {});

    return MatchListingsResponse(
      items: rawList
          .whereType<Map<String, dynamic>>()
          .map(MatchedListingItem.fromJson)
          .toList(),
      hasExactMatch: meta['has_exact_match'] == true,
      whatsappUrl: (meta['whatsapp_url'] ?? '').toString(),
    );
  }
}

class MatchedListingItem {
  const MatchedListingItem({
    required this.matchPercent,
    required this.isExact,
    required this.reasons,
    required this.listing,
  });

  factory MatchedListingItem.fromJson(Map<String, dynamic> json) {
    return MatchedListingItem(
      matchPercent: (json['match_percent'] as num?)?.toInt() ?? 75,
      isExact: json['is_exact'] == true,
      reasons: (json['reasons'] as List<dynamic>? ?? const [])
          .map((e) => e.toString())
          .toList(),
      listing: ListingSummary.fromJson(
        (json['listing'] as Map<String, dynamic>? ?? const {}),
      ),
    );
  }

  final int matchPercent;
  final bool isExact;
  final List<String> reasons;
  final ListingSummary listing;
}

class MatchListingsResponse {
  const MatchListingsResponse({
    required this.items,
    required this.hasExactMatch,
    required this.whatsappUrl,
  });

  final List<MatchedListingItem> items;
  final bool hasExactMatch;
  final String whatsappUrl;
}
