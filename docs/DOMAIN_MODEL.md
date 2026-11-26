# Domain Model & Data Architecture

## 1. Approved Domain Decisions (PostgreSQL 18.7)

1. **Database Engine — PostgreSQL 18.7 (Pinned 18.x Security Patch):**
   - Use **PostgreSQL 18.7** (released November 12, 2026) and track the latest 18.x security patch (`postgres:18.7` in Sail with PG18 volume mount `/var/lib/postgresql`).
   - Leverage native `timestamptz`, `jsonb`, `numeric(14,2)`, `pg_trgm` GIN trigram indexes, partial unique indexes, explicit `CHECK` constraints, and explicit indexes on every foreign key.

2. **Reserved Properties & Audit Lifecycle:**
   - Published listings on a `reserved` property remain **publicly visible** with a clear `"Reserved"` (`محجوز`) badge.
   - New viewing requests (public) and viewing bookings (staff) are **disabled server-side** while `availability_status` is `reserved` or `pending_verification`.
   - Every `Reservation` requires `expires_at` (`timestamptz NOT NULL`), `status` (`active`, `converted`, `expired`, `cancelled`), `reason` (`text NOT NULL`), optional `release_reason`, and an append-only **`reservation_histories`** audit table (in addition to `spatie/laravel-activitylog`).
   - **Post-Release Verification Rule:** When a reservation expires or is cancelled, `property.availability_status` transitions **`reserved -> pending_verification`** (NOT directly to `available`), sets `verification_due_at = NOW()`, and notifies the assigned staff member. Only `VerifyPropertyAvailabilityAction` (creating a `property_verifications` record) may transition `pending_verification -> available` (or `sold`/`rented`).

3. **Rented Properties & Tenancy Disclosure:**
   - Completing a rental deal transitions `property.availability_status -> 'rented'` and transitions the active `rent` listing's `publication_status -> 'closed'` (`closed_at`, `closed_reason = 'rental_completed'`).
   - A `rented` property may retain an active published **`sale`** listing **only if**:
     - `property.owner_authorizes_sale_while_rented = true`, AND
     - `listing.discloses_active_tenancy = true` with complete tenancy disclosure (`lease_end_date`, `current_monthly_rent`, `tenant_vacates_on_sale`, `lease_terms_summary` on `properties` + `tenancy_disclosure_summary` on `listings`).
   - Otherwise, any existing active `sale` listing is transitioned to `hidden` (`hidden_reason = 'property_rented_without_sale_authorization'`) until authorized and disclosed.
   - `Property.availability_status` and `Listing.publication_status` remain strictly separate dimensions.

4. **Listing Uniqueness & Payment Plans (`sale` vs `rent` Only):**
   - `OfferType` has **strictly two values:** `sale` and `rent`. **Installment is NOT an `offer_type`.**
   - Installment is a payment method/plan inside a **`sale`** listing (`listings` `1:N` `installment_plans`).
   - A `sale` listing may offer cash (`accepts_cash = true`, `cash_price`), one or more installment plans (`accepts_installments = true`, `installment_plans`), or both. Public `/installment` views filter published `sale` listings where `accepts_installments = true` and at least one `installment_plans.is_active = true` exists.
   - **DB-Level Enforcement:**
     - Partial unique index `listings_one_published_per_property_offer_type` on `listings (property_id, offer_type) WHERE publication_status = 'published' AND deleted_at IS NULL`.
     - Historical and archived listings are retained via `PublicationStatus` (`draft`, `published`, `hidden`, `closed`, `archived`, `removed`).
     - Composite foreign key `(listing_id, listing_offer_type)` referencing `listings(id, offer_type)` with `CHECK (listing_offer_type = 'sale')` enforces at the database level that installment plans can attach **only** to `sale` listings.
     - Partial unique index `installment_plans_one_primary_per_listing` on `installment_plans (listing_id) WHERE is_primary = true AND is_active = true`.

5. **Property Verification (30-Day Interval + History):**
   - Default verification interval is **30 days** (`config('brokerage.verification_interval_days', 30)`).
   - Separate timestamps on `properties`: `updated_at` (row edit), `last_verified_at` (last confirmed availability/price check), and `verification_due_at` (next due timestamp, indexed), plus `verified_by_user_id` and `verification_notified_at`.
   - Dedicated append-only **`property_verifications`** table records every verification (`verified_by_user_id`, `trigger_type`, `previous_availability_status`, `resulting_availability_status`, `verification_method`, `notes`, `verified_at`, `next_due_at`).
   - Scheduled reminder notifies the assigned employee (`assigned_agent_id`, fallback to Manager) when `verification_due_at <= NOW()`.
   - **Never automatically hide** a property or published listing solely because 30 days elapsed; flag internally as `needs_verification` until verified.

