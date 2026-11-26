<?php

use Database\Seeders\BeniSuefLocationsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

function seedBasePropertyFixture(string $codeSuffix = '000001'): array
{
    $now = now();

    $userId = (int) DB::table('users')->insertGetId([
        'name' => 'Staff User '.$codeSuffix,
        'email' => "staff_{$codeSuffix}@example.com",
        'password' => bcrypt('password'),
        'status' => 'active',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $locationId = (int) DB::table('locations')->insertGetId([
        'parent_id' => null,
        'type' => 'governorate',
        'name_ar' => 'بني سويف '.$codeSuffix,
        'name_normalized' => 'بني سويف '.$codeSuffix,
        'slug' => 'beni-suef-'.$codeSuffix,
        'is_active' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $ownerId = (int) DB::table('owners')->insertGetId([
        'name' => 'Owner '.$codeSuffix,
        'phone_encrypted' => 'encrypted-phone',
        'phone_hash' => hash('sha256', 'owner-'.$codeSuffix),
        'owner_type' => 'individual',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $customerId = (int) DB::table('customers')->insertGetId([
        'name' => 'Customer '.$codeSuffix,
        'phone_encrypted' => 'encrypted-customer',
        'phone_hash' => hash('sha256', 'customer-'.$codeSuffix),
        'preferred_contact_channel' => 'phone',
        'source' => 'website_viewing',
        'status' => 'new',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $propertyId = (int) DB::table('properties')->insertGetId([
        'code' => 'BS-'.$codeSuffix,
        'slug' => 'apartment-'.$codeSuffix,
        'source_type' => 'direct_owner',
        'owner_id' => $ownerId,
        'assigned_agent_id' => $userId,
        'location_id' => $locationId,
        'category' => 'apartment',
        'area_sqm' => 140.00,
        'finishing_status' => 'finished',
        'title_ar' => 'شقة اختبار '.$codeSuffix,
        'review_status' => 'approved',
        'availability_status' => 'available',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    return compact('userId', 'locationId', 'ownerId', 'customerId', 'propertyId');
}

function expectPgConstraintViolation(callable $callback): void
{
    expect(fn () => DB::transaction($callback))->toThrow(QueryException::class);
}

it('runs on PostgreSQL 18.7 with pg_trgm extension enabled', function (): void {
    $version = DB::selectOne('SELECT version() AS version')->version;
    $ext = DB::selectOne("SELECT extname FROM pg_extension WHERE extname = 'pg_trgm'");

    expect($version)->toContain('PostgreSQL 18.7')
        ->and($ext?->extname)->toBe('pg_trgm');
});

it('enforces one published active listing per property and offer_type while keeping historical rows', function (): void {
    $fixture = seedBasePropertyFixture('100001');
    $now = now();

    // Closed historical sale listing is permitted alongside a published sale listing.
    DB::table('listings')->insert([
        'property_id' => $fixture['propertyId'],
        'offer_type' => 'sale',
        'asking_price' => 1500000.00,
        'accepts_cash' => true,
        'review_status' => 'approved',
        'publication_status' => 'closed',
        'closed_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('listings')->insert([
        'property_id' => $fixture['propertyId'],
        'offer_type' => 'sale',
        'asking_price' => 1600000.00,
        'accepts_cash' => true,
        'review_status' => 'approved',
        'publication_status' => 'published',
        'published_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    // A published rent listing on the same property is allowed concurrently.
    DB::table('listings')->insert([
        'property_id' => $fixture['propertyId'],
        'offer_type' => 'rent',
        'asking_price' => 8000.00,
        'accepts_cash' => true,
        'accepts_installments' => false,
        'rent_period' => 'monthly',
        'review_status' => 'approved',
        'publication_status' => 'published',
        'published_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    expectPgConstraintViolation(fn () => DB::table('listings')->insert([
        'property_id' => $fixture['propertyId'],
        'offer_type' => 'sale',
        'asking_price' => 1700000.00,
        'accepts_cash' => true,
        'review_status' => 'approved',
        'publication_status' => 'published',
        'published_at' => $now,
        'created_at' => $now,
        'updated_at' => $now,
    ]));
});

it('rejects invalid offer_types, invalid payment combinations, and missing tenancy disclosures', function (): void {
    $fixture = seedBasePropertyFixture('100002');
    $now = now();

    expectPgConstraintViolation(fn () => DB::table('listings')->insert([
        'property_id' => $fixture['propertyId'],
        'offer_type' => 'installment',
        'asking_price' => 1200000.00,
        'accepts_installments' => true,
        'created_at' => $now,
        'updated_at' => $now,
    ]));

    expectPgConstraintViolation(fn () => DB::table('listings')->insert([
        'property_id' => $fixture['propertyId'],
        'offer_type' => 'sale',
        'asking_price' => 1200000.00,
        'accepts_cash' => false,
        'accepts_installments' => false,
        'created_at' => $now,
        'updated_at' => $now,
    ]));

    expectPgConstraintViolation(fn () => DB::table('listings')->insert([
        'property_id' => $fixture['propertyId'],
        'offer_type' => 'sale',
        'asking_price' => 1200000.00,
        'accepts_cash' => true,
        'discloses_active_tenancy' => true,
        'tenancy_disclosure_summary' => null,
        'created_at' => $now,
        'updated_at' => $now,
    ]));
});

it('attaches multiple installment plans only to sale listings and enforces primary plan & amounts', function (): void {
    $fixture = seedBasePropertyFixture('100003');
    $now = now();

    $saleListingId = (int) DB::table('listings')->insertGetId([
        'property_id' => $fixture['propertyId'],
        'offer_type' => 'sale',
        'asking_price' => 2000000.00,
        'accepts_cash' => true,
        'cash_price' => 1850000.00,
        'accepts_installments' => true,
        'review_status' => 'approved',
        'publication_status' => 'published',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $rentListingId = (int) DB::table('listings')->insertGetId([
        'property_id' => $fixture['propertyId'],
        'offer_type' => 'rent',
        'asking_price' => 9000.00,
        'accepts_cash' => true,
        'accepts_installments' => false,
        'rent_period' => 'monthly',
        'review_status' => 'approved',
        'publication_status' => 'published',
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    // Attaching an installment plan to a rent listing fails at the DB level.
    expectPgConstraintViolation(fn () => DB::table('installment_plans')->insert([
        'listing_id' => $rentListingId,
        'listing_offer_type' => 'sale',
        'plan_name_ar' => 'خطة غير مسموحة',
        'is_primary' => true,
        'is_active' => true,
        'total_price' => 2000000.00,
        'down_payment' => 500000.00,
        'remaining_balance' => 1500000.00,
        'installments_count' => 30,
        'installment_amount' => 50000.00,
        'frequency' => 'monthly',
        'developer_or_seller' => 'Owner',
        'created_at' => $now,
        'updated_at' => $now,
    ]));

    // Two installment plans on one sale listing are allowed (one primary, one secondary).
    DB::table('installment_plans')->insert([
        [
            'listing_id' => $saleListingId,
            'listing_offer_type' => 'sale',
            'plan_name_ar' => 'خطة 3 سنوات',
            'is_primary' => true,
            'is_active' => true,
            'total_price' => 2000000.00,
            'down_payment' => 500000.00,
            'remaining_balance' => 1500000.00,
            'installments_count' => 36,
            'installment_amount' => 41666.67,
            'frequency' => 'monthly',
            'developer_or_seller' => 'Owner',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'listing_id' => $saleListingId,
            'listing_offer_type' => 'sale',
            'plan_name_ar' => 'خطة 5 سنوات',
            'is_primary' => false,
            'is_active' => true,
            'total_price' => 2300000.00,
            'down_payment' => 500000.00,
            'remaining_balance' => 1800000.00,
            'installments_count' => 20,
            'installment_amount' => 90000.00,
            'frequency' => 'quarterly',
            'developer_or_seller' => 'Owner',
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);

    // Second primary active plan on the same listing violates partial unique index.
    expectPgConstraintViolation(fn () => DB::table('installment_plans')->insert([
        'listing_id' => $saleListingId,
        'listing_offer_type' => 'sale',
        'plan_name_ar' => 'خطة رئيسية ثانية',
        'is_primary' => true,
        'is_active' => true,
        'total_price' => 2100000.00,
        'down_payment' => 500000.00,
        'remaining_balance' => 1600000.00,
        'installments_count' => 24,
        'installment_amount' => 66666.67,
        'frequency' => 'monthly',
        'developer_or_seller' => 'Owner',
        'created_at' => $now,
        'updated_at' => $now,
    ]));

    // Mismatched remaining_balance fails CHECK constraint.
    expectPgConstraintViolation(fn () => DB::table('installment_plans')->insert([
        'listing_id' => $saleListingId,
        'listing_offer_type' => 'sale',
        'plan_name_ar' => 'حساب غير صحيح',
        'is_primary' => false,
        'is_active' => true,
        'total_price' => 2000000.00,
        'down_payment' => 500000.00,
        'remaining_balance' => 1400000.00,
        'installments_count' => 24,
        'installment_amount' => 58333.33,
        'frequency' => 'monthly',
        'developer_or_seller' => 'Owner',
        'created_at' => $now,
        'updated_at' => $now,
    ]));
});

it('enforces single active reservation per property, expiration check, and ledger balance checks', function (): void {
    $fixture = seedBasePropertyFixture('100004');
    $now = now();

    // Historical expired reservation does not block a new active reservation.
    DB::table('reservations')->insert([
        'property_id' => $fixture['propertyId'],
        'customer_id' => $fixture['customerId'],
        'created_by_user_id' => $fixture['userId'],
        'deposit_amount' => 10000.00,
        'status' => 'expired',
        'reason' => 'حجز تجريبي منتهي',
        'expires_at' => $now->copy()->addDays(2),
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('reservations')->insert([
        'property_id' => $fixture['propertyId'],
        'customer_id' => $fixture['customerId'],
        'created_by_user_id' => $fixture['userId'],
        'deposit_amount' => 25000.00,
        'status' => 'active',
        'reason' => 'حجز جاد للمعاينة النهائية والتعاقد',
        'expires_at' => $now->copy()->addDays(3),
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    expectPgConstraintViolation(fn () => DB::table('reservations')->insert([
        'property_id' => $fixture['propertyId'],
        'customer_id' => $fixture['customerId'],
        'created_by_user_id' => $fixture['userId'],
        'deposit_amount' => 30000.00,
        'status' => 'active',
        'reason' => 'حجز ثان مكرر',
        'expires_at' => $now->copy()->addDays(5),
        'created_at' => $now,
        'updated_at' => $now,
    ]));

    expectPgConstraintViolation(fn () => DB::table('ledger_entries')->insert([
        'property_id' => $fixture['propertyId'],
        'entry_type' => 'commission_receivable',
        'direction' => 'inflow',
        'description' => 'عمولة غير متوازنة',
        'total_amount' => 50000.00,
        'paid_amount' => 60000.00,
        'outstanding_amount' => 0.00,
        'status' => 'paid',
        'created_at' => $now,
        'updated_at' => $now,
    ]));
});

it('seeds Beni Suef locations idempotently across repeated runs', function (): void {
    $this->seed(BeniSuefLocationsSeeder::class);
    $firstCount = DB::table('locations')->count();

    $this->seed(BeniSuefLocationsSeeder::class);
    $secondCount = DB::table('locations')->count();

    $governorate = DB::table('locations')->where('slug', 'beni-suef')->first();
    $citiesCount = DB::table('locations')->where('parent_id', $governorate->id)->count();

    expect($firstCount)->toBeGreaterThan(20)
        ->and($secondCount)->toBe($firstCount)
        ->and($governorate->type)->toBe('governorate')
        ->and($citiesCount)->toBe(8);
});
