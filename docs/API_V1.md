# REST API Contract (`/api/v1`)

Base URL: `{APP_URL}/api/v1` (e.g., `http://localhost:8088/api/v1`)
All requests expect `Accept: application/json`. Responses follow Laravel JSON envelopes with Arabic (`ar`) labels alongside stable machine-readable enum values (`value` + `label`).

## Authentication & Security
- **Public endpoints** are unauthenticated and protected by IP-keyed rate limits (`PublicFormRateLimiter`) returning `429 Too Many Requests` when exceeded.
- **Staff / Agent endpoints** use **Laravel Sanctum** Bearer tokens (`Authorization: Bearer {token}`).
- Every authenticated API request passes through `auth:sanctum` and `EnsureUserIsActive`. Suspended staff accounts are rejected with `403`, and their active Sanctum tokens are revoked immediately on suspension (`SuspendUserAction`).
- Customer phone numbers are **never** returned in list/detail payloads (only `masked_phone`). Unmasked phone reveal requires `customers.reveal_phone` permission, a non-empty `reason`, passes rate limiting (`PHONE_REVEAL_RATE_LIMIT`), and writes an audit log without storing phone digits.

---

## 1. Public Endpoints (Customers & Owners)

### `GET /api/v1/bootstrap`
Returns initial metadata required by the Flutter client on startup:
- `data.stats`: `published_listings_count`, `installment_listings_count`, `installment_plans_count`, `districts_count`
- `data.config`: `whatsapp_number`, `currency` (`"EGP"`), `privacy_notice_version` (`"v1"`)
- `data.locations`: active Beni Suef locations (`id`, `parent_id`, `type`, `type_label`, `name_ar`, `slug`)
- `data.spotlight_districts`: highlighted districts with real published unit count, `min_price`, and image URL
- `data.options`: `categories`, `finishing_statuses`, `offer_types`, `rent_periods`, `owner_types`, `contact_channels`, `owner_request_types`, `customer_statuses`, `inquiry_statuses`, `interaction_channels`, `viewing_statuses`

### `GET /api/v1/listings`
Paginated publicly visible listings (`Listing::publiclyVisible()`).
- Query params:
  - `section`: `sale` | `rent` | `installment`
  - `offer_type`: `sale` | `rent`
  - `installments_only`: `1` | `true`
  - `q`: Arabic/code normalized search query (`ArabicNormalizer`)
  - `location_id`, `category`, `finishing_status`
  - `min_price`, `max_price`, `min_area`, `max_area`
  - `codes`: comma-separated property codes (e.g., `BS-000001,BS-000002`) for Favorites/Compare sync
  - `sort`: `latest` (default) | `price_asc` | `price_desc` | `area_desc`
  - `per_page`: integer `1..30` (default `12`)
- Response: `{ data: ListingSummary[], links, meta }`

### `GET /api/v1/listings/{code}`
Full listing details by uppercase property code (`?offer_type=sale|rent` optional).
- Never exposes `internal_notes`, `owner_id`, `agreement_documents`, or `pending_owner_photos`.
- Exposes tenancy disclosure fields (`tenancy_disclosure_summary`, `lease_end_date`, `tenant_vacates_on_sale`) only when `availability_status = rented` and `discloses_active_tenancy = true`.
- Response: `{ data: ListingDetail, similar_listings: ListingSummary[] }` (`404` if not publicly visible).

### `POST /api/v1/listings/{code}/viewings`
Creates a public viewing inquiry (`RequestViewingAction`) with availability guard (`422` when `reserved`, `pending_verification`, `sold`, or undisclosed `rented`) and rate limit (`429`).
- Body: `customer_name`, `customer_phone`, `contact_consent_granted` (must be accepted `true`), optional `offer_type`, `preferred_date` (`YYYY-MM-DD`), `preferred_contact_channel` (`phone`|`whatsapp`), `message`, `marketing_consent_granted`, `privacy_notice_version`.
- Response `201`: `{ message, data: { inquiry_id, status } }`

