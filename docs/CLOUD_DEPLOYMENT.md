# Dara Cloud Deployment Guide

## 1. Required Production Environment (`.env`)
- `APP_NAME="دارا"`
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://your-domain.com`
- `APP_LOCALE=ar`
- `DB_CONNECTION=pgsql` (PostgreSQL 18.x)
- `QUEUE_CONNECTION=database`
- `CACHE_STORE=database`
- `SESSION_DRIVER=database`
- `SESSION_SECURE_COOKIE=true` (when served over HTTPS)
- `PHONE_HMAC_KEY=<random-64-char-hex-string>`
- `CORS_ALLOWED_ORIGINS=https://your-domain.com`
- `BROKERAGE_WHATSAPP_NUMBER=<official-whatsapp-number>`
- `BROKERAGE_VERIFICATION_INTERVAL_DAYS=1`

> Note: `bootstrap/app.php` trusts reverse proxies (`$middleware->trustProxies(at: '*')`) so HTTPS detection, HSTS, and rate limiting use the real visitor IP behind Cloudflare, Nginx, Caddy, or Railway.

## 2. Post-Deploy Commands
Run on the production container/server after pulling code and installing PHP + Node dependencies:
```bash
php artisan migrate --force
php artisan storage:link
npm ci && npm run build
php artisan optimize
php artisan filament:cache-components
```

## 3. Background Workers & Scheduler
- **Queue worker** (Supervisor/systemd):
  `php artisan queue:work --sleep=3 --tries=3 --max-time=3600`
- **Scheduler** (Cron every minute):
  `* * * * * cd /var/www/html && php artisan schedule:run >> /dev/null 2>&1`

## 4. Before Going Live
- Remove any seeded demo listings/properties/users and create real admin/staff accounts.
- Verify `/sitemap.xml`, `/robots.txt`, `/map`, and `/admin/login` return HTTP 200 over HTTPS.

## 5. Android Release APK Build
1. Create `mobile/android/key.properties` with `storeFile`, `storePassword`, `keyAlias`, and `keyPassword`.
2. Build with the production API base URL:
   ```bash
   flutter build apk --release --dart-define=API_BASE_URL=https://your-domain.com
   ```
3. Copy `build/app/outputs/flutter-apk/app-release.apk` to `public/downloads/dara-app.apk` if distributing via `/download-app`.

## 6. Free Cloud Deployment (Render.com + Supabase)
1. **Database (Supabase Free PostgreSQL):**
   - In Supabase Dashboard -> **Connect** -> **Session Pooler** (IPv4, port `5432`).
   - **Important:** Render Free Tier uses IPv4 outbound networking, whereas Supabase's direct `db.<ref>.supabase.co` host is IPv6-only. Always use the **Session Pooler** host (e.g. `aws-0-eu-central-1.pooler.supabase.com`) and username (`postgres.<project-ref>`), which supports Laravel prepared statements and `lockForUpdate()`.
2. **GitHub & Render Blueprint:**
   - Push the repository (including `Dockerfile`, `.dockerignore`, `docker/render-entrypoint.sh`, and `render.yaml`) to a private/public GitHub repo.
   - In Render Dashboard -> **New** -> **Blueprint**, select the repo; Render reads `render.yaml` (`plan: free`, `region: frankfurt`, `healthCheckPath: /up`).
   - Fill the `sync: false` secrets (`APP_KEY`, `APP_URL`, `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `PHONE_HMAC_KEY`, `CORS_ALLOWED_ORIGINS`, `BROKERAGE_WHATSAPP_NUMBER`).
3. **After First Boot:**
   - On first boot with `SEED_DEMO_ON_BOOT=true`, migrations and initial seed run automatically if `locations` is empty.
   - Once you create real admin accounts and listings, set `SEED_DEMO_ON_BOOT=false` in Render Environment Variables.

## 7. Free Card-Free Deployment (Hugging Face Spaces + Supabase)
1. **Create a Space (No Credit Card):**
   - Open `https://huggingface.co/new-space`, name it `dara-real-estate`, select **Docker** SDK (`Blank`), visibility **Public** (free CPU: 2 vCPU / 16 GB RAM).
   - `README.md` already declares `sdk: docker` and `app_port: 7860`, matching `Dockerfile`.
2. **Add Space Secrets & Variables (`Settings -> Variables and secrets`):**
   - Put secrets (`APP_KEY`, `DB_PASSWORD`, `PHONE_HMAC_KEY`) in **Repository secrets**, and non-secret config (`APP_NAME`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT=5432`, `DB_DATABASE=postgres`, `DB_USERNAME`, `DB_SSLMODE=require`, `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `BROKERAGE_VERIFICATION_INTERVAL_DAYS=1`, `SEED_DEMO_ON_BOOT=true`) in **Variables**.
   - Use Supabase **Session Pooler** (IPv4, port `5432`, `postgres.<project-ref>`).
3. **Push to Space:**
   ```bash
   git remote add hf https://huggingface.co/spaces/<your-hf-username>/dara-real-estate
   git push hf master:main
   ```
   Your live app will be available at `https://<your-hf-username>-dara-real-estate.hf.space`.
