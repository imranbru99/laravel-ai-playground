# Production Deployment Guide (Ubuntu VPS + FastPanel + nginx + PHP-FPM + Supervisor)

This guide covers deploying **Laravel AI Playground** to an Ubuntu 24.04 VPS managed with **FastPanel**, **nginx**, **PHP 8.4-FPM**, **MySQL 8**, **Redis**, and **Supervisor (Laravel Horizon)**.

---

## 1. Server Requirements

- Ubuntu 22.04 / 24.04 LTS
- PHP 8.3+ or 8.4 (`php8.4-fpm`, `php8.4-cli`, `php8.4-mysql`, `php8.4-redis`, `php8.4-mbstring`, `php8.4-xml`, `php8.4-bcmath`, `php8.4-intl`, `php8.4-curl`, `php8.4-zip`, `php8.4-gd`)
- MySQL 8.0+
- Redis 7+
- Composer 2.7+ & Node.js 22+/24+
- Supervisor

---

## 2. nginx Configuration (FastPanel Custom Site Directives)

> **Critical for SSE streaming:** nginx buffers FastCGI responses by default. Without disabling buffering on `/playground/stream`, tokens will not stream incrementally to the browser.

Add the following to your FastPanel site's nginx configuration (`location` overrides):

```nginx
# 1. Server-Sent Events streaming endpoint — disable buffering and extend read timeout ONLY here
location = /playground/stream {
    try_files $uri /index.php?$query_string;

    # Disable nginx & gzip buffering so every SSE token flushes immediately
    gzip off;
    proxy_buffering off;
    fastcgi_buffering off;
    fastcgi_request_buffering off;
    fastcgi_keep_conn on;

    # Raise timeout for long AI responses ONLY on the stream route
    fastcgi_read_timeout 180s;
    fastcgi_send_timeout 180s;

    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $realpath_root/index.php;
    fastcgi_pass unix:/run/php/php8.4-fpm.sock;
}

# 2. Standard Laravel routes (keep strict short timeouts)
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ \.php$ {
    fastcgi_read_timeout 60s;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    fastcgi_pass unix:/run/php/php8.4-fpm.sock;
}
```

The application also sends `X-Accel-Buffering: no` and releases the PHP session lock (`session()->save()`) before entering the SSE loop so concurrent Compare Mode streams never block one another.

---

## 3. PHP-FPM Worker Sizing & Concurrent Stream Limits

Long-lived SSE streams hold one PHP-FPM worker open for the duration of each active stream (including up to 3 simultaneous workers during a 3-model Compare Mode run).

- **Application guard:** `max_concurrent_streams_per_user` (configured in `/admin/platform-settings`, default `3`) prevents any single user from saturating the worker pool.
- **PHP-FPM pool sizing (`/etc/php/8.4/fpm/pool.d/www.conf`):**
  - Estimate ~60–80 MB RSS per worker.
  - On a **4 GB RAM** VPS (with MySQL + Redis): set `pm = dynamic`, `pm.max_children = 24`, `pm.start_servers = 6`, `pm.min_spare_servers = 4`, `pm.max_spare_servers = 10`, `pm.max_requests = 500`.
  - On an **8 GB RAM** VPS: `pm.max_children = 50`.
  - Set `request_terminate_timeout = 200s` (slightly above the 180s stream timeout).

---

## 4. Supervisor for Laravel Horizon

Create `/etc/supervisor/conf.d/laravel-ai-playground-horizon.conf`:

```ini
[program:laravel-ai-playground-horizon]
process_name=%(program_name)s
command=php /var/www/ai-playground/current/artisan horizon
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/ai-playground/shared/storage/logs/horizon.log
stopwaitsecs=3600
```

Reload Supervisor:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start laravel-ai-playground-horizon
```

---

## 5. Cron for Laravel Scheduler

The scheduler runs:
- `attachments:prune` **hourly** (deletes private vision/PDF files after 24 hours)
- `data:prune-retention` **daily at 02:30 UTC** (purges runs and expired links older than `data_retention_days`)

Add to `www-data`'s crontab (`sudo crontab -u www-data -e`):

```cron
* * * * * cd /var/www/ai-playground/current && php artisan schedule:run >> /dev/null 2>&1
```

---

## 6. Environment Production Settings (`.env`)

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
REDIS_CLIENT=phpredis
```

---

## 7. Zero-Downtime Deployment Steps

Using symlinked releases (`/var/www/ai-playground/releases/<timestamp>` -> `/var/www/ai-playground/current` with shared `.env` and `storage/`):

```bash
cd /var/www/ai-playground/releases/$RELEASE
ln -nfs /var/www/ai-playground/shared/.env .env
rm -rf storage && ln -nfs /var/www/ai-playground/shared/storage storage

composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
npm ci && npm run build

php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan filament:optimize

ln -nfs /var/www/ai-playground/releases/$RELEASE /var/www/ai-playground/current
sudo systemctl reload php8.4-fpm
php /var/www/ai-playground/current/artisan horizon:terminate
```

---

## 8. Backups

- Schedule daily encrypted MySQL dumps (`mysqldump --single-transaction --routines --triggers laravel_ai_playground | gzip`) off-site (S3 / Backblaze B2).
- Back up `APP_KEY` securely in your password vault — **losing `APP_KEY` makes encrypted `user_api_keys` and 2FA secrets unrecoverable**.
- Private vision/PDF uploads expire after 24 hours and do not need long-term archival backups.
