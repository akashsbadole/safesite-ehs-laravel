# AGENTS.md — guide for AI coding agents working on SafeSite EHS

Read this first. Task playbooks are in [SKILLS.md](SKILLS.md).

## Stack
Laravel 12 · PHP ≥ 8.2 · SQLite by default (MySQL/PostgreSQL supported — keep queries portable, no DB-specific SQL) · Blade + Tailwind 3 (pre-built to `public/css/app.css`) · Alpine.js (`public/js/alpine.min.js`) · no JS framework, no Vite at runtime · only dependency: `laravel/framework`.

## Commands
```bash
php artisan migrate:fresh --seed --force      # demo data (password for all demo users: Password123!)
php artisan serve                             # dev server
npm install && npm run build                  # rebuild CSS after touching any class names in views/PHP
DB_DATABASE=/tmp/x.sqlite php artisan ehs:selftest   # 48 checks — WIPES the configured DB, always use a scratch DB
python3 tests/e2e.py                          # 101 HTTP checks against a freshly seeded `artisan serve --port=8099`
php artisan ehs:send-reminders                # idempotent daily notifier (scheduled 07:00 in routes/console.php)
```
**Definition of done for any change:** `php -l` clean, `ehs:selftest` green, `tests/e2e.py` green, `storage/logs/laravel.log` has no `local.ERROR`. Do not claim something works without running these.

## Architecture map
| Path | Purpose |
|---|---|
| `config/ehs.php` | Roles, permission-related lists, severities, incident/permit/equipment taxonomies, permit checklists, AI model names |
| `config/registers.php` | **Config-driven CRUD registers** (chemicals, equipment, compliance, contractors, observations, drills, contacts, courses, zones, sites, work-hours) rendered by `RegistryController` |
| `app/Models/User.php::allows($action,$module)` | **Single source of truth for authorization** (`@allows` Blade directive, `Gate 'ehs'`, `Controller::allow()`) |
| `app/Models/Concerns/` | `BelongsToSite` (global scope + default site), `Auditable` (audit log on create/update/delete), `HasAttachments` (attachments, comments, audit trail) |
| `app/Http/Middleware/SetCurrentSite.php` | Binds `current_site` (forced for site-bound users). **Prepended before `SubstituteBindings`** in `bootstrap/app.php` |
| `app/Services/Kpi.php` | One KPI snapshot used by dashboard, reports, API, AI context |
| `app/Services/Ai/` | `AiClient` (Gemini/OpenAI over `Http`), `AiTasks` (prompts + sanitizers), `Fallbacks` (offline rule-based equivalents), `Copilot`, `Insights` |
| `app/Services/{Notifier,TrainingService,ChemicalCheck}.php` | Cross-cutting domain services |
| `app/Support/` | `Ui` (badge tones), `Expiry`, `Ref` (reference numbers), `Score`, `RegisterHooks` |
| `resources/views/components/` | `x-field`, `x-badge`, `x-kpi`, `x-matrix`, `x-bars`, `x-page-header` |
| `database/seeders/DemoSeeder.php` | Realistic demo workspace (2 sites, 11 users, all modules) |

## Invariants — do not break these
1. **Authorization:** every controller action calls `$this->allow($action, $module)`; every nav/button uses `@allows`. Add new modules to `User::allows()` rules and `config/ehs.php` lists, never ad-hoc `if ($user->role === …)` in controllers.
2. **Site isolation:** any model holding site data uses `BelongsToSite` and has a `site_id` column. Never resolve records with `withoutGlobalScopes()` in request code (only in console jobs). Route-model binding is safe only because `SetCurrentSite` runs first — keep the priority line in `bootstrap/app.php`.
3. **Segregation of duties:** CAPA verifier ≠ assignee, permit approver ≠ requester, risk approver ≠ assessor (admin may override). Closing an incident requires a root cause and all linked CAPA closed. API cannot close CAPA.
4. **Audit:** state-changing models include `Auditable`. Passwords/tokens are excluded in `AuditLog::record`.
5. **AI output is untrusted.** Every task result passes through `AiTasks::sanitize()` (enums repaired, numbers clamped, residual ≤ inherent, risk never below computed). Prompts treat user/site text as data. Every AI feature must have an offline fallback in `Fallbacks`/`Copilot::offline` and must degrade gracefully (`AiException` → flash/JSON error, never a 500).
6. **Secrets:** AI keys are stored with `Setting::put($k,$v,true)` (encrypted with `APP_KEY`), never logged, never rendered back to the browser.
7. **Uploads** go to the private `local` disk and are served only via `AttachmentController` (authenticated, site-scoped via the morph owner). Validate mimes and size.
8. **Output escaping:** Blade `{{ }}` only for user text. The few `@js()` uses embed server data; never build HTML from model/AI text with `{!! !!}` or Alpine `x-html` without escaping (see the copilot `esc()` helper).
9. **Demo credentials** exist only in `DemoSeeder`; never add default users to migrations.

## Gotchas learned the hard way
- **Arrow functions capture by value** — they cannot append to a parent array (bug found in `Insights::heuristic`); use `function () use (&$arr)`.
- **`throttle:N,M` shares one bucket per IP across all routes.** Use the named limiters in `AppServiceProvider` (`ai`, `api`, `password-reset`).
- **Tailwind only sees literal class names.** Never assemble classes with string concatenation/`str_replace`; list full class strings, then `npm run build`.
- **`Http::fake()` stubs accumulate** (first match wins). In tests reset with `Http::swap(new Factory)` (see `SelfTest::fake`).
- `View::composer` data is only available to the listed views (`layouts.app`, `dashboard.*`, `reports.*`) — add a view pattern there if a new page needs `$orgName`/`$activeSite`.
- Don't put JSON inside HTML attributes in Blade components; pass data via `x-data="{ foo: @js($foo) }"`.
- `x-field` accepts arrays or Collections for `options`; list arrays are auto-keyed by value.
- Blade `<x-field name="gas[o2]">` → error keys use dot notation (`gas.o2`); the component handles the conversion.

## Conventions
PSR-12 / Laravel style; thin controllers, domain logic in `app/Services`; validate with `$request->validate()` (allow-list rules); money/time in UTC-agnostic Carbon; reference numbers via `Ref::next()`; status/severity badges via `<x-badge :v="…">` (add tones in `Ui::tone`). Keep views mobile-first (44 px touch targets, `.input`, `.btn`). Prefer extending `config/registers.php` over writing a new CRUD controller.