---

## 2. Entity Relationship Diagram

```mermaid
erDiagram
    users ||--o{ properties : manages
    users ||--o{ property_verifications : verifies
    users ||--o{ customers : assigned_to
    users ||--o{ viewings : conducts
    users ||--o{ deals : handles
    users ||--o{ reservation_histories : audits
    users ||--o{ commission_agreements : holds

    locations ||--o{ locations : parent_of
    locations ||--o{ projects : locates
    locations ||--o{ properties : locates

    owners ||--o{ properties : owns
    owners ||--o{ commission_agreements : signs
    owners ||--o{ owner_requests : submits
    owners ||--o{ owner_communications : logs

    external_brokers ||--o{ properties : sources
    external_brokers ||--o{ commission_agreements : signs

    projects ||--o{ properties : contains

    properties ||--o{ property_verifications : tracks
    properties ||--o{ listings : offers
    properties ||--o{ owner_requests : targets
    properties ||--o{ inquiries : receives
    properties ||--o{ viewings : hosts
    properties ||--o{ deals : negotiates
    properties ||--o{ reservations : locks

    listings ||--o{ installment_plans : offers_plans
    listings ||--o{ owner_requests : targets
    listings ||--o{ inquiries : receives
    listings ||--o{ viewings : targets
    listings ||--o{ deals : negotiates

    installment_plans ||--o{ deals : selected_for
    commission_agreements ||--o{ deals : snapshots_into

    customers ||--o{ inquiries : sends
    customers ||--o{ consents : grants
    customers ||--o{ customer_interactions : logs
    customers ||--o{ viewings : attends
    customers ||--o{ deals : negotiates
    customers ||--o{ reservations : holds

    inquiries ||--o{ viewings : converts_to

    deals ||--o| reservations : backed_by
    deals ||--o{ ledger_entries : generates
    reservations ||--o{ reservation_histories : records
    ledger_entries ||--o{ payments : settles
```

---

## 3. Core Entities, PostgreSQL 18.7 Types, Indexes & Relations

All primary keys are `bigint generated always as identity` (`bigIncrements`), timestamps are UTC `timestamptz`, money fields are `numeric(14,2)` in EGP, JSON columns are `jsonb`, and soft deletes (`deleted_at timestamptz`) apply to `properties`, `listings`, `owners`, `external_brokers`, `customers`, and `deals`.

### A. Users Domain
- **`users`**: `id`, `name`, `email` (unique), `password`, `phone_encrypted` (`text`, nullable), `phone_hash` (`char(64)`, nullable, indexed), `status` (`active`, `suspended`), `suspended_at` (`timestamptz`), `suspension_reason` (`text`), `last_login_at` (`timestamptz`), `created_at`, `updated_at`. Roles/permissions via `spatie/laravel-permission` (`admin`, `manager`, `finance`, `agent`).

### B. Properties & Verification Domain
- **`locations`**: `id`, `parent_id` (nullable FK -> `locations`, indexed), `type` (`governorate`, `city`, `district`, `zone`), `name_ar`, `name_normalized` (GIN trigram index), `slug`, `is_active`, `created_at`, `updated_at`. Unique `(parent_id, slug)`.
- **`projects`**: `id`, `location_id` (FK -> `locations`, indexed), `name_ar`, `developer_name`, `slug` (unique), `description_ar`, `delivery_year` (`smallint`), `is_active`, `created_at`, `updated_at`.
- **`properties`**:
  - Identity & ownership: `id`, `code` (unique, e.g. `BS-000123`), `slug`, `source_type` (`direct_owner`, `staff_agent`, `external_broker`, `developer`), `owner_id` (nullable FK -> `owners`, indexed), `external_broker_id` (nullable FK -> `external_brokers`, indexed), `project_id` (nullable FK -> `projects`, indexed), `submitted_by_user_id` (nullable FK -> `users`, indexed), `assigned_agent_id` (nullable FK -> `users`, indexed).
  - Location & physical specs: `location_id` (FK -> `locations`, indexed), `category` (`apartment`, `villa`, `house`, `land`, `shop`, `office`, `commercial_unit`), `area_sqm` (`numeric(10,2)`), `rooms_count` (`smallint`), `bathrooms_count` (`smallint`), `floor_number` (`smallint`), `total_floors` (`smallint`), `finishing_status` (`core_shell`, `semi_finished`, `finished`, `super_lux`, `furnished`), `address_details_ar`, `address_normalized` (GIN trigram index), `title_ar`, `description_ar`, `features` (`jsonb`), `search_text_normalized` (GIN trigram index).
  - Status & tenancy disclosure: `listing_agreement_ref`, `review_status` (`pending`, `approved`, `rejected`), `rejection_reason`, `availability_status` (`available`, `reserved`, `pending_verification`, `sold`, `rented`), `owner_authorizes_sale_while_rented` (`boolean`, default `false`), `lease_end_date` (`date`, nullable), `current_monthly_rent` (`numeric(14,2)`, nullable), `tenant_vacates_on_sale` (`boolean`, nullable), `lease_terms_summary` (`text`, nullable).
  - Verification & concurrency: `last_verified_at` (`timestamptz`, nullable), `verification_due_at` (`timestamptz`, nullable, indexed), `verified_by_user_id` (nullable FK -> `users`, indexed), `verification_notified_at` (`timestamptz`, nullable), `internal_notes` (`text`, staff-only), `version` (`integer`, default `1`), `created_at`, `updated_at`, `deleted_at`.
