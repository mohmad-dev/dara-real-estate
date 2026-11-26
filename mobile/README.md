# Brokerage Mobile & Web App (`mobile/`)

Unified Arabic RTL Flutter application (`Android`, `iOS`, `Flutter Web`) for the **Beni Suef Real Estate Brokerage Platform**, consuming the `/api/v1` REST API (`docs/API_V1.md`) and implementing the `Obsidian • Travertine • Emerald • Brass` design system (`docs/BRAND_GUIDELINES.md`).

## Features
- **Customer & Buyer Mode:**
  - Editorial Obsidian Home with live database stats, Beni Suef Neighborhood Spotlight Bento cards, tabbed showcase (`الكل` / `للبيع` / `بالتقسيط` / `للإيجار`), and interactive Installment Simulator.
  - Full Catalog search (using backend `ArabicNormalizer`), multi-filter bottom sheet, and pagination.
  - Listing Detail view with swipeable gallery, Fullscreen `InteractiveViewer` lightbox, `Geist Mono` price/m², active-tenancy disclosure, approved installment plans, WhatsApp CTA, and consent-gated Viewing Request form (disabled automatically when reserved).
  - Saved Favorites & Side-by-Side Comparison Matrix (up to 3 units, synced via `GET /api/v1/listings?codes=...`).
- **Owner Portal:**
  - **My Portal (`بوابتي`)**: Authenticated owner dashboard (`POST /api/v1/owner/portal/login` with phone + property/tracking code, `X-Owner-Token` session stored in `flutter_secure_storage`) showing live property review/availability status, aggregate viewing & inquiry counts (zero buyer PII), and quick inline price/status change requests.
  - New property submission (`POST /api/v1/owner-submissions`) with multi-photo upload (`image_picker`) stored on `private` disk and separate consents.
  - Change request submission (`price_change`, `report_sold`, `report_rented`, `update_details`, `remove_listing`) and `REQ-...` tracking lookup.
- **Staff & Agent Mode (Sanctum):**
  - Token-based authentication stored in `flutter_secure_storage`, plus `POST /api/v1/staff/device-tokens` ready for FCM/APNs push registration.
  - Scoped CRM customers (`masked_phone`, audited `reveal-phone`, interaction logging), inquiries status transitions, viewings schedule modal (`جدولة معاينة`) + reschedule/status updates, **Matches Tab (`الترشيحات`)** consuming `GET /api/v1/staff/matches`, and database notifications.

## Running Locally
```powershell
$env:PATH = "D:\flutter\bin;$env:PATH"
$env:PUB_CACHE = "D:\pub_cache"

cd mobile
flutter pub get

# Run tests & static analysis
flutter analyze
flutter test

# Preview in Chrome (connects to http://localhost:8088/api/v1)
flutter run -d chrome

# Build Web release bundle (pass --no-tree-shake-icons on Windows paths containing non-ASCII characters)
flutter build web --release --no-tree-shake-icons

# Run on Android Emulator (connects automatically to http://10.0.2.2:8088/api/v1)
flutter run -d android
```

You can override the API base URL at build/run time:
```powershell
flutter build web --release --no-tree-shake-icons --dart-define=API_BASE_URL=https://api.example.com/api/v1
```
