# System Architecture

## 1. Architectural Style: Modular Monolith (Actions-Only)
The platform is a single Laravel 13 modular monolith structured by business domain under `app/Domains/`. All business rules, calculations, state transitions, transactions, and authorization assertions live inside **single-purpose Action classes**.

UI and transport layers—Filament 5 Resources/Pages, Livewire 4 components, HTTP controllers, Artisan commands, and future Phase 3 `/api/v1` controllers—are **thin adapters** that validate transport input, resolve the actor, invoke an Action, and format the response.

## 2. Directory Structure

```text
app/
├── Domains/
│   ├── Properties/    # Locations, Projects, Properties, Listings, InstallmentPlans, Media
│   ├── Owners/        # Owners, ExternalBrokers, CommissionAgreements, OwnerRequests, Comms
│   ├── Customers/     # Customers, Inquiries, Consents, CustomerInteractions
│   ├── Viewings/      # Viewings, scheduling, rescheduling, outcomes
│   ├── Deals/         # Deals (negotiations), Reservations, commission snapshots
│   ├── Finance/       # LedgerEntries, Payments, operational/marketing expenses
│   ├── Users/         # Internal staff accounts, roles, suspension, session revocation
│   ├── Notifications/ # Event listeners -> Filament DB + Mail notifications, reminders
│   └── Reports/       # Read-only query aggregations for Filament dashboards & exports
├── Filament/          # Filament 5 Panel providers, Resources, Pages, Widgets (thin adapters)
├── Http/              # Public SSR Controllers, Requests, Middleware (thin adapters)
├── Livewire/          # Public Livewire 4 interactive components (Search, Forms)
└── Support/           # Shared primitives: ArabicNormalizer, PhoneCipher, Money, Codes
```

### Standard Domain Substructure
Each domain under `app/Domains/{Name}/` uses only the folders it needs:
- `Actions/` — Single-purpose `execute(...)` classes receiving typed `readonly` DTOs (`Data/`) and explicit `?User $actor`.
- `Data/` — Immutable PHP 8.4 `readonly` DTOs for Action inputs/outputs.
- `Enums/` — Backed PHP enums with labels (`__('...')`) and allowed-transition helpers.
- `Events/` — Immutable domain events dispatched after DB commits (`afterCommit`).
- `Exceptions/` — Explicit domain exceptions (e.g., `StaleVersionException`, `ActiveReservationExistsException`).
- `Models/` — Eloquent models (casts, relationships, `scopeVisibleTo(Builder $q, User $user)`). No business workflows inside models or observers.
- `Policies/` — Laravel Policies enforced on every Filament/Controller/Action boundary.
- `Queries/` — Reusable read-only query objects (public catalog search, scoped CRM lists, reports).

## 3. Domain Dependency Matrix (Strictly Acyclic DAG)
Core domains must never form circular dependencies. Side effects across independent domains (such as notifications or post-deal ledger creation) are decoupled via Domain Events or one-way Action calls.

| Domain | Allowed Direct Dependencies | Dispatches Events For |
| :--- | :--- | :--- |
| `Support` | None (pure PHP / framework utilities) | — |
| `Users` | `Support` | `UserSuspended` |
| `Owners` | `Support`, `Users` | `OwnerRequestSubmitted`, `OwnerRequestReviewed` |
| `Properties` | `Support`, `Users`, `Owners` | `PropertySubmitted`, `PropertyApproved`, `ListingPriceUpdated` |
| `Customers` | `Support`, `Users`, `Properties` (read reference) | `InquiryCreated`, `CustomerAssigned`, `FollowUpDue` |
| `Viewings` | `Support`, `Users`, `Properties`, `Customers` | `ViewingRequested`, `ViewingScheduled`, `ViewingCompleted` |
| `Deals` | `Support`, `Users`, `Properties`, `Owners`, `Customers`, `Finance` (read agreements / trigger ledger) | `ReservationCreated`, `DealAgreed`, `DealCompleted`, `DealLost` |
| `Finance` | `Support`, `Users`, `Owners` (read broker/owner), `Deals` (read deal/snapshot) | `PaymentRecorded` |
| `Notifications` | Listens to Events from all domains above | — |
| `Reports` | Read-only `Queries/` across all domains above | — |

**Enforcement:** Pest Architecture Tests (`tests/Arch/`) enforce that:
1. Filament, Livewire, and HTTP Controllers never mutate Eloquent models directly (must call `App\Domains\*\Actions\*`).
2. Lower-layer domains never import `App\Filament`, `App\Livewire`, `App\Http`, `Reports`, or `Notifications`.
3. `Properties`, `Owners`, `Customers`, and `Viewings` never import `Deals` or `Finance`.