- **`property_verifications`** (append-only audit history):
  - `id`, `property_id` (FK -> `properties`, indexed), `verified_by_user_id` (FK -> `users`, indexed), `trigger_type` (`initial_review`, `scheduled_30_day`, `post_reservation_release`, `manual_check`, `owner_request`), `previous_availability_status`, `resulting_availability_status`, `verification_method` (`owner_call`, `whatsapp`, `site_visit`, `document_check`), `notes` (`text`), `verified_at` (`timestamptz`), `next_due_at` (`timestamptz`), `created_at` (`timestamptz`).
- **`listings`**:
  - `id`, `property_id` (FK -> `properties`, indexed), `offer_type` (`sale`, `rent`), `asking_price` (`numeric(14,2)` — primary display price: cash price for cash/hybrid sale, minimum plan total or primary plan price for installment-only sale, or rent amount for rent), `currency` (`char(3)`, default `EGP`), `accepts_cash` (`boolean`, default `true`), `cash_price` (`numeric(14,2)`, nullable), `accepts_installments` (`boolean`, default `false`), `rent_period` (nullable: `monthly`, `yearly`), `is_negotiable` (`boolean`, default `false`), `discloses_active_tenancy` (`boolean`, default `false`), `tenancy_disclosure_summary` (`text`, nullable), `review_status` (`pending`, `approved`, `rejected`), `publication_status` (`draft`, `published`, `hidden`, `closed`, `archived`, `removed`), `published_at` (`timestamptz`, nullable), `hidden_reason` (`text`, nullable), `closed_at` (`timestamptz`, nullable), `closed_reason` (`text`, nullable), `archived_at` (`timestamptz`, nullable), `version` (`integer`, default `1`), `created_at`, `updated_at`, `deleted_at`.
  - Unique `(id, offer_type)` for composite FK enforcement from `installment_plans`.
- **`installment_plans`** (`N:1` with `sale` `listings` ONLY):
  - `id`, `listing_id` (FK, indexed), `listing_offer_type` (`varchar(16)`, default `'sale'`), `plan_name_ar` (`varchar(120)`), `is_primary` (`boolean`, default `false`), `is_active` (`boolean`, default `true`), `total_price` (`numeric(14,2)`), `down_payment` (`numeric(14,2)`), `remaining_balance` (`numeric(14,2)`), `installments_count` (`smallint`), `installment_amount` (`numeric(14,2)`), `frequency` (`monthly`, `quarterly`, `semi_annual`, `annual`), `extra_payments` (`jsonb`), `delivery_date` (`date`, nullable), `extra_fees` (`numeric(14,2)`, default `0.00`), `extra_fees_notes` (`text`, nullable), `developer_or_seller` (`varchar(255)`), `created_at`, `updated_at`.

### C. Owners & External Brokers Domain
- **`owners`**: `id`, `name`, `phone_encrypted` (`text`), `phone_hash` (unique `char(64)`), `secondary_phone_encrypted` (`text`, nullable), `owner_type` (`individual`, `company`, `representative`), `notes` (`text`), `assigned_agent_id` (nullable FK -> `users`, indexed), `created_at`, `updated_at`, `deleted_at`.
- **`external_brokers`**: `id`, `name`, `company_name` (`varchar(255)`, nullable), `phone_encrypted` (`text`), `phone_hash` (unique `char(64)`), `is_active` (`boolean`), `notes` (`text`), `created_at`, `updated_at`, `deleted_at`.
- **`commission_agreements`**: `id`, `party_type` (`owner`, `external_broker`, `staff_agent`), `party_id` (`bigint`), `version_number` (`integer`), `effective_from` (`date`), `effective_to` (`date`, nullable), `offer_type` (`sale`, `rent`, `all`), `calculation_type` (`percentage`, `fixed`, `rent_months`), `rate_or_amount` (`numeric(10,4)`), `agent_split_percent` (`numeric(5,2)`, nullable), `terms_notes` (`text`), `is_active` (`boolean`), `created_at`, `updated_at`. Unique `(party_type, party_id, offer_type, version_number)`.
- **`owner_requests`**: `id`, `tracking_code` (unique, e.g. `REQ-2026-0001`), `owner_id` (FK, indexed), `property_id` (FK, indexed), `listing_id` (nullable FK, indexed), `request_type` (`new_submission`, `price_change`, `report_sold`, `report_rented`, `update_details`, `remove_listing`), `payload` (`jsonb`), `status` (`pending`, `approved`, `rejected`), `reviewed_by_user_id` (nullable FK -> `users`), `reviewed_at` (`timestamptz`), `review_notes` (`text`), `created_at`, `updated_at`.
- **`owner_communications`**: `id`, `owner_id` (FK, indexed), `property_id` (nullable FK, indexed), `user_id` (FK, indexed), `channel` (`call`, `whatsapp`, `meeting`, `email`), `summary` (`text`), `communicated_at` (`timestamptz`), `created_at`, `updated_at`.

