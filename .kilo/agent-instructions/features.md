# Feature Areas

Seven core features, each mapped to its **backend** (PHP/Laravel), **Alpine.js UI** (Blade + Tailwind + Alpine), and **data layer** (migrations, models, seeders) implementation.

## 1. AI Photo Safety Inspection

**Backend:** `AnalyzeSafetyController` + `SafetyVisionService` handle `POST /api/analyze-safety`. BYOK (Gemini/OpenAI Vision) via `.env`. Enforces the JSON contract (`overallScore` 0–100, `riskLevel` Low–Critical, `hazards[]`, `positiveObservations[]`). Every result passes `AiTasks::sanitize()`; offline `Fallbacks` demo sample analysis renders without a key. Persists CAPA tickets to `capa_tickets`. Attachments served only via `AttachmentController`.

**UI:** Drag-and-drop dropzone and mobile rear-camera capture (`capture="environment"`) with instant local preview (Inspections/Create + Alpine.js). Context selectors: Plant Zone (Assembly Line A, Chemical Storage, Welding Bay, Loading Dock, Electrical Room) and Inspection Type (PPE Check, Housekeeping/5S, Fire & Electrical, Machinery Guarding, Height/Scaffolding). Side-by-side report view: photo, severity-coded cards, missing PPE badges, one-click "Create CAPA Ticket" per hazard (persists to `capa_tickets`, button locks to created badge/link).

**Data:** `capa_tickets` table; private `local` disk attachments; `site_id` scoping via `BelongsToSite`.

## 2. CAPA (Corrective & Preventive Action) & Hazard Tracker

**Backend:** `CapaTicketController`; state changes go through one `transition()` method with an `->whereIn('action',[…])` route constraint. Segregation of duties (verifier ≠ assignee); proof-of-fix gate requires an After/Fixed proof photo before moving to Pending Verification or Closed.

**UI:** Dual view modes — 4-column Kanban board (Open, In Progress, Pending Verification, Closed) and a filterable table (by zone, severity, status, assignee), switched via Alpine.js. Assignment, due dates, and proof-of-fix upload.

**Data:** `capa_tickets` with status, assignee, due_date, proof photo, `zone_id`, `site_id`.

## 3. Digital Daily Checklists & Permit-to-Work (PTW)

**Backend:** `ChecklistController` with pre-seeded templates (Forklift Pre-Shift Check, Fire Extinguisher Audit, Hot Work Permit, Confined Space Entry, Lockout/Tagout). Fail validation enforced server-side in a FormRequest (mandatory note + photo evidence).

**UI:** Pass / Fail / N/A toggles per item; selecting Fail reveals mandatory note and photo-evidence inputs in Alpine.js.

**Data:** Checklist templates and items; checklist results with evidence photos and notes; `site_id` scoping.

## 4. Incident & Near-Miss Reporting Portal

**Backend:** `IncidentController` with auto-generated IDs (`INC-YYYY-XXXX`), severity ratings, witness notes, photo attachments via `AttachmentController`. API cannot close CAPA; closing an incident requires a root cause and all linked CAPA closed.

**UI:** Rapid shop-floor logging form supporting Near-Misses, First-Aid Injuries, Unsafe Acts, and Unsafe Conditions. Collapsible 5-step Alpine.js 5-Whys input group persisted as JSON (`root_cause_analysis`).

**Data:** `incidents` table with `root_cause_analysis` JSON column; attachments.

## 5. PPE Inventory & Expiry / Calibration Alerts

**Backend:** `EquipmentController` tracking fire extinguishers, first-aid kits, gas detectors, and harnesses. Dynamic status computed against `next_due_date` (Overdue, Due Soon within 30 days, Valid).

**UI:** Dynamic status badges.

**Data:** `equipment` table with `next_due_date`; `site_id` scoping.

## 6. Executive EHS Command Dashboard & Print Audit

**Backend:** `DashboardController` using `Kpi::snapshot()` (single source of truth, site-scoped via models). KPIs: Safe Man-Hours / Days Without LTI, Average Site Safety Score, Open Critical Hazards, Checklist Completion %. `@media print` route for Shift Safety Audit Report.

**UI:** KPI cards (`<x-kpi>`), zone-wise risk chart (Chart.js inside Alpine.js), recent AI audit feed, printable report.

**Data:** KPI computations site-scoped; no DB-specific SQL.

## 7. Persistence, Auth & Shop-Floor UX

**Backend:** Eloquent models + migrations + seeders (SQLite out of the box, portable to MySQL/PostgreSQL). `BelongsToSite` global scope + default site; `SetCurrentSite` middleware bound before `SubstituteBindings`; `User::allows()` deny-by-default authorization; demo users only in `DemoSeeder`.

**UI:** Dark-navy/slate shell (`#0F172A`), amber (`#F59E0B`), emerald (`#10B981`), and alert-red (`#EF4444`) accents; 44px+ touch targets; `.input`, `.btn` classes.

**Data:** `sites`, `users` (with `site_id`); `storage:link` public media serving; private `local` disk for uploads.
