# SafeSite EHS — UI/UX & Responsiveness Implementation Plan

## Goal
Bring all 7 feature areas to full spec compliance: responsive UI (mobile/tablet/laptop), industrial color palette (#0F172A shell, #F59E0B amber, #10B981 emerald, #EF4444 alert-red), 44px+ touch targets, Chart.js zone-wise risk dashboard, and FormRequest-based checklist evidence validation.

## Current State (All 7 Backend + Data Layers Implemented)

| Feature | Backend | Data | UI | Gap |
|---|---|---|---|---|
| 1. AI Photo Inspection | ✅ AnalyzeSafetyController + SafetyVisionService | ✅ ai_inspections | ⚠️ Partial | Responsive dropzone/preview, photo-show tablet grid |
| 2. CAPA Tracker | ✅ CapaController (transition + proof gate) | ✅ capas | ⚠️ Partial | Kanban breaks on mobile, table needs scroll |
| 3. Checklists & PTW | ✅ ChecklistTemplateController + InspectionController | ✅ checklist_templates/items | ⚠️ Partial | No FormRequest (inline validation), responsive |
| 4. Incident Reporting | ✅ IncidentController + 5-whys | ✅ incidents (whys JSON) | ⚠️ Partial | 5-whys collapsible polish, responsive |
| 5. PPE/Equipment Expiry | ✅ Equipment model + Expiry::status() | ✅ equipment (next_due_on) | ⚠️ Via generic registry | No dedicated UI, expiry badge colors |
| 6. Executive Dashboard | ✅ DashboardController + Kpi::snapshot() | ✅ All site-scoped | ❌ SVG chart | Chart.js zone-wise risk chart |
| 7. Auth & Shop-Floor UX | ✅ User::allows(), BelongsToSite | ✅ sites/users | ⚠️ Partial | #0F172A shell, #EF4444 red, 44px targets, responsive |

## Key Codebase Facts (Verified)

- No `app/Http/Requests/` directory exists — must create for FormRequest
- No Chart.js anywhere in codebase — must add via CDN `<script src="https://cdn.jsdelivr.net/npm/chart.js">` (consistent with vendored `alpine.min.js` pattern; no Vite/JS build step)
- `package.json` build: `tailwindcss -i resources/css/app.css -o public/css/app.css --minify && cp node_modules/alpinejs/dist/cdn.min.js public/js/alpine.min.js` — `npm run build` needed after CSS changes
- `tailwind.config.js` scans `resources/views/**/*.blade.php`, `app/**/*.php`, `config/**/*.php` — standard utility classes in Blade are auto-detected
- `bootstrap/app.php`: `SetCurrentSite` prepended before `SubstituteBindings` (invariant honored)
- Base `Controller::allow($action, $module)` used everywhere; `@allows` in Blade
- `SafetyVisionService::contract()` already normalizes to camelCase JSON contract (`overallScore`, `riskLevel`, `hazards`, `positiveObservations`) with snake_case aliases
- `AiTasks::sanitize()` called inside `AiTasks::run()` — AI output already sanitized at service level
- `AnalyzeSafetyController` already has demo fallback via `$demo` param → `Fallbacks::photo()`

## Decisions

1. **Chart.js via CDN** — no npm install, no build step for JS; matches existing vendored asset pattern
2. **CSS custom properties** in `resources/css/app.css` `@layer base` for navy (#0F172A), amber (#F59E0B), emerald (#10B981), red (#EF4444)
3. **Touch targets**: `.btn` and `.input` → `min-h-[44px]` (currently 40px)
4. **FormRequest**: create `app/Http/Requests/InspectionSaveRequest.php`; type-hint in `InspectionController::save()`
5. **Mobile-first responsive**: `sm:` (640px), `md:` (768px), `lg:` (1024px); Kanban stacks to single column <640px; tables scroll horizontally
6. **Keep all authorization invariants** — no ad-hoc `if ($user->role === …)` in controllers

## Task List

### Phase 1 — CSS foundation (colors, touch targets, responsive utilities)
1.1. Add CSS custom properties in `resources/css/app.css` `@layer base`: `--navy-shell: #0F172A`, `--amber-accent: #F59E0B`, `--emerald-accent: #10B981`, `--alert-red: #EF4444`
1.2. Update `.btn` → `min-h-[44px]`, `.input` → `min-h-[44px]`
1.3. Add `.touch-target` utility (min-h-[44px], min-w-[44px])
1.4. Add responsive helpers: `.stack-on-mobile`, `.scroll-table`
1.5. Run `npm run build` to compile Tailwind

### Phase 2 — Layout shell (responsive nav, header, KPI cards)
2.1. `resources/views/layouts/app.blade.php`: sidebar overlay already mobile; ensure header select/buttons stack on <640px
2.2. `resources/views/components/page-header.blade.php`: allow action buttons to wrap on small screens
2.3. `resources/views/components/kpi.blade.php`: keep card readable on mobile, value text scales down

### Phase 3 — Feature view responsiveness
3.1. `resources/views/ai/photo-index.blade.php`: dropzone full-width mobile, preview max-h smaller, grid 1→2→3 cols
3.2. `resources/views/ai/photo-show.blade.php`: side-by-side → stacked mobile; hazard cards full-width mobile; CAPA button full-width
3.3. `resources/views/capas/index.blade.php`: Kanban columns stack vertically <640px; table wraps to horizontal scroll on mobile
3.4. `resources/views/capas/show.blade.php`: workflow status steps scroll horizontally on mobile
3.5. `resources/views/inspections/show.blade.php`: Pass/Fail/N/A buttons full-width mobile; evidence inputs stack vertically
3.6. `resources/views/incidents/form.blade.php` + `resources/views/incidents/show.blade.php`: 5-whys inputs stack mobile; investigation form sections collapse on mobile
3.7. `resources/views/permits/form.blade.php`: gas readings grid → 2 cols on mobile
3.8. `resources/views/dashboard/index.blade.php`: KPI grid 1-col mobile → 2-col tablet → 4-col desktop

### Phase 4 — Chart.js zone-wise risk chart (replaces SVG x-bars)
4.1. Add Chart.js CDN script tag in `resources/views/layouts/app.blade.php` head (or dashboard section)
4.2. `resources/views/dashboard/index.blade.php`: replace `x-bars` SVG with `<canvas>` + Chart.js bar chart driven by `$k['zones']` data
4.3. Wrap chart init in Alpine.js `x-data` / `x-init` for reactivity; handle resize on window

### Phase 5 — FormRequest for checklist evidence validation
5.1. Create `app/Http/Requests/` directory
5.2. Create `app/Http/Requests/InspectionSaveRequest.php`: validate `r.*.result` ∈ {pass,fail,na} when complete=1; `r.*.note` required when result=fail; evidence photo mimes/size
5.3. Update `InspectionController::save()` to type-hint `InspectionSaveRequest $r` instead of inline `$r->validate()` for complete path; keep Alpine.js conditional reveal unchanged

### Phase 6 — Equipment expiry badge polish
6.1. `resources/views/partials/expiry.blade.php`: color-code expired (#EF4444), soon (#F59E0B), valid (#10B981) using CSS variables
6.2. `resources/views/registers/index.blade.php`: ensure expiry column renders colored badge, readable on mobile

### Phase 7 — Validation (Definition of Done)
7.1. `php -l` on all changed PHP files → clean
7.2. `DB_DATABASE=/tmp/x.sqlite php artisan ehs:selftest` → 48/48 green
7.3. `python3 tests/e2e.py` → 101/101 green
7.4. `storage/logs/laravel.log` → no `local.ERROR`
7.5. Manual visual check: key routes on mobile (DevTools), tablet, desktop

## Out of Scope
- `php artisan storage:link` — part of `composer scripts.setup`, already documented
- API token middleware (`api.token`) — existing behavior, no change
- New controllers for equipment — generic `RegistryController` already handles it
- Seeder/demo data changes — existing DemoSeeder sufficient

## Open Questions (Resolved)
- **Chart.js CDN vs npm**: CDN — no Vite/JS build step; consistent with vendored `alpine.min.js`
- **FormRequest vs inline**: Create `InspectionSaveRequest` — spec explicitly requires FormRequest
- **Storage link**: Out of scope, documented in AGENTS.md

## Plan File
`.kilo/plans/1797936323399-safesite-ui-responsive-plan.md`