### D. Customers & CRM Domain
- **`customers`**: `id`, `name`, `phone_encrypted` (`text`), `phone_hash` (unique `char(64)`), `preferred_contact_channel` (`phone`, `whatsapp`), `budget_min` (`numeric(14,2)`, nullable), `budget_max` (`numeric(14,2)`, nullable), `preferred_location_ids` (`jsonb`), `desired_categories` (`jsonb`), `requirements_notes` (`text`), `assigned_agent_id` (nullable FK -> `users`, indexed), `source` (`website_viewing`, `website_callback`, `whatsapp`, `referral`, `walk_in`), `status` (`new`, `contacted`, `qualified`, `active`, `archived`), `created_at`, `updated_at`, `deleted_at`.
- **`inquiries`**: `id`, `customer_id` (FK, indexed), `property_id` (nullable FK, indexed), `listing_id` (nullable FK, indexed), `inquiry_type` (`viewing_request`, `callback_request`, `general`), `preferred_date` (`date`, nullable), `message` (`text`), `assigned_agent_id` (nullable FK -> `users`, indexed), `status` (`new`, `assigned`, `contacted`, `converted_to_viewing`, `closed`), `closed_reason` (`text`), `created_at`, `updated_at`.
- **`consents`**: `id`, `customer_id` (nullable FK, indexed), `owner_id` (nullable FK, indexed), `phone_hash` (`char(64)`, indexed), `purpose` (`contact_request`, `marketing`, `owner_submission`), `granted` (`boolean`), `privacy_notice_version` (`varchar(32)`), `source_ip_hash` (`char(64)`), `captured_at` (`timestamptz`), `created_at`.
- **`customer_interactions`**: `id`, `customer_id` (FK, indexed), `user_id` (FK, indexed), `channel` (`call`, `whatsapp`, `viewing`, `meeting`), `summary` (`text`), `next_follow_up_at` (`timestamptz`, nullable, indexed), `follow_up_completed_at` (`timestamptz`, nullable), `created_at`, `updated_at`.

### E. Viewings Domain
- **`viewings`**: `id`, `property_id` (FK, indexed), `listing_id` (nullable FK, indexed), `customer_id` (FK, indexed), `inquiry_id` (nullable FK, indexed), `agent_id` (FK -> `users`, indexed), `scheduled_at` (`timestamptz`, indexed), `rescheduled_from` (`timestamptz`, nullable), `status` (`scheduled`, `confirmed`, `completed`, `cancelled`, `no_show`), `customer_feedback` (`text`), `agent_notes` (`text`), `completed_at` (`timestamptz`, nullable), `created_at`, `updated_at`.

### F. Deals & Reservations Domain
- **`deals`**: `id`, `code` (unique, e.g. `DL-000123`), `property_id` (FK, indexed), `listing_id` (FK, indexed), `installment_plan_id` (nullable FK -> `installment_plans`, indexed), `owner_id` (nullable FK, indexed), `customer_id` (FK, indexed), `assigned_agent_id` (FK -> `users`, indexed), `external_broker_id` (nullable FK, indexed), `payment_mode` (`cash`, `installment`, `rent`), `pipeline_status` (`new`, `negotiating`, `agreed`, `completed`, `lost`), `agreed_price` (`numeric(14,2)`, nullable), `lost_reason` (`text`, nullable), `commission_agreement_id` (nullable FK, indexed), `commission_snapshot` (`jsonb`), `agreed_at` (`timestamptz`, nullable), `completed_at` (`timestamptz`, nullable), `lost_at` (`timestamptz`, nullable), `version` (`integer`, default `1`), `created_at`, `updated_at`, `deleted_at`.
- **`reservations`**: `id`, `property_id` (FK, indexed), `deal_id` (nullable FK, indexed), `customer_id` (FK, indexed), `created_by_user_id` (FK, indexed), `deposit_amount` (`numeric(14,2)`), `status` (`active`, `converted`, `expired`, `cancelled`), `reason` (`text NOT NULL`), `expires_at` (`timestamptz NOT NULL`, indexed), `released_at` (`timestamptz`, nullable), `release_reason` (`text`, nullable), `created_at`, `updated_at`.
- **`reservation_histories`** (append-only audit history):
  - `id`, `reservation_id` (FK -> `reservations`, indexed), `from_status` (`varchar(32)`, nullable), `to_status` (`varchar(32)`), `reason` (`text`), `changed_by_user_id` (nullable FK -> `users`, indexed), `metadata` (`jsonb`), `created_at` (`timestamptz`).

