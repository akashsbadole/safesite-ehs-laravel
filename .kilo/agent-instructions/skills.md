# Task Playbooks

Each skill = **when to use it → steps → files → verify**. Conventions and invariants are in [AGENTS.md](AGENTS.md); read it first.

Every skill ends with the same gate: `php -l` on touched files → `DB_DATABASE=/tmp/x.sqlite php artisan ehs:selftest` → `python3 tests/e2e.py` → no `local.ERROR` in `storage/logs/laravel.log`.

---

## 1. Add a simple register (list/create/edit/show/delete/CSV/attachments/audit)

**When:** a flat record type (e.g. "Near-miss locations", "Vehicles", "Permits to dig register").

1. Migration in `database/migrations/` (add `site_id` + optional `zone_id`, index both).
2. Model in `app/Models/` using `Auditable`, `BelongsToSite`, optionally `HasAttachments`; define `casts()` (arrays → `'array'`, dates → `'date'`) and a `zone()` relation if it has a zone.
3. Add an entry to `config/registers.php` (copy the closest one): `model, module, title, singular, with, search, order, columns, fields`. Field types: `text textarea number date datetime select zone user multi lines bool`. Rules use `{id}` placeholder for unique-ignore.
4. Permissions: `module` string must make sense in `User::allows()` (default rules already cover unknown modules by role). Add it to `worker_create` in `config/ehs.php` if workers may create. If integrity-sensitive, add to `manager_modules`.
5. Navigation: add a row to `$groups` in `resources/views/layouts/app.blade.php` (`route('registry.index','your-key')`, match pattern `r/your-key*`).
6. Attachments need an alias: add the model to `AttachmentController::MAP` if you want uploads/comments.
7. Seed a few rows in `DemoSeeder::registers()`.

**Verify:** page loads for all roles (extend `$pages`/`$deny` in `SelfTest`), create → show → edit → delete via `tests/e2e.py` pattern.

---

## 2. Add a full module with workflow (own controller & views)

**When:** the record has a lifecycle, approvals or custom screens (see `PermitController`, `CapaController`).

1. Migration + model (as above). Reference numbers: `Ref::next('PFX','table')`.
2. Controller in `app/Http/Controllers/`; first line of every action: `$this->allow('view|create|update|approve|delete','module')`. State changes go through one `transition()` method with an `->whereIn('action',[…])` route constraint.
3. Encode business rules **server-side** (e.g. segregation of duties, required evidence) and return `back()->with('error', …)`; never rely on hidden buttons.
4. Routes in `routes/web.php` inside the `auth` + `site` group.
5. Views under `resources/views/<module>/` using `x-page-header`, `x-field`, `x-badge`, and the partials `partials.attachments|comments|audit`.
6. Notifications: `Notifier::send($users, $title, $body, route(...,false), $key)` (the `$key` makes it idempotent). Add periodic reminders in `SendReminders`.
7. Add KPIs (skill 5), nav entry, seed data, role expectations in `SelfTest`.

**Verify:** transition happy path **and** every guard (wrong role, wrong state, own-record approval) in `tests/e2e.py`.

---

## 3. Add an AI task

**When:** a new "AI does X for me" button.

1. Add the task name to `AiTasks::TASKS`; write the prompt in `AiTasks::prompt()` (instruction + JSON schema in plain words; pass user text as *data*, truncated with `self::s($v,$max)`).
2. Write `AiTasks::<task>()` **sanitizer**: coerce every field, `pick()` enums, clamp numbers, cap array lengths. Assume the model is adversarial or wrong.
3. Write the offline equivalent in `Fallbacks::<task>()` (rule/template based) — return the **same shape as the sanitizer output**.
4. Call `AiTasks::run('<task>', $payload, $image=null, fn () => Fallbacks::<task>(…))` from a controller; catch `AiException` and return a friendly error (`$e->status` 401/429/501/502). Protect the route with `throttle:ai` and `allow('ai','ai')`.
5. UI: a button that posts via `fetch` with the CSRF header (see `incidents/show.blade.php` `rca()` or `ai/tools.blade.php`) and shows an "offline" notice when `offline: true`. AI output must pre-fill an **editable** form, never save silently.
6. Extend `SelfTest`: add the hostile-payload sanitizer check and an error-mapping check using `$this->fake([...])`.

