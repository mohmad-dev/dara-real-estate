# Production Deployment & Operations Runbook

This runbook describes how to deploy, operate, back up, and restore the **Real Estate Brokerage Platform** on an Ubuntu 24.04 LTS VPS.

---

## 1. Server Prerequisites

- **OS:** Ubuntu 24.04 LTS (x86_64 or arm64)
- **PHP:** `8.4-fpm` & `8.4-cli` with extensions: `pgsql`, `pdo_pgsql`, `bcmath`, `gd`, `exif`, `intl`, `zip`, `mbstring`, `opcache`, `xml`, `curl`
- **Database:** PostgreSQL **18.7** (with `pg_trgm` extension available)
- **Web Server:** Nginx with TLS 1.2 / 1.3 (Certbot / Let's Encrypt)
- **Process Manager:** `systemd` or `supervisor` for the `database` queue worker
- **Node.js:** `22.x` LTS (only required during build/CI)

---

## 2. Environment Configuration (`.env`)

Copy `.env.example` to `.env` on the server and set real production values (never commit `.env`):

| Variable | Production Requirement |
| :--- | :--- |
| `APP_ENV` / `APP_DEBUG` | `production` / `false` |
| `APP_KEY` | Generated once via `php artisan key:generate` |
| `APP_URL` | `https://your-domain.example` |
| `DB_*` | Dedicated PostgreSQL 18.7 database & least-privilege role |
| `PHONE_HMAC_KEY` | Cryptographically random 64-char hex secret (`openssl rand -hex 32`) — **never rotate without re-hashing phones** |
| `SESSION_SECURE_COOKIE` | `true` (paired with `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`) |
| `QUEUE_CONNECTION` / `CACHE_STORE` / `SESSION_DRIVER` | `database` (no Redis required in V1) |
| `SECURITY_CSP_ENABLED` | `true` |
| `PUBLIC_FORM_RATE_LIMIT` | `5` (requests per minute per IP bucket) |
| `PHONE_REVEAL_RATE_LIMIT` | `10` (reveals per minute per staff user) |
| `BACKUP_DISK` / `BACKUP_ARCHIVE_PASSWORD` | `backups` (or `s3`) + strong archive password (`openssl rand -base64 32`) |
| `ANALYTICS_SCRIPT_URL` | Optional privacy-friendly analytics script URL (e.g. Plausible/Umami), leave empty to disable |

---

## 3. Storage & Directory Permissions

Ensure the web/FPM user (`www-data`) owns writable runtime directories while keeping private files outside `public/`:

```bash
php artisan storage:link
mkdir -p storage/app/private storage/app/public storage/app/backups
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
chmod 750 storage/app/private storage/app/backups
```

- `storage/app/private`: Ownership documents, listing agreements, and unapproved owner photo uploads (served only through authenticated `PrivatePropertyMediaController`).
- `storage/app/public`: Approved, EXIF-stripped WebP conversions (`thumb`, `card`, `gallery`) exposed via `public/storage`.
- `storage/app/backups`: Private backup archives created by `spatie/laravel-backup`.

---

## 4. Nginx Configuration

```nginx
server {
    listen 80;
    server_name your-domain.example;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name your-domain.example;

    root /var/www/brokerage/public;
    index index.php;

    ssl_certificate /etc/letsencrypt/live/your-domain.example/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/your-domain.example/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;

    client_max_body_size 25M;
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    # Block dotfiles and private storage paths
    location ~ /\.(?!well-known).* {
        deny all;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Livewire 4 hashed update endpoints (/livewire-{hash}/update) are routed via index.php
    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }
}
```

---

## 5. Queue Worker & Scheduler Cron

### Queue Worker (`systemd`: `/etc/systemd/system/brokerage-queue.service`)

```ini
[Unit]
Description=Brokerage Platform Queue Worker
After=network.target postgresql.service

[Service]
User=www-data
Group=www-data
Restart=always
RestartSec=3
WorkingDirectory=/var/www/brokerage
ExecStart=/usr/bin/php artisan queue:work database --sleep=3 --tries=3 --max-time=3600

[Install]
WantedBy=multi-user.target
```

### Laravel Scheduler Cron (`/etc/cron.d/brokerage-scheduler`)

```cron
* * * * * www-data cd /var/www/brokerage && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

Scheduled jobs in `routes/console.php`:
- `brokerage:expire-reservations` — every 15 minutes
- `brokerage:send-follow-up-reminders` — hourly
- `brokerage:send-verification-reminders` — daily at `09:00`
- `backup:clean` — daily at `02:00`
- `backup:run` — daily at `02:30`
- `backup:monitor` — daily at `03:00`

---

## 6. Release / Deployment Checklist

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan filament:cache-components
php artisan icons:cache
php artisan queue:restart
```

Run `composer check` in CI (`.github/workflows/ci.yml`) before every production release.

---

## 7. Backup & Restore SOP (Verified on PostgreSQL 18.7)

### Create a Manual Backup

```bash
php artisan backup:run
```

Backups are written to `storage/app/backups/<BACKUP_NAME>/` (or S3 if configured) containing the `pgsql` SQL dump and `storage/app/private` + `storage/app/public`.

### Restore Drill Procedure (Isolated Scratch Database)

1. Extract the latest backup archive into a temporary directory:
   ```bash
   mkdir -p /tmp/restore_drill
   unzip -P "$BACKUP_ARCHIVE_PASSWORD" /path/to/backup.zip -d /tmp/restore_drill
   ```
2. Restore the PostgreSQL dump into a clean database:
   ```bash
   createdb -h 127.0.0.1 -U sail brokerage_restore_drill
   psql -h 127.0.0.1 -U sail -d brokerage_restore_drill -f /tmp/restore_drill/db-dumps/postgresql-brokerage.sql
   ```
3. Verify table counts (`users`, `properties`, `listings`, `deals`, `ledger_entries`) match expected counts.
4. Restore `storage/app/private` and `storage/app/public` from `/tmp/restore_drill/` when performing a full disaster recovery.
5. Remove `/tmp/restore_drill` after verification.
