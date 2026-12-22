# AGENTS.md — guide for AI coding agents working on SafeSite EHS

Read this first. Task playbooks are in [SKILLS.md](SKILLS.md); categorized implementation details live in [.kilo/agent-instructions/](.kilo/agent-instructions/).

SafeSite EHS — Laravel 12 + Alpine.js industrial safety & EHS management web application.
- **Backend:** PHP / Laravel
- **UI:** Blade + Tailwind 3 + Alpine.js (no JS framework, no Vite at runtime)
- **Data:** SQLite by default (portable to MySQL/PostgreSQL)

## Commands

- `php artisan serve` — dev server
- `php artisan migrate:fresh --seed --force` — demo data (password for all demo users: `Password123!`)
- `npm install && npm run build` — rebuild Tailwind CSS after touching class names
- `DB_DATABASE=/tmp/x.sqlite php artisan ehs:selftest` — 52 checks; wipes the configured DB, always use a scratch DB
- `python3 tests/e2e.py` — 101 HTTP checks against `artisan serve --port=8099`
- `php artisan ehs:send-reminders` — idempotent daily notifier (scheduled 07:00 in `routes/console.php`)

## Definition of done

`php -l` clean → `ehs:selftest` green → `tests/e2e.py` green → no `local.ERROR` in `storage/logs/laravel.log`. Never claim a change works without running these.

## Detailed instructions

- [Stack & commands](.kilo/agent-instructions/stack-commands.md)
- [Architecture — backend, Alpine.js UI, data layer](.kilo/agent-instructions/architecture.md)
- [Invariants (do not break)](.kilo/agent-instructions/invariants.md)
- [Conventions & gotchas](.kilo/agent-instructions/conventions-gotchas.md)
- [7 feature areas](.kilo/agent-instructions/features.md)
- [Task playbooks](.kilo/agent-instructions/skills.md)