### G. Finance Domain (Simple Ledger)
- **`ledger_entries`**: `id`, `deal_id` (nullable FK, indexed), `property_id` (nullable FK, indexed), `entry_type` (`commission_receivable`, `agent_commission_payable`, `broker_commission_payable`, `promotion_fee`, `photography_fee`, `marketing_expense`, `operating_expense`), `direction` (`inflow`, `outflow`), `party_type` (nullable: `customer`, `owner`, `user`, `external_broker`, `vendor`), `party_id` (`bigint`, nullable), `description` (`text`), `total_amount` (`numeric(14,2)`), `paid_amount` (`numeric(14,2)`, default `0.00`), `outstanding_amount` (`numeric(14,2)`), `status` (`pending`, `partially_paid`, `paid`, `void`), `due_date` (`date`, nullable), `created_at`, `updated_at`.
- **`payments`**: `id`, `ledger_entry_id` (FK -> `ledger_entries`, indexed), `amount` (`numeric(14,2)`), `payment_method` (`cash`, `bank_transfer`, `instapay`, `vodafone_cash`, `cheque`), `reference_number` (`varchar(100)`, nullable), `paid_at` (`timestamptz`), `recorded_by_user_id` (FK -> `users`, indexed), `notes` (`text`), `created_at`, `updated_at`.

---

## 4. Status Definitions, Allowed Transitions & Cross-Entity Rules

| Dimension | Values | Allowed Transitions |
| :--- | :--- | :--- |
| **`OfferType`** (`listings`) | `sale`, `rent` | Immutable after creation (create a new listing for another offer type) |
| **`ReviewStatus`** (`properties`, `listings`) | `pending`, `approved`, `rejected` | `pending -> approved \| rejected`; `rejected -> pending` |
| **`PublicationStatus`** (`listings`) | `draft`, `published`, `hidden`, `closed`, `archived`, `removed` | `draft -> published \| hidden \| archived \| removed`; `published -> hidden \| closed \| archived \| removed`; `hidden -> published \| closed \| archived \| removed`; `closed -> archived` (`archived` & `removed` are terminal) |
| **`AvailabilityStatus`** (`properties`) | `available`, `reserved`, `pending_verification`, `sold`, `rented` | `available -> reserved \| sold \| rented \| pending_verification`; `reserved -> pending_verification \| sold \| rented`; `pending_verification -> available \| sold \| rented`; `rented -> available \| pending_verification \| sold`; `sold` is terminal |
| **`DealStatus`** (`deals`) | `new`, `negotiating`, `agreed`, `completed`, `lost` | `new -> negotiating \| lost`; `negotiating -> agreed \| lost`; `agreed -> completed \| lost` (`completed` & `lost` are terminal) |
| **`ReservationStatus`** (`reservations`) | `active`, `converted`, `expired`, `cancelled` | `active -> converted \| expired \| cancelled` (all non-active states are terminal) |
| **`ViewingStatus`** (`viewings`) | `scheduled`, `confirmed`, `completed`, `cancelled`, `no_show` | `scheduled -> confirmed \| cancelled \| no_show`; `confirmed -> completed \| cancelled \| no_show` |
| **`OwnerRequestStatus`** (`owner_requests`) | `pending`, `approved`, `rejected` | `pending -> approved \| rejected` |
| **`LedgerEntryStatus`** (`ledger_entries`) | `pending`, `partially_paid`, `paid`, `void` | `pending -> partially_paid \| paid \| void`; `partially_paid -> paid` |

