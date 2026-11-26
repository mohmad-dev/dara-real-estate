import 'package:brokerage_mobile/core/network/token_storage.dart';
import 'package:brokerage_mobile/data/models/bootstrap_models.dart';
import 'package:brokerage_mobile/data/models/listing_models.dart';
import 'package:brokerage_mobile/data/models/owner_models.dart';
import 'package:brokerage_mobile/data/models/staff_models.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('parses BootstrapData cleanly from /api/v1/bootstrap envelope', () {
    final bootstrap = BootstrapData.fromJson({
      'data': {
        'stats': {
          'published_listings_count': 7,
          'installment_listings_count': 2,
          'installment_plans_count': 3,
          'districts_count': 24,
        },
        'config': {
          'whatsapp_number': '201000000000',
          'currency': 'EGP',
          'privacy_notice_version': 'v1',
        },
        'locations': [
          {
            'id': 1,
            'parent_id': null,
            'type': 'district',
            'type_label': 'حي',
            'name_ar': 'حي الزهور',
            'slug': 'hay-el-zohour',
          },
        ],
        'spotlight_districts': [
          {
            'id': 1,
            'slug': 'hay-el-zohour',
            'name_ar': 'حي الزهور',
            'count': 2,
            'min_price': '1650000.00',
            'image': 'http://localhost:8088/images/editorial/prop-zohour-apt.jpg',
          },
        ],
        'options': {
          'categories': {'apartment': 'شقة'},
          'finishing_statuses': {'super_lux': 'سوبر لوكس'},
          'offer_types': {'sale': 'بيع'},
          'rent_periods': {'monthly': 'شهري'},
          'owner_types': {'individual': 'مالك فردي'},
          'contact_channels': {'phone': 'اتصال'},
          'owner_request_types': {'price_change': 'تعديل السعر'},
          'customer_statuses': {'new': 'جديد'},
          'inquiry_statuses': {'new': 'جديد'},
          'interaction_channels': {'call': 'مكالمة'},
          'viewing_statuses': {'scheduled': 'مجدولة'},
        },
      },
    });

    expect(bootstrap.stats.publishedListingsCount, 7);
    expect(bootstrap.locations.single.nameAr, 'حي الزهور');
    expect(bootstrap.spotlightDistricts.single.count, 2);
    expect(bootstrap.options.categories['apartment'], 'شقة');
  });

  test('parses ListingDetailResponse and StaffUser safely', () {
    final detailResponse = ListingDetailResponse.fromJson({
      'data': {
        'id': 10,
        'offer_type': 'sale',
        'offer_type_label': 'بيع',
        'asking_price': '2250000.00',
        'currency': 'EGP',
        'price_per_sqm': '13636.36',
        'accepts_cash': true,
        'accepts_installments': false,
        'is_negotiable': true,
        'discloses_active_tenancy': false,
        'property': {
          'id': 1,
          'code': 'BS-000001',
          'slug': 'apt-165',
          'title_ar': 'شقة 165 متر سوبر لوكس',
          'category': 'apartment',
          'category_label': 'شقة',
          'finishing_status': 'super_lux',
          'finishing_status_label': 'سوبر لوكس',
          'availability_status': 'available',
          'availability_status_label': 'متاح',
          'is_reserved': false,
          'can_request_viewing': true,
          'area_sqm': '165.00',
          'rooms_count': 3,
          'bathrooms_count': 2,
          'location': {
            'id': 1,
            'type': 'district',
            'type_label': 'حي',
            'name_ar': 'حي الزهور',
            'slug': 'hay-el-zohour',
          },
          'photos_count': 3,
        },
        'gallery': [],
        'installment_plans': [],
      },
      'similar_listings': [],
    });

    expect(detailResponse.detail.summary.property.code, 'BS-000001');
    expect(detailResponse.detail.summary.property.canRequestViewing, isTrue);

    final user = StaffUser.fromJson({
      'id': 2,
      'name': 'وكيل مبيعات',
      'email': 'agent@brokerage.test',
      'status': 'active',
      'status_label': 'نشط',
      'roles': [
        {'name': 'agent', 'label': 'موظف مبيعات'},
      ],
      'permissions': ['customers.view_any'],
      'unread_notifications_count': 3,
    });

    expect(user.unreadNotificationsCount, 3);
    expect(user.hasPermission('customers.view_any'), isTrue);
    expect(user.hasPermission('customers.reveal_phone'), isFalse);
  });

  test('parses StaffMatchItem, OwnerPortalDashboard, and InMemoryTokenStore owner token', () async {
    final match = StaffMatchItem.fromJson({
      'score': 85,
      'matched_criteria': ['location', 'budget'],
      'customer': {
        'id': 5,
        'name': 'عميل مهتم',
        'masked_phone': '010****1234',
      },
      'listing': {
        'id': 12,
        'offer_type': 'sale',
        'offer_type_label': 'بيع',
        'asking_price': '2100000.00',
        'currency': 'EGP',
        'property': {
          'id': 3,
          'code': 'BS-000003',
          'slug': 'apt-3',
          'title_ar': 'شقة بشرق النيل',
          'category': 'apartment',
          'category_label': 'شقة',
          'finishing_status': 'super_lux',
          'finishing_status_label': 'سوبر لوكس',
          'availability_status': 'available',
          'availability_status_label': 'متاح',
          'is_reserved': false,
          'can_request_viewing': true,
          'area_sqm': '140.00',
          'location': {
            'id': 2,
            'type': 'district',
            'type_label': 'حي',
            'name_ar': 'شرق النيل',
            'slug': 'east-nile',
          },
          'photos_count': 2,
        },
      },
    });

    expect(match.score, 85);
    expect(match.matchedCriteria, ['location', 'budget']);
    expect(match.listing.property.code, 'BS-000003');

    final dashboard = OwnerPortalDashboard.fromJson({
      'data': {
        'owner': {
          'id': 1,
          'name': 'أحمد المالك',
          'masked_phone': '010****5678',
        },
        'stats': {
          'total_properties': 1,
          'published_listings': 1,
          'total_viewings': 4,
          'total_inquiries': 7,
          'pending_requests': 1,
        },
        'properties': [
          {
            'property_id': 9,
            'code': 'BS-000009',
            'title_ar': 'فيلا متميزة',
            'location_name_ar': 'بني سويف الجديدة',
            'category_label': 'فيلا',
            'review_status_label': 'معتمد',
            'availability_status_label': 'متاح',
            'area_sqm': '300.00',
            'viewings_count': 4,
            'inquiries_count': 7,
            'listings': [],
          },
        ],
        'requests': [],
      },
    });

    expect(dashboard.totalViewings, 4);
    expect(dashboard.properties.single.code, 'BS-000009');

    final store = InMemoryTokenStore();
    expect(await store.readOwnerToken(), isNull);
    await store.writeOwnerToken('owner-secret');
    expect(await store.readOwnerToken(), 'owner-secret');
    await store.deleteOwnerToken();
    expect(await store.readOwnerToken(), isNull);
  });
}
