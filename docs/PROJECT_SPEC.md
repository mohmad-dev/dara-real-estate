# Project Specification — Real-Estate Brokerage Management Platform

## 1. Purpose & Scope
This project is a centralized **real-estate brokerage business management platform** (not a classified-ads marketplace) for a brokerage company starting in **Beni Suef, Egypt**, with architecture ready to expand across other Egyptian governorates.

It unifies inventory control, owner relationships, external broker agreements, CRM lead protection, viewing coordination, deal/reservation pipelines, simple financial tracking, and a fast Arabic RTL public website.

## 2. Local Environment Readiness & Recommended Setup
Audit performed on Windows 11 Pro (read-only):

| Component | Observed Status | Gap / Note |
| :--- | :--- | :--- |
| Git | `2.54.0.windows.1` | Workspace not initialized as git repo yet |
| WSL2 | Enabled (v2 default) | Distros present: `OpenClawGateway`, `kali-linux`, `docker-desktop`. **Missing:** dedicated `Ubuntu` distro |
| Docker | `29.8.1` + Compose `v5.5.1` | Linux daemon running via Docker Desktop WSL2 |
| PHP (Windows) | `8.3.33` | Has `pdo_pgsql`, `intl`, `gd`, `bcmath`, `zip`, `mbstring`, `sodium`. **Missing:** `pdo_mysql`, `exif`. **Gap:** Spatie `activitylog ^5.1` & `backup ^10.0` require **PHP 8.4+** |
| Composer | `2.10.3` | Available |
| Node / npm | `v22.23.2` / `10.9.8` | Available |
| MySQL / PostgreSQL | Not installed natively | Must run in containers or WSL2 |
| Workspace Path | `d:\📁 Projects\real-estate brokerage platform` | Contains emoji + spaces; move/clone to clean ASCII WSL2 path (e.g., `~/projects/brokerage-platform`) before S0-B |

**Recommended Setup:** Install Ubuntu on WSL2 (`wsl --install -d Ubuntu`), enable Docker Desktop WSL2 integration for Ubuntu, and run **Laravel Sail** (`sail-8.4/app` with PHP 8.4 + pinned **PostgreSQL 18.7** tracking latest 18.x security patches + Mailpit). This satisfies all Laravel 13, Filament 5, and Spatie v5/v10 PHP 8.4+ requirements with zero Windows PHP/DB conflicts.

## 3. Target Stack & Drivers
- **Backend:** PHP `^8.4`, Laravel `^13.0`
- **Admin & Staff Panel:** Filament `^5.0` (Schemas v5, Arabic RTL, Tailwind 4 custom theme)
- **Frontend / Public SSR:** Laravel Blade + Livewire `^4.0` + Alpine.js + Tailwind CSS `^4.0`
- **Database & Runtime Drivers:** **PostgreSQL 18.7** (pinned 18.x latest security patch, PG18 `/var/lib/postgresql` Docker volume); `database` driver for queue, cache, and session (no Redis, Elasticsearch, microservices, or Next.js)
- **Quality & Testing:** Pest `^4.0`, Larastan `^3.0`, Laravel Pint
- **Scheduled Spatie Packages:** `laravel-permission` + `laravel-activitylog` (S1), `laravel-medialibrary` (S2), `laravel-backup` (S9)

## 4. User Roles & Surfaces
1. **Public Visitors (V1: no login):** Browse/search listings, save favorites/compare client-side, request viewings or callbacks, message via WhatsApp with property code, submit properties as owners.
2. **Property Owners (V1: public form + tracking code; Phase 2: Owner Dashboard):** Submit property + photos, request price changes, report sold/rented, request updates/removal, track submission status.
3. **Staff Agents (Filament 5, restricted):** Submit properties, browse published inventory, manage only assigned properties/customers/viewings/deals, log interactions/follow-ups, view own commissions & payment status, view own performance report. Never unrestricted access to all customers or sensitive phone numbers.
4. **Managers / Finance / Admins (Filament 5, full/scoped):** Full inventory review/approval, owner & external broker management, CRM assignment & oversight, viewing coordination, deal & reservation control, simple ledger & payouts, reports, user/role/suspension management.
5. **External Brokers (V1: non-login records):** Tracked for property sourcing, commission agreements, and deal commission splits.