### Key Cross-Entity Rules
1. **Public Visibility Rule:** A listing is publicly visible when `property.review_status = 'approved'`, `listing.review_status = 'approved'`, `listing.publication_status = 'published'`, and `property.availability_status IN ('available', 'reserved', 'rented')` — with `rented` allowed on `sale` listings ONLY when `owner_authorizes_sale_while_rented = true` and `discloses_active_tenancy = true`.
2. **Reserved Property Rule:** Public listings show a `"Reserved"` badge; `RequestViewingAction` and `ScheduleViewingAction` reject requests while `property.availability_status IN ('reserved', 'pending_verification', 'sold')` (or `rented` when targeting a `rent` listing).
3. **Reservation Release Rule:** `ExpireReservationsAction` and `CancelReservationAction` transition `reservation.status -> expired | cancelled`, insert a `reservation_histories` row, transition `property.availability_status -> pending_verification`, set `verification_due_at = NOW()`, and notify the assigned staff member. Listings cannot accept new reservations or viewings until `VerifyPropertyAvailabilityAction` confirms availability.
4. **Rental Completion Rule:** Completing a `rent` deal transitions `property.availability_status -> 'rented'` and transitions the active `rent` listing `publication_status -> 'closed'` (`closed_reason = 'rental_completed'`). Any active `sale` listing stays `published` ONLY if owner-authorized and tenancy-disclosed; otherwise it moves to `hidden`.
5. **30-Day Verification Rule:** `needs_verification` is derived (`verification_due_at <= NOW()` or `last_verified_at IS NULL`) for `available` properties with `published` listings. Overdue verification sends notifications to `assigned_agent_id` (or Manager) and **never** auto-hides the listing. Editing `properties` updates `updated_at` without resetting `last_verified_at` or `verification_due_at`.

---

## 5. PostgreSQL 18.7 Constraints, Indexes & Concurrency

```sql
-- 1. Required extension for Arabic trigram search & Phase 2 deduplication
CREATE EXTENSION IF NOT EXISTS pg_trgm;

-- 2. At most ONE published active listing per (property_id, offer_type)
CREATE UNIQUE INDEX listings_one_published_per_property_offer_type
    ON listings (property_id, offer_type)
    WHERE publication_status = 'published' AND deleted_at IS NULL;

-- 3. Guarantee installment plans can ONLY attach to 'sale' listings
ALTER TABLE listings
    ADD CONSTRAINT listings_id_offer_type_unique UNIQUE (id, offer_type);

ALTER TABLE installment_plans
    ADD CONSTRAINT installment_plans_sale_listing_fk
    FOREIGN KEY (listing_id, listing_offer_type)
    REFERENCES listings (id, offer_type)
    ON DELETE CASCADE,
    ADD CONSTRAINT installment_plans_offer_type_sale_chk
    CHECK (listing_offer_type = 'sale');

-- 4. At most ONE primary active installment plan per sale listing
CREATE UNIQUE INDEX installment_plans_one_primary_per_listing
    ON installment_plans (listing_id)
    WHERE is_primary = true AND is_active = true;

-- 5. At most ONE active reservation per property
CREATE UNIQUE INDEX reservations_one_active_per_property
    ON reservations (property_id)
    WHERE status = 'active';

-- 6. Integrity CHECK constraints
ALTER TABLE listings
    ADD CONSTRAINT listings_offer_type_chk CHECK (offer_type IN ('sale', 'rent')),
    ADD CONSTRAINT listings_sale_payment_mode_chk CHECK (
        offer_type <> 'sale' OR (accepts_cash = true OR accepts_installments = true)
    ),
    ADD CONSTRAINT listings_tenancy_disclosure_chk CHECK (
        discloses_active_tenancy = false OR tenancy_disclosure_summary IS NOT NULL
    );

ALTER TABLE installment_plans
    ADD CONSTRAINT installment_plans_amounts_chk CHECK (
        total_price > 0
        AND down_payment >= 0
        AND down_payment <= total_price
        AND remaining_balance = total_price - down_payment
        AND installments_count > 0
        AND installment_amount >= 0
        AND extra_fees >= 0
    );

ALTER TABLE reservations
    ADD CONSTRAINT reservations_dates_chk CHECK (expires_at > created_at),
    ADD CONSTRAINT reservations_deposit_chk CHECK (deposit_amount >= 0);

ALTER TABLE ledger_entries
    ADD CONSTRAINT ledger_entries_amounts_chk CHECK (
        total_amount >= 0
        AND paid_amount >= 0
        AND paid_amount <= total_amount
        AND outstanding_amount = total_amount - paid_amount
    );

-- 7. Arabic trigram GIN indexes & operational indexes
CREATE INDEX properties_search_trgm_idx ON properties USING gin (search_text_normalized gin_trgm_ops);
CREATE INDEX properties_address_trgm_idx ON properties USING gin (address_normalized gin_trgm_ops);
CREATE INDEX properties_verification_due_idx ON properties (verification_due_at)
    WHERE availability_status IN ('available', 'pending_verification') AND deleted_at IS NULL;
CREATE INDEX listings_catalog_filter_idx ON listings (publication_status, review_status, offer_type, asking_price)
    WHERE deleted_at IS NULL;
```

