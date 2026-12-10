# Absensi PKL

Laravel 12 / PHP 8.3+ (production 8.4), Blade, Vite. Roles: mentor and peserta.

## Local development

Copy `.env.example` to `.env`, configure database, run `composer install`, `php artisan key:generate`, `php artisan migrate`, `npm ci`, `npm run build`, then `php artisan serve`. PHP extensions include pdo_pgsql, pdo_sqlite, mbstring, zip, intl, gd, openssl, curl.
To create the first mentor, configure MENTOR_EMAIL and MENTOR_PASSWORD (12+ characters), optionally MENTOR_NAME and MENTOR_PHONE, then run `php artisan db:seed`. No default password. Existing accounts are preserved.

## Verification

`php artisan test`, `vendor/bin/pint --test`, `npm run build`. Browser tests use an isolated database and `.vercel/e2e-auth.json`; never point them at production.

## Vercel

Deploy with official Container framework using Dockerfile.vercel. Persistent PostgreSQL (Neon), database sessions/cache, private Vercel Blob for uploads. Configure APP_KEY, APP_URL, DATABASE_URL (SSL required), BLOB_READ_WRITE_TOKEN. Preserve APP_KEY across deployments. Run additive migrations through the direct Neon endpoint, not the pooled endpoint. Never run migrate:fresh on production.
`npx vercel deploy --prod --yes`. Production debug is disabled and HTTPS cookies enabled. No separate API host or cross-origin CORS required.

## Notifications

Production FONNTE_ENABLED is controlled by Vercel environment variables. WhatsApp group delivery was tested and confirmed by the owner. Email remains disabled. Set FONNTE_TOKEN, FONNTE_TEST_NUMBER and optionally FONNTE_GROUP_ID (numeric group ID ending @g.us, not invite link). NOTIFICATION_ADMIN_EMAILS controls access to notification settings. Group mode sends each attendance event once to the configured group; summaries are deduplicated per day and mentor. Individual mode requires recipient consent in profile. Do not commit credentials.
CRON_SECRET protects POST /internal/tasks. Vercel Schedules invokes once on weekdays at 16:30 Asia/Jakarta with additional Hobby jitter up to 15 minutes. FONNTE_DIGEST_ONLY=true suppresses individual events and reminders, including previously queued individual messages. One consolidated attendance and same-day logbook summary is sent per group per day. The handler allows up to one hour of scheduling delay. Pending messages are encrypted in PostgreSQL and cleared after processing; no permanent worker is required. Timeout outcomes are unknown and not retried automatically. Fonnte acceptance does not prove handset delivery. For email use a real configured SMTP transport before enabling.

Sources: https://vercel.com/kb/guide/deploy-php-on-vercel-with-docker ; https://vercel.com/docs/schedules/configuration ; https://docs.fonnte.com/api-send-message/