## 5. Core Business Requirements
1. **Public Website (Arabic RTL, SEO, SSR):**
   - Home page; fast indexed + Arabic-normalized search and filters (location, price, area, rooms, finishing, property type, offer type / installment payment option).
   - Dedicated **Sale**, **Rent**, and **Installment** sections (`Installment` filters published `sale` listings offering installment plans).
   - Categories: Apartment, Villa, House, Land, Shop, Office, Commercial Unit.
   - Property/Listing detail page: approved EXIF-stripped photos, cash/rent/installment breakdown, specs, availability status (showing a clear `"Reserved"` badge while reserved with viewing requests disabled, and active tenancy disclosure if rented & authorized for sale), `last_verified_at` date, similar properties, WhatsApp CTA prefilled with unique property code (`BS-000123`), viewing request, callback request.
   - Client-side Favorites & Compare (Alpine + `localStorage` in V1).
   - Public Owner Submission & Change/Removal Request form with consent capture.
2. **Inventory & Listing Standards:**
   - Separate physical asset (`Project` -> `Property`) from commercial offers (`Listing` with strictly two offer types: `sale` | `rent`).
   - Separate independent status dimensions: `review_status`, `publication_status` (`draft`, `published`, `hidden`, `closed`, `archived`, `removed`), `availability_status` (`available`, `reserved`, `pending_verification`, `sold`, `rented`), plus 30-day `last_verified_at` / `verification_due_at` tracking (never auto-hiding properties after 30 days) and `property_verifications` history.
   - Unique property code (`BS-000123`), listing source (direct owner, staff agent, external broker, developer), normalized Arabic search & address columns, JSONB features, optimistic locking `version`, and at most one published active listing per `(property_id, offer_type)`.
   - `sale` listings may offer cash pricing, one or more `installment_plans`, or both. Each installment plan must display and store: `total_price`, `down_payment`, `remaining_balance`, `installments_count`, `installment_amount`, `frequency`, `extra_payments`, `delivery_date`, `extra_fees`, and `developer_or_seller` — always distinguishing `down_payment` from `total_price`.
3. **CRM, Viewings & Reservations:**
   - Customer deduplication via normalized Egyptian phone HMAC (`phone_hash`), requirements, budget, preferred locations, interaction history, follow-up reminders, assignment, pipeline status, and lost-deal reasons.
   - Separate **Deals** (parallel negotiations allowed) from **Reservations** (single active hold enforced by DB constraint + `lockForUpdate()` transaction).
   - Public requests record separate consent purposes (`contact_request` vs `marketing`) and `privacy_notice_version`.
4. **Simple Finance Ledger (Not Full Accounting):**
   - Versioned `CommissionAgreement`s; every Deal stores an immutable `commission_snapshot`.
   - Tracks brokerage commission (percentage, fixed, or rent-months), agent/external-broker splits, promotion fees, photography fees, marketing/operating expenses, `LedgerEntry` receivables/payables, `Payment`s, and `outstanding_amount`.
   - All money stored as `decimal(14,2)` EGP and computed server-side in Actions.
5. **Notifications & Reports (Phase 1):**
   - Notifications: Filament database notifications + queued email for new inquiries, viewing requests, agent assignments, follow-up reminders, availability verification reminders, and price updates.
   - Reports: Active/new/sold/rented/needing-update properties, inquiries, viewings requested/completed, completed deals, revenue/commissions/expenses/net profit, agent performance, top requested locations/types/budgets.
6. **Security & Compliance:**
   - RBAC (`spatie/laravel-permission`), server-side Policies + Query Scopes, account suspension & immediate session/permission revocation, activity logs (`spatie/laravel-activitylog`), encrypted phone storage + HMAC lookup, audited phone reveal & blocked unauthorized exports (never logging raw/partial phone numbers), private storage for agreements & unapproved owner uploads, automated backup + tested recovery (`spatie/laravel-backup`).

## 6. Phase Boundaries
| Phase | Scope |
| :--- | :--- |
| **V1 (Slices S0–S10)** | Core business platform, Filament 5 back-office, SSR Arabic public site, CRM, viewings, deals/reservations, simple finance ledger, DB/email notifications, reports, security hardening & backups |
| **Phase 2** | Authenticated Owner Dashboard, advanced agent management & targets, automated property-matching alerts, automated duplicate detection, extended analytics |
| **Phase 3** | Mobile API (`/api/v1` + Laravel Sanctum) for Flutter apps, personalized recommendations |