### `POST /api/v1/inquiries`
Creates a general callback inquiry (`CreateInquiryAction`, rate limited `429`).
- Body: `customer_name`, `customer_phone`, `contact_consent_granted` (accepted), optional `preferred_contact_channel`, `message`, `marketing_consent_granted`, `privacy_notice_version`.
- Response `201`: `{ message, data: { inquiry_id, status } }`

### `POST /api/v1/owner-submissions`
Submits a new owner property (`SubmitPublicOwnerPropertyAction`, `multipart/form-data` or JSON, rate limited `429`).
- Body: `owner_name`, `owner_phone`, `owner_type`, `location_id`, `category`, `finishing_status`, `area_sqm`, `title_ar`, `offer_type`, `asking_price`, `owner_consent_granted` (accepted), optional `owner_secondary_phone`, `rooms_count`, `bathrooms_count`, `floor_number`, `total_floors`, `address_details_ar`, `description_ar`, `rent_period`, `accepts_cash`, `cash_price`, `accepts_installments`, `is_negotiable`, `marketing_consent_granted`, `photos[]` (up to 6 images stored on `private` disk).
- Response `201`: `{ message, data: { tracking_code, property_code, status } }`

### `POST /api/v1/owner-requests`
Submits an owner change request matched against `(owner_phone, property_code)` (`SubmitOwnerChangeRequestAction`, rate limited `429`).
- Body: `owner_phone`, `property_code`, `request_type` (`price_change`|`report_sold`|`report_rented`|`update_details`|`remove_listing`), optional `offer_type`, `new_asking_price`, `new_title_ar`, `new_description_ar`, `notes`.
- Response `201`: `{ message, data: { tracking_code, status } }`

### `GET /api/v1/owner-requests/{trackingCode}`
Tracks an owner request status cleanly without exposing owner PII (`404` if unknown, `429` if rate-limited).
- Response `200`: `{ data: { tracking_code, status, status_label, request_type, request_type_label, property_code, submitted_at, reviewed_at, review_notes } }`

---

## 2. Authentication Endpoints

### `POST /api/v1/auth/login`
Authenticates an active staff/agent user (`IssueApiTokenAction`, rate limit 10/min).
- Body: `email`, `password`, optional `device_name`.
- Responses:
  - `200`: `{ token, token_type: "Bearer", user: StaffUser }`
  - `403`: suspended account (`account_suspended`)
  - `422`: invalid credentials or no staff role

### `POST /api/v1/auth/logout` _(auth:sanctum + EnsureUserIsActive)_
Revokes current Sanctum token (`RevokeApiTokenAction`). Returns `200 { message }`.

### `GET /api/v1/auth/me` _(auth:sanctum + EnsureUserIsActive)_
Returns `{ data: StaffUser }` with `roles`, `permissions`, and `unread_notifications_count`.

---

## 3. Authenticated Staff / Agent Endpoints _(auth:sanctum + EnsureUserIsActive)_

### `GET /api/v1/staff/customers`
Lists customers visible to the actor (`Customer::visibleTo($user)` + `CustomerPolicy::viewAny`).
- Query: `status`, `q` (name search), `per_page` (`1..50`). Always returns `masked_phone` only.

