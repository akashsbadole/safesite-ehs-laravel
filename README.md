# SafeSite EHS — Environment, Health & Safety Management Platform

A multi-site EHS platform on **Laravel 12 / PHP 8.2+** with login, role-based access, audit trail, AI assistance (works with or without an API key) and a REST API. Server-rendered Blade + Tailwind + Alpine — no Node build needed at runtime.

## Quick start

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite            # or configure MySQL/PostgreSQL in .env
php artisan migrate --seed                # demo data; use `migrate` alone for an empty install (first-run /setup wizard)
php artisan serve                         # http://localhost:8000
```

Demo accounts (password **`Password123!`** — delete/rotate before going live):

| Email | Role |
|---|---|
| admin@safesite.test | Administrator (all sites, settings, users, audit log) |
| manager@safesite.test | EHS Manager |
| supervisor@safesite.test | Supervisor (Plant 1) |
| worker@safesite.test | Worker (Plant 1) |
| auditor@safesite.test | Auditor — read-only + export |
| kiran@safesite.test | Worker (Plant 2 — shows site isolation) |

On an **empty database** the first visit redirects to `/setup`, which creates your organisation, first site and administrator (the wizard disables itself once a user exists).

Rebuild CSS after changing views: `npm install && npm run build` (compiled `public/css/app.css` and `public/js/alpine.min.js` are included).

## Feature map

| Area | What you get |
|---|---|
| **Incidents** | 8 incident types, severity, OSHA-recordable flag, lost days, witnesses, investigation workflow (reported → investigating → actions → closed), 5-Whys, root-cause category, close-out guards (root cause + all linked CAPA closed), photo/file evidence, comments, CSV export |
| **CAPA** | Kanban + list, owners, due dates, overdue tracking, **enforced workflow** (start → submit with proof → verify & close), **segregation of duties** (assignee cannot verify), reopen, links to source incident/inspection/AI photo |
| **Inspections & audits** | Checklist templates (sections, critical items), mobile runner (pass/fail/N/A, note + photo on failure), weighted scoring, **auto-CAPA on failures**, recurring schedules (daily→quarterly) with overdue alerts |
| **Permit-to-Work** | Hot work, confined space, LOTO, height, electrical, excavation, cold work; precaution checklist, confined-space gas limits (O₂/LEL/H₂S/CO) that block approval, **SIMOPS conflict detection** with acknowledgement, approval with segregation of duties, activate/close-out, expiry alerts, printable permit |
| **Risk assessments / JSA** | Steps with 5×5 inherent & residual ratings, hierarchy-of-controls, PPE, permits required, review dates, approval, heat-map, printable |
| **Training & competency** | Per-person required courses, certificate expiry, colour-coded matrix, compliance %, CSV; toolbox talks with attendance sheets |
| **Registers** | Chemicals/SDS (+ **storage incompatibility detection**), equipment & PPE stock (inspection intervals, low-stock), statutory compliance, contractors (insurance expiry, safety rating), observations (BBS), emergency drills (+ drill-overdue policy), emergency contacts & muster points, courses, zones, sites, hours worked |
| **KPIs** | TRIR, LTIFR, severity rate, days since LTI, near-miss ratio, CAPA on-time %, average closure days, inspection scores, training compliance, zone risk, 12-month trends — one engine (`App\Services\Kpi`) feeds dashboard, reports, API and AI |
| **Reports** | Period report with sign-off block (print/PDF), CSV exports (incidents, CAPA, training, every register) |
| **Platform** | Multi-site data isolation, 5 roles, audit log of every create/update/delete, in-app + email notifications, daily reminder scheduler, personal API tokens, login throttling, password reset, first-run setup |

### AI features (all have an offline fallback — nothing breaks without a key)
1. **AI photo inspection** — upload/capture a photo → hazards, severity, standards, actions, PPE, 0–100 score → one-click CAPA.
2. **EHS Copilot** — chat with your live data (CAPA, incidents, training, compliance, chemicals, permits, KPIs).
3. **Root-cause assistant** — 5-Whys, category, corrective & preventive actions on any incident.
4. **Risk-assessment / JSA generator** — editable draft with controls and permits.
5. **Toolbox-talk generator** — key points, discussion questions, quiz, from your recent incidents.
6. **Chemical profiler** — hazard classes, PPE, storage, first aid, spill response (always verify against the supplier SDS).
7. **Executive briefing** + always-on rule-based insights on the dashboard.

Configure under **Admin → Settings** (Gemini or OpenAI; keys are stored **encrypted** with `APP_KEY`) or via `.env`. Model output is never trusted: every task has a strict sanitizer (enums, ranges, residual ≤ inherent risk, risk level never below what the hazards imply).

## Roles

| Role | Can |
|---|---|
| Administrator | Everything, incl. users, sites, settings, audit log |
| EHS Manager | Everything except administration (users, sites, settings, audit) |
| Supervisor | View/create/update/approve (permits, CAPA verification, risk), export, AI — no deletes, hours-worked is view-only |
| Worker | View; report incidents/observations; run inspections; request permits; use AI photo & copilot |
| Auditor | Read-only + export |

Central rules live in `User::allows()` and `config/ehs.php`.

## REST API (token auth)
Create a token in **Profile → API tokens** (shown once, stored hashed), then:
```bash
curl -H "Authorization: Bearer ehs_…" -H "Accept: application/json" https://your-host/api/v1/kpis
```
`GET /api/v1/kpis` · `GET|POST /api/v1/incidents` · `GET /api/v1/capas` · `PATCH /api/v1/capas/{id}/status` (only open↔in_progress; verification/closure stays a human in-app step). 60 req/min per token.

## Production checklist
- PHP ≥ 8.2 with `gd, mbstring, openssl, fileinfo, curl, pdo_mysql|pdo_pgsql|pdo_sqlite`; web root = `public/`.
- `APP_ENV=production`, `APP_DEBUG=false`, real `APP_URL`, a strong `APP_KEY` (**back it up** — it encrypts saved AI keys), HTTPS.
- `php artisan migrate --force && php artisan optimize`
- Scheduler: `* * * * * cd /path && php artisan schedule:run >> /dev/null 2>&1` (daily reminders at 07:00).
- Mail: set `MAIL_MAILER` (default `log`) so notifications/password-reset reach people.
- Uploads live on the **private** disk (`storage/app/private`) and are served only through authenticated, site-scoped routes. Back up `storage/` and the database.
- Remove the demo users/data (or start from an empty DB and use `/setup`).
- Rate limits: AI 30/min per user, API 60/min per token, password-reset 5/min per IP, login 5 attempts/min per account+IP.

## Verifying your install
```bash
DB_DATABASE=/tmp/ehs-test.sqlite php artisan ehs:selftest   # 48 checks: RBAC matrix, every page for every role, site isolation,
                                                            # KPI maths, offline AI, AI provider integration (HTTP faked), reminders
php artisan migrate:fresh --seed --force && php artisan serve --port=8099 &
python3 tests/e2e.py                                        # 101 end-to-end HTTP checks (see file header)
```
`ehs:selftest` **wipes the configured database** — always point it at a scratch DB.

## Honest scope: where this is vs. incumbents
This is a strong operational core, not full parity with suites such as Intelex, Cority, VelocityEHS, Enablon or SafetyCulture. **Not included yet:** native/offline-first mobile apps, SSO/SAML/SCIM and 2FA, Management of Change, regulatory-forms generators (OSHA 300/301, RIDDOR…), electronic signatures, multi-language UI, dedicated ESG/emissions and occupational-health (medical surveillance, exposure monitoring) modules, IoT/sensor ingestion, document control, configurable workflow/form builder, BI warehouse export, and a managed SaaS tenancy layer (this app isolates *sites* inside one organisation). The AI integrations are verified with faked HTTP, **not against live Gemini/OpenAI endpoints** — test with your own key (Admin → Settings → Test connection).