### Concurrency Patterns
- **Reservation Creation:** `ReservePropertyAction` runs inside `DB::transaction()` with `Property::whereKey($id)->lockForUpdate()->firstOrFail()`, verifies `availability_status === AvailabilityStatus::Available` (or converts an overdue reservation to `expired` + `pending_verification` first, preventing silent auto-rebook without verification), inserts `reservations`, inserts `reservation_histories`, updates `properties.availability_status = 'reserved'`, and increments `properties.version`.
- **Optimistic Locking:** `properties`, `listings`, and `deals` check `version = expected_version` on update; mismatch throws `StaleVersionException`.
- **Payments:** `RecordPaymentAction` locks `ledger_entries` via `lockForUpdate()`, prevents overpayment, inserts `payments`, and recalculates `paid_amount`, `outstanding_amount`, and `status`.

---

## 6. Visibility & Authorization Matrix (Server-Side)

| Resource / Action | Public Visitor | Staff Agent | Manager | Finance | Admin |
| :--- | :--- | :--- | :--- | :--- | :--- |
| Published `Properties` & `Listings` | Read public fields + `"Reserved"` badge + tenancy disclosure | Read all published | Full CRUD + Approve | Read | Full |
| Unpublished / Pending `Properties` | Tracking code status only | Own submitted/assigned only | Full | Read | Full |
| `property_verifications` & `reservation_histories` | None | Assigned properties only | Full | Read | Full |
| Internal Notes & Agreement Docs | None | Assigned & permitted only | Full | Read docs | Full |
| `Owners` & `ExternalBrokers` | None | Assigned property owners only (no raw phone unless permitted) | Full | Read + Agreements | Full |
| `Customers`, `Inquiries`, `Viewings`, `Deals` | Submit inquiry/request only | Assigned records only (`assigned_agent_id = user.id`) | Full + Reassign | Read Deals | Full |
| Reveal Phone (`RevealPhoneAction`) | Never | Only assigned records if granted `customers.reveal_phone` (audited) | Yes (audited) | No | Yes (audited) |
| `Finance` (`LedgerEntries`, `Payments`) | None | Own `agent_commission_payable` entries only | Read deal commissions | Full CRUD | Full |
| `Reports` | None | Own performance report only | Operational + Demand | Financial + Profit | Full |
| Export Data (`ExportRecordsAction`) | Blocked | Blocked | Permission-gated & audited | Permission-gated & audited | Audited |

---

## 7. Ordered PostgreSQL 18.7 Migration Plan (Ready for S0-B)