**Verify:** works with no key (offline), with faked key (selftest), and ideally once with a real key (Admin → Settings → Test connection).

---

## 4. Add or change a role / permission

1. Add the role label to `config('ehs.roles')` (+ DB values are plain strings, no migration).
2. Edit the `match` in `User::allows()` — keep it deny-by-default.
3. Update `$deny` table in `SelfTest` and the permission matrix section; update the README role table.
4. Check nav visibility (`@allows` in `layouts/app`).

**Verify:** selftest page matrix proves 200/403 for every page × role.

---

## 5. Add a KPI / dashboard tile / report line

1. Compute it in `App\Services\Kpi::snapshot()` (single source of truth; keep it site-scoped by using models, not raw `DB::table`, unless the table has no site scope).
2. Show it with `<x-kpi>` in `dashboard/index.blade.php`; add a line to `Insights::heuristic()` (rules) and `Insights::facts()` (LLM fact sheet) if it should drive recommendations.
3. Add to `reports/index.blade.php` and, if useful externally, `Api\V1Controller::kpis`.
4. Add a numeric assertion to `SelfTest` "KPI mathematics" (recompute independently).

---

## 6. Add a permit type or checklist

Edit `config('ehs.permit_types')` and `config('ehs.permit_checklists.<type>')` (every item must be ticked before submit). Special rules (like confined-space gas limits) go in `PermitController::gasWarnings()` and the form's Alpine block (`permits/form.blade.php`). No migration needed.

---

## 7. Add a checklist template (data, not code)

UI: Inspections → Templates → New, one item per line `Section :: Question :: critical`. For default content add it to `DemoSeeder::checklists()`.

---

## 8. Add a reminder / scheduled job

Extend `SendReminders::handle()`; always pass an idempotency key to `Notifier::send` (include the date/week/month so it repeats at the right cadence). Console jobs run **without** a current site — use `withoutGlobalScopes()` there only. Schedule lives in `routes/console.php`; production needs the cron entry from the README.

---

## 9. Add an API endpoint

Add a method to `Api\V1Controller` and a route in `routes/api.php` (group already has `api.token` + `throttle:api`). Call `$this->allow()` as for the UI so roles apply. Resolve records with `Model::findOrFail($id)` **after** auth (not implicit binding). Never allow state changes that the UI guards behind human verification.

---

## 10. Change styling / markup

Use existing classes (`.btn .btn-primary .input .label .card .badge .th .td`). After adding any new Tailwind utility in views or PHP, run `npm install && npm run build` and commit `public/css/app.css`. Never construct class names dynamically.

---

## 11. Move to MySQL / PostgreSQL

Set `DB_CONNECTION=mysql|pgsql`, host/db/user/pass in `.env`, run `php artisan migrate --force`. The schema uses only portable types (JSON columns, no raw SQL except `orderByRaw` CASE in `CapaController`, which is portable). Re-run selftest on the target DB engine in a scratch schema.

---

## 12. Release checklist

1. `composer install --no-dev --optimize-autoloader`, `npm run build`.
2. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, HTTPS `APP_URL`, mail driver, strong DB credentials.
3. `php artisan migrate --force && php artisan optimize`.
4. Remove or rotate demo users; confirm `EHS_ALLOW_REGISTRATION=false` unless intended.
5. Cron for `schedule:run`; back up DB + `storage/` + `APP_KEY`.
6. Smoke: log in, create incident, upload a file, AI Settings → Test connection.

---

## 13. Debugging

- Errors: `storage/logs/laravel.log` (`grep local.ERROR`).
- 403 surprise: check `User::allows()` and the module string used in `allow()`/`@allows`.
- Record "not found" for a legit user: current site scope (`SetCurrentSite`) — check `users.site_id` and the site switcher.
- Missing `$orgName`/`$activeSite`: view not listed in the composer in `AppServiceProvider`.
- Odd styles: forgot `npm run build`.
- Mail: `MAIL_MAILER=log` writes messages to the log (reset links included).
