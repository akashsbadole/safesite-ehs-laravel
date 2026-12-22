# Stack & Commands

## Stack

Laravel 12 · PHP ≥ 8.2 · SQLite by default (MySQL/PostgreSQL supported — keep queries portable, no DB-specific SQL) · Blade + Tailwind 3 (pre-built to `public/css/app.css`) · Alpine.js (`public/js/alpine.min.js`) · no JS framework, no Vite at runtime · only dependency: `laravel/framework`.

## Commands

| Command | Purpose |
|---|---|
| `php artisan serve` | dev server |
| `php artisan migrate:fresh --seed --force` | demo data (password: `Password123!`) |
| `npm install && npm run build` | rebuild Tailwind CSS after touching class names |
| `DB_DATABASE=/tmp/x.sqlite php artisan ehs:selftest` | 48 checks — WIPES the DB, always use a scratch DB |
| `python3 tests/e2e.py` | 101 HTTP checks against `artisan serve --port=8099` |
| `php artisan ehs:send-reminders` | idempotent daily notifier (07:00 in `routes/console.php`) |

**Definition of done:** `php -l` clean → `ehs:selftest` green → `tests/e2e.py` green → no `local.ERROR` in `storage/logs/laravel.log`. Never claim a change works without running these.