Docker/Sail config pins `postgres:18.7` with volume `sail-pgsql:/var/lib/postgresql` (required for PostgreSQL 18's `/var/lib/postgresql/18/docker` layout).

### Base Schema Migrations (S0-B — Topological FK Order)
1. `0001_01_01_000001_enable_postgresql_extensions.php` — `CREATE EXTENSION IF NOT EXISTS pg_trgm;`
2. `0001_01_01_000002_create_users_table.php` — `users`, `password_reset_tokens`, `sessions` (with `status`, `suspended_at`, `suspension_reason`, `phone_encrypted`, `phone_hash`).
3. `0001_01_01_000003_create_cache_and_jobs_tables.php` — `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.
4. `0001_01_01_000004_create_locations_table.php` — hierarchical `locations` + trigram index.
5. `0001_01_01_000005_create_projects_table.php` — `projects` referencing `locations`.
6. `0001_01_01_000006_create_owners_table.php` — `owners` referencing `users` (`assigned_agent_id`).
7. `0001_01_01_000007_create_external_brokers_table.php` — `external_brokers`.
8. `0001_01_01_000008_create_commission_agreements_table.php` — versioned `commission_agreements`.
9. `0001_01_01_000009_create_properties_table.php` — `properties` (with tenancy disclosure fields, `last_verified_at`, `verification_due_at`, `verified_by_user_id`, `version`, GIN trigram indexes).
10. `0001_01_01_000010_create_property_verifications_table.php` — append-only `property_verifications`.
11. `0001_01_01_000011_create_listings_table.php` — `listings` (`sale` | `rent`, `accepts_cash`, `cash_price`, `accepts_installments`, tenancy disclosure, `PublicationStatus`, partial unique active index, unique `(id, offer_type)`).
12. `0001_01_01_000012_create_installment_plans_table.php` — `installment_plans` (`1:N` with `listings`, composite FK enforcing `sale` only, partial unique primary plan index, amount `CHECK` constraints).
13. `0001_01_01_000013_create_owner_requests_and_communications_tables.php` — `owner_requests` (`tracking_code`), `owner_communications`.
14. `0001_01_01_000014_create_customers_table.php` — `customers` (unique `phone_hash`, `assigned_agent_id`).
15. `0001_01_01_000015_create_inquiries_consents_interactions_tables.php` — `inquiries`, `consents`, `customer_interactions`.
16. `0001_01_01_000016_create_viewings_table.php` — `viewings`.
17. `0001_01_01_000017_create_deals_table.php` — `deals` (with `payment_mode`, nullable `installment_plan_id`, `commission_snapshot`, `version`).
18. `0001_01_01_000018_create_reservations_and_histories_tables.php` — `reservations` (partial unique `status = 'active'` index, `expires_at`, `reason`) + `reservation_histories`.
19. `0001_01_01_000019_create_ledger_entries_and_payments_tables.php` — `ledger_entries` (amount `CHECK` constraints) + `payments`.
20. `0001_01_01_000020_create_notifications_table.php` — Laravel `notifications` table for Filament database notifications.

### Deferred Package Migrations (Added at Scheduled Slices Only)
- **S1:** `spatie/laravel-permission` tables + `spatie/laravel-activitylog` `activity_log` table.
- **S2:** `spatie/laravel-medialibrary` `media` table.

---

## 8. Pest Verification Test Specification (To Implement in S0-B – S6)

> **Status note:** This session is design-only (`S0-A`); no Laravel app or PHP files exist yet. The test cases below define the required Pest suite to implement alongside each slice.

1. **PostgreSQL 18.7 Schema & Constraint Tests (`tests/Feature/Database/SchemaConstraintsTest.php` — S0-B / S2 / S6):**
   - Rejects inserting a second `published` listing for the same `(property_id, offer_type)` while allowing historical `closed`/`archived`/`hidden` listings.
   - Allows one `sale` listing and one `rent` listing on the same property simultaneously.
   - Rejects inserting an `installment_plans` row linked to a `rent` listing via composite FK + `CHECK (listing_offer_type = 'sale')`.
   - Rejects a second `is_primary = true AND is_active = true` installment plan on the same `sale` listing.
   - Rejects inserting a second `status = 'active'` reservation for the same `property_id`.
   - Enforces `installment_plans` (`down_payment <= total_price`, `remaining_balance = total_price - down_payment`) and `ledger_entries` amount `CHECK` constraints.
2. **Reserved Property Lifecycle Tests (`tests/Feature/Deals/ReservationLifecycleTest.php` — S5 / S6 / S7):**
   - Public catalog and detail pages display a `reserved` property with a `"Reserved"` badge.
   - `RequestViewingAction` (public) and `ScheduleViewingAction` (staff) throw domain validation/state exceptions when `availability_status` is `reserved` or `pending_verification`.
   - `ExpireReservationsAction` and `CancelReservationAction` record a `reservation_histories` entry with `reason`, transition `property.availability_status` to `pending_verification` (never directly to `available`), set `verification_due_at`, and notify the assigned staff member.
   - `VerifyPropertyAvailabilityAction` creates a `property_verifications` row and restores `pending_verification -> available`.
   - Concurrent `ReservePropertyAction` calls verify `lockForUpdate()` + DB partial unique index prevent double booking.
3. **Rented Property & Tenancy Disclosure Tests (`tests/Feature/Properties/RentedPropertyRulesTest.php` — S6 / S7):**
   - Completing a `rent` deal sets `property.availability_status = 'rented'` and closes the active `rent` listing (`publication_status = 'closed'`).
   - Any active `sale` listing on that property stays `published` ONLY when `owner_authorizes_sale_while_rented = true` and `discloses_active_tenancy = true` with non-empty `tenancy_disclosure_summary`; otherwise it automatically transitions to `hidden`.
   - Public `sale` listing page renders active tenancy disclosure (`lease_end_date`, `current_monthly_rent`, `tenant_vacates_on_sale`) when `availability_status = 'rented'`.
4. **Listing & Installment Plan Tests (`tests/Feature/Properties/ListingAndInstallmentTest.php` — S2 / S7):**
   - `sale` listing supports cash-only, installment-only (multiple plans), and cash + multiple installment plans.
   - Public `/installment` catalog query returns published `sale` listings with `accepts_installments = true` and active installment plans.
5. **30-Day Property Verification Tests (`tests/Feature/Properties/PropertyVerificationTest.php` — S2 / S8):**
   - Updating property details/price updates `updated_at` without altering `last_verified_at` or `verification_due_at`.
   - When `verification_due_at <= now()`, the scheduled reminder command notifies `assigned_agent_id` (or Manager fallback) and leaves `publication_status = 'published'` unchanged (never auto-hides).
   - Running `VerifyPropertyAvailabilityAction` records `verified_by_user_id`, appends to `property_verifications`, and sets `verification_due_at = verified_at + 30 days`.