## 4. Stack Implementation Rules (Verified Laravel 13 / Filament 5 / Livewire 4 / Tailwind 4)
- **Filament 5 Schemas:** Form and infolist layouts use `Filament\Schemas\Schema` and `Filament\Schemas\Components\*`. Heavy tabs/sections can use `deferLoading()`, and simple UI toggles use `visibleJs()`/`hiddenJs()` instead of extra server round-trips.
- **Tailwind CSS 4:** CSS-first configuration using `@source` directives (no `tailwind.config.js`). Filament panel uses a custom theme (`php artisan make:filament-theme`) so RTL and custom classes compile cleanly.
- **Livewire 4:** Public interactive routes use `Route::livewire(...)`. Because Livewire 4 hashes update endpoints (`/livewire-{hash}/update`), CSP and reverse-proxy rules must allow the hashed Livewire endpoints rather than hardcoding `/livewire/update`.
- **Database Drivers Only (PostgreSQL 18.7):** Pin **PostgreSQL 18.7** (latest 18.x patch, Sail volume `/var/lib/postgresql`), leveraging `pg_trgm` GIN trigram indexes, partial unique indexes, `CHECK` constraints, `timestamptz`, and `jsonb`. Use `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `SESSION_DRIVER=database` (no Redis or Elasticsearch in V1).
- **Localization:** All UI strings reside in `lang/ar/*.php` (and `lang/en/*.php` for technical/enum parity if needed). RTL layout (`dir="rtl"`, Cairo/IBM Plex Sans Arabic typography) is enforced on both public SSR and Filament panels.

## 5. Security, Privacy & Data Integrity Boundaries
- **Server-Side Authorization:** Every query on restricted records (`Customer`, `Inquiry`, `Viewing`, `Deal`, `Owner`, `LedgerEntry`) applies a `visibleTo($user)` scope **and** Policy check. Agents can browse published inventory (`Properties`/`Listings`), while internal notes, owner identities/phones, and unassigned CRM records are hidden at the query level.
- **Phone Number Protection:**
  - `PhoneCipher::normalize($raw)` normalizes Egyptian mobile/landline formats to E.164 (`+2010xxxxxxxx`).
  - Stored in DB as Laravel `encrypted` cast (`phone_encrypted`) alongside `phone_hash = hash_hmac('sha256', $normalized, config('security.phone_hmac_key'))`.
  - **Reveal & Export:** `RevealPhoneAction` and `ExportRecordsAction` check explicit permissions (`customers.reveal_phone`, `reports.export`), rate-limit reveals per user, and log an audit entry containing `{actor_id, target_type, target_id, reason, ip}` — **never** storing raw, masked, or partial phone numbers in `activity_log` or application logs.
- **Media & Document Storage:**
  - `private` disk (`storage/app/private`): Listing authorization agreements, owner IDs/deeds, and unapproved public owner photo uploads. Served only via signed/authorized controller routes.
  - `public` disk (`storage/app/public`): Only approved listing photos converted by `spatie/laravel-medialibrary` into EXIF-stripped WebP variants (`thumb`, `card`, `gallery`).
- **Concurrency & Financial Safety:**
  - All money values use PostgreSQL `numeric(14,2)` EGP (`string` / `bcmath` arithmetic in PHP), never `float`.
  - `version` column (`integer`) on `properties`, `listings`, and `deals` prevents lost updates across concurrent edits.
  - `ReservePropertyAction` runs inside `DB::transaction()` with `Property::whereKey($id)->lockForUpdate()->firstOrFail()`, verifies `availability_status = available`, inserts the `active` `Reservation` + `reservation_histories` entry, updates `property.availability_status = 'reserved'`, and relies on a PostgreSQL partial unique index as the final safety net.
  - Expiring or cancelling a reservation transitions `property.availability_status -> pending_verification` (never directly to `available`); only `VerifyPropertyAvailabilityAction` (logging `property_verifications`) restores `available`.
  - `OfferType` is strictly `sale` | `rent`; installments live in `1:N` `installment_plans` bound to `sale` listings by a composite foreign key.

## 6. Arabic Search Normalization (`ArabicNormalizer`)
Every `Property` maintains `search_text_normalized` and `address_normalized` updated synchronously inside `CreatePropertyAction` / `UpdatePropertyAction`, and every public/panel search query runs through the exact same normalizer:
1. Convert Arabic-Indic digits (`٠١٢٣٤٥٦٧٨٩`) and Eastern Arabic digits to ASCII (`0-9`).
2. Strip tashkeel/diacritics (`[\u064B-\u065F\u0670]`) and tatweel (`ـ`).
3. Normalize Alef forms (`أ`, `إ`, `آ`, `ٱ` -> `ا`).
4. Normalize Ta Marbuta (`ة` -> `ه`) and Alef Maksura (`ى` -> `ي`).
5. Collapse whitespace and punctuation for predictable `LIKE` / full-text / trigram matching.

## 7. Quality Gate (`composer check`)
`composer.json` defines a unified check command run before completing any slice:
1. `vendor/bin/pint --test` — Strict Laravel code style compliance.
2. `vendor/bin/phpstan analyse` — Larastan 3 static analysis.
3. `vendor/bin/pest` — Unit, Feature, Policy/Scoping, Concurrency, and Architecture tests.
