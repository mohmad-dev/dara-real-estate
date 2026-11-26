# Project Rules & Engineering Contract

## Stack & Environment (Verified 2026)
- Runtime: PHP 8.4+ (Sail in Ubuntu WSL2), Laravel 13, Filament 5, Livewire 4, Alpine, Tailwind 4, PostgreSQL 18.7 (latest 18.x patch; PG18 volume `/var/lib/postgresql`).
- Drivers: `database` for queue, cache, and sessions. No Redis, Elasticsearch, microservices, or Next.js.
- Quality: Pest 4, Larastan 3, Laravel Pint. Add Spatie packages only at scheduled slices: S1 (`permission`, `activitylog`), S2 (`medialibrary`), S9 (`backup`).
- Always verify installed package versions and official docs; never write syntax from older versions.

## Architecture
- Modular monolith under `app/Domains/{Properties,Owners,Customers,Viewings,Deals,Finance,Users,Notifications,Reports}`.
- ALL business logic and mutations live in transport-agnostic Actions (`app/Domains/{Name}/Actions`) using typed DTOs and explicit `?User $actor`.
- Filament 5 resources, Livewire 4 components, and controllers are thin adapters calling Actions only. Keep Actions ready for Phase 3 `/api/v1`.

## Security & Data Integrity
- Enforce visibility and permissions server-side via Policies and Query Scopes; never rely on UI-only hiding.
- Phones: Laravel `encrypted` cast + keyed HMAC `phone_hash` (`PHONE_HMAC_KEY`). Reveal and export are permission-gated and logged WITHOUT raw/partial phone numbers.
- Media: private disk for listing agreements and unapproved owner uploads; public disk only for approved EXIF-stripped WebP conversions.
- Money: `numeric(14,2)` EGP computed server-side in Actions, never float. Optimistic locking `version` on `properties`, `listings`, and `deals`.
- Offers & Reservations: `OfferType` is `sale` | `rent` only (installments are `1:N` plans on `sale`). Reservations use `DB::transaction` + `lockForUpdate()` + PG partial unique index; expiry/cancel moves availability to `pending_verification` (never auto-available). Separate `contact_request` vs `marketing` consents.

## Workflow & Language
- Reply to the user in Arabic. Write all code, comments, commits, and docs in English. UI text must be Arabic RTL via `lang/` files (zero hardcoded strings).
- Plan first (max 8 lines) and wait for explicit approval before implementing any slice. Follow `.agents/skills/implementation-slice/SKILL.md`.
- Do not expand scope silently or run destructive/production commands without explicit approval.

## Definition of Done
- Feature, unit, policy/scope, and concurrency/arch Pest tests written and passing.
- `composer check` (`pint --test`, `phpstan analyse`, `pest`) passes with zero errors, and `docs/` are updated.