### `GET /api/v1/staff/customers/{customer}`
Shows a single customer (`CustomerPolicy::view` — returns `403` for unassigned or other agents' leads).

### `POST /api/v1/staff/customers/{customer}/reveal-phone`
Reveals raw phone via `RevealCustomerPhoneAction` (`customers.reveal_phone` + `CustomerPolicy::view`, audited, rate limited `429`).
- Body: `reason` (`required|min:3`).
- Response `200`: `{ data: { customer_id, phone } }`

### `POST /api/v1/staff/customers/{customer}/interactions`
Logs a CRM interaction (`LogCustomerInteractionAction`).
- Body: `channel` (`call`|`whatsapp`|`viewing`|`meeting`), `summary`, optional `next_follow_up_at` (ISO date/datetime).
- Response `201`: `{ message, data }`

### `GET /api/v1/staff/inquiries`
Lists scoped inquiries (`Inquiry::visibleTo($user)`), optional filters `status`, `inquiry_type`.

### `PATCH /api/v1/staff/inquiries/{inquiry}/status`
Transitions inquiry status (`UpdateInquiryStatusAction`). Enforces `InquiryStatus::canTransitionTo` (`422` on invalid transition) and `closed_reason` when `status = closed`.
- Body: `status`, optional `assigned_agent_id` (requires `assign` permission), `closed_reason`.

### `GET /api/v1/staff/viewings`
Lists scoped viewings (`Viewing::visibleTo($user)`), optional filters `status`, `upcoming=1`.

### `POST /api/v1/staff/viewings`
Schedules a viewing (`ScheduleViewingAction`), enforcing property availability and customer scoping (`422` if property blocked).
- Body: `property_id`, `customer_id`, `scheduled_at`, optional `listing_id`, `inquiry_id`, `agent_id`, `agent_notes`.

### `PATCH /api/v1/staff/viewings/{viewing}/status`
Updates viewing status (`UpdateViewingStatusAction`, `confirmed`|`completed`|`cancelled`|`no_show`).
- Body: `status`, optional `customer_feedback`, `agent_notes`.

### `PATCH /api/v1/staff/viewings/{viewing}/reschedule`
Reschedules a `scheduled` or `confirmed` viewing (`RescheduleViewingAction`).
- Body: `scheduled_at`, optional `agent_notes`.

### `GET /api/v1/staff/notifications`
Lists database notifications for the authenticated user (`per_page` `1..50`).

### `POST /api/v1/staff/notifications/{notificationId}/read`
Marks the notification owned by the authenticated user as read (`MarkNotificationReadAction`). Returns `404` if not owned by caller.

### `GET /api/v1/staff/matches`
Returns ranked buyer-to-listing match suggestions for the authenticated agent's scoped non-archived customers (`FindMatchingListingsForAgentQuery` + `Customer::visibleTo($user)`), exposing only `masked_phone` and `ListingSummary` (`?limit=1..50`, default `30`).

### `POST /api/v1/staff/device-tokens`
Registers or updates an FCM/APNs/Web push notification device token for the authenticated staff user (`platform`: `android` | `ios` | `web`, `token`, optional `device_name`).

---

## 5. Authenticated Owner Portal Endpoints

Owners authenticate using their registered Egyptian phone number plus any valid owned property code (`BS-XXXXXX`) or request tracking code (`REQ-YYYY-XXXXXXXX`). A 30-day cryptographic token (`SHA-256` hashed in `owner_portal_tokens`) is returned and sent via `X-Owner-Token: <token>` (or `Authorization: Bearer <token>`).

- **`POST /api/v1/owner/portal/login`** — Rate-limited (`10/min`). Validates `owner_phone` + `reference_code` and returns `{ token, expires_at, owner: { id, name, masked_phone } }`. Returns `422` without leaking existence on mismatch.
- **`GET /api/v1/owner/portal/dashboard`** — Requires `X-Owner-Token`. Returns owner summary, KPI counts (`total_properties`, `published_listings`, `total_viewings`, `total_inquiries`, `pending_requests`), owned property list with `viewings_count` & `inquiries_count`, and recent `OwnerRequest` history. **Strictly excludes all buyer/customer names, phones, and PII.**
- **`POST /api/v1/owner/portal/requests`** — Requires `X-Owner-Token`. Submits a direct `OwnerRequest` (`price_change`, `report_sold`, `report_rented`, `update_details`, `remove_listing`) for an owned property without re-entering the owner's phone.
- **`POST /api/v1/owner/portal/logout`** — Revokes the active owner portal token (`revoked_at = now()`).
