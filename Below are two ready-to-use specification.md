# features

the Laravel + Alpine.js Industrial Safety & EHS Management Web Application, mapped to how they are implemented across the backend, Alpine.js UI, and data layer.

1. Core AI Photo Safety Inspection Engine
   Photo Upload & Live Camera Capture (Inspections/Create + Alpine.js):
   Drag-and-drop file dropzone and mobile rear-camera capture (capture="environment"), plus instant local image preview.
   Context selectors for Plant Zone (Assembly Line A, Chemical Storage, Welding Bay, Loading Dock, Electrical Room) and Inspection Type (PPE Check, Housekeeping/5S, Fire & Electrical, Machinery Guarding, Height/Scaffolding).
   Structured Vision Analysis Endpoint (POST /api/analyze-safety):
   Handled by AnalyzeSafetyController + SafetyVisionService (BYOK via .env for Gemini or OpenAI Vision).
   Enforces the JSON contract: overallScore (0–100), riskLevel (Low–Critical), hazards[] (title, category, severity, visual description, OSHA / ISO 45001 / Indian Factories Act standard, immediate fix, missing PPE tags), and positiveObservations[].
   Includes a Demo Sample Analysis fallback so the full report renders even without an API key.
   Interactive Inspection Report View:
   Side-by-side uploaded photo, severity-coded cards, missing PPE badges, and a one-click Create CAPA Ticket action per hazard that persists to capa_tickets and locks the button to a created badge/link.
2. CAPA (Corrective & Preventive Action) & Hazard Tracker
   Dual View Modes (CapaTicketController + Alpine.js): Switch between a 4-column Kanban board (Open, In Progress, Pending Verification, Closed) and a filterable table (by zone, severity, status, assignee).
   Assignment & Proof-of-Fix Gate: Assign engineers/supervisors, set due dates, and enforce uploading an After / Fixed proof photo before moving tickets to Pending Verification or Closed.
3. Digital Daily Checklists & Permit-to-Work (PTW)
   Pre-Seeded Templates (ChecklistController): Forklift Pre-Shift Check, Fire Extinguisher Audit, Hot Work Permit, Confined Space Entry, and Lockout/Tagout (LOTO).
   Conditional Evidence Enforcement: Pass / Fail / N/A toggles per item; selecting Fail reveals mandatory note and photo-evidence inputs in Alpine.js and validates them server-side in a FormRequest.
4. Incident & Near-Miss Reporting Portal
   Rapid Shop-Floor Logging (IncidentController): Supports Near-Misses, First-Aid Injuries, Unsafe Acts, and Unsafe Conditions with auto-generated IDs (INC-YYYY-XXXX), severity ratings, witness notes, and photo attachments.
   5-Whys Root Cause Helper: Collapsible 5-step Alpine.js input group persisted as JSON (root_cause_analysis).
5. PPE Inventory & Expiry / Calibration Alerts
   Equipment Tracking (EquipmentController): Tracks fire extinguishers, first-aid kits, gas detectors, and harnesses.
   Dynamic Status Badges: Computed against next_due_date (Overdue, Due Soon within 30 days, Valid).
6. Executive EHS Command Dashboard & Print Audit
   KPI Cards (DashboardController): Safe Man-Hours / Days Without LTI, Average Site Safety Score, Open Critical Hazards, and Checklist Completion %.
   Visuals & Export: Zone-wise risk chart (Chart.js inside Alpine.js), recent AI audit feed, and a @media print / printable Shift Safety Audit Report route.
7. Persistence, Auth & Shop-Floor UX
   Database & Seeders: Eloquent models + migrations + seeders (SQLite out of the box, portable to MySQL/PostgreSQL) with storage:link public media serving.
   Industrial UI: Dark-navy/slate shell (#0F172A), amber (#F59E0B), emerald (#10B981), and alert-red (#EF4444) accents with 44px+ touch targets.

Below are two ready-to-use specification files—`AGENTS.md` and `SKILLS.md`—adapted to rebuild your **Industrial Safety & EHS Management Web Application** in **Laravel + Alpine.js + Tailwind CSS** (replacing Next.js/TypeScript/Dexie.js while keeping every feature, AI Vision contract, and module identical).

---

### `AGENTS.md`

````markdown
# AGENTS.md — Industrial Safety & EHS Management System (Laravel + Alpine.js)

## 1. Project Overview

This is a production-ready **Industrial Safety & EHS (Environment, Health & Safety) Management Web Application** built for plant managers, safety officers, and floor supervisors. It enables AI-powered photo hazard detection, CAPA (Corrective & Preventive Action) tracking, digital daily checklists & Permit-to-Work (PTW), incident/near-miss reporting, PPE/equipment calibration alerts, and executive EHS reporting.

## 2. Tech Stack & Architecture

- **Backend:** Laravel 11+ (PHP 8.2+), Service-Repository pattern where appropriate, Eloquent ORM, Form Requests for validation, API Resources/JSON responses.
- **Frontend:** Blade templates + **Alpine.js v3** (for reactive UI, camera capture, drag-and-drop uploads, Kanban/table filtering, modals, and live checklist toggles) + **Tailwind CSS v3/v4**.
- **Icons & Charts:** Lucide icons (SVG/Blade components) or Heroicons; Chart.js (integrated via Alpine.js `x-init`) for zone-wise risk breakdown.
- **Database:** SQLite (default for instant zero-config local/demo use) or MySQL/PostgreSQL via `.env`, fully seeded with realistic industrial demo data.
- **File Storage:** Laravel Storage (`public` disk with `php artisan storage:link`) for inspection photos, CAPA "After/Fixed" proof photos, failed checklist evidence, and incident attachments.
- **AI Vision Integration:** Bring-Your-Own-Key via `.env` (`GEMINI_API_KEY` or `OPENAI_API_KEY`) using Laravel's `Http::` client inside `App\Services\SafetyVisionService`. Includes a deterministic **Demo Sample Analysis** fallback when no API key is configured.
- **PDF / Print Reporting:** Printable Blade view styled with `@media print` (or `barryvdh/laravel-dompdf` if installed).

## 3. Core Directory Conventions

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── DashboardController.php       # Executive EHS Command Dashboard & KPIs
│   │   ├── InspectionController.php      # AI Photo Safety Inspection views & CRUD
│   │   ├── AnalyzeSafetyController.php   # POST /api/analyze-safety (Vision endpoint)
│   │   ├── CapaTicketController.php      # CAPA Kanban/Table, status transitions & proof upload
│   │   ├── ChecklistController.php       # Daily Safety Checklists & PTW submissions
│   │   ├── IncidentController.php        # Incident & Near-Miss portal (with 5-Whys)
│   │   └── EquipmentController.php       # PPE Inventory & Expiry/Calibration alerts
│   └── Requests/                         # Dedicated FormRequest classes for every POST/PUT
├── Models/
│   ├── PlantZone.php
│   ├── SafetyInspection.php
│   ├── DetectedHazard.php
│   ├── CapaTicket.php
│   ├── ChecklistTemplate.php
│   ├── ChecklistSubmission.php
│   ├── IncidentReport.php
│   └── SafetyEquipment.php
└── Services/
    └── SafetyVisionService.php           # Gemini/OpenAI Vision HTTP client + JSON schema + Demo fallback

resources/
├── views/
│   ├── layouts/app.blade.php             # Dark-navy/slate shell, mobile touch nav, toast alerts
│   ├── dashboard/index.blade.php
│   ├── inspections/                      # Upload, live camera capture, interactive report view
│   ├── capa/                             # Kanban & filterable table + proof upload modal
│   ├── checklists/                       # Forklift, Fire, Hot Work, Confined Space, LOTO
│   ├── incidents/                        # Near-miss & 5-Whys reporting portal
│   └── equipment/                        # PPE inventory & expiry badges
└── js/
    ├── app.js                            # Alpine.js bootstrap & shared components
    └── components/                       # Modular Alpine.data() definitions
```
````

## 4. Domain Data & Business Rules

- **Plant Zones:** Assembly Line A, Chemical Storage, Welding Bay, Loading Dock, Electrical Room.
- **Inspection Types:** PPE Check, Housekeeping/5S, Fire & Electrical, Machinery Guarding, Height/Scaffolding.
- **Hazard Categories:** `PPE Violation`, `Slip/Trip/Fall`, `Electrical`, `Fire Hazard`, `Chemical/Spill`, `Machine Guarding`, `Ergonomic`, `Blocked Exit`.
- **Severities / Risk Levels:** `Critical`, `High`, `Medium`, `Low`.
- **CAPA Workflow Statuses:** `Open` → `In Progress` → `Pending Verification` → `Closed`.
    - Moving a CAPA ticket to `Pending Verification` or `Closed` requires an **"After / Fixed" proof photo** and verification note.
- **Compliance Standards:** Always reference relevant **OSHA**, **ISO 45001**, or **Indian Factories Act** clauses in AI hazard analysis outputs.
- **Checklist Items:** Each item supports `Pass` / `Fail` / `N/A`. Selecting `Fail` enforces mandatory notes and photo evidence upload.
- **Equipment Expiry Badges:** Compute status dynamically (`Overdue` if `next_due_date < today`, `Due Soon` if within 30 days, otherwise `Valid`).

## 5. UI/UX Standards

- **Industrial-Grade Palette:** Slate/dark-navy header (`#0F172A`), Safety Amber (`#F59E0B`) accents, Emerald (`#10B981`) compliant/valid indicators, Alert Red (`#EF4444`) critical/overdue indicators.
- **Mobile-First Shop Floor Ergonomics:** Minimum 44x44px touch targets for buttons, toggles, and camera triggers so supervisors can operate the app easily on tablets/phones.
- **Zero-Stub Policy:** Never leave `TODO` comments, empty controller methods, or broken Blade links. Always pair migrations with realistic seeders so the app works immediately out of the box after `php artisan migrate --seed`.

## 6. Verification & Commands

- Setup: `composer install && npm install && cp .env.example .env && php artisan key:generate && php artisan storage:link`
- Database & Seed: `php artisan migrate:fresh --seed`
- Build Assets: `npm run build` (or `npm run dev` during active development)
- Smoke Check: `php artisan route:list` and `php artisan test`
- Never commit `.env`, API keys, or uploaded user photos.

````

---

### `SKILLS.md`

```markdown
# SKILLS.md — Reusable Agent Workflows (Laravel + Alpine.js EHS App)

Use these step-by-step patterns whenever building or extending modules in this repository.

## Skill 1: Build Structured AI Vision Endpoint (`/api/analyze-safety`)
**Goal:** Accept an uploaded workplace photo + zone context and return a strict JSON safety report.
1. **Validation (`AnalyzeSafetyRequest`):**
   - Validate `photo` (`required|image|max:10240`), `plant_zone_id` (`required|exists:plant_zones,id`), and `inspection_type` (`required|string`).
2. **Service Layer (`SafetyVisionService::analyze`):**
   - Base64-encode the uploaded image and check `config('services.gemini.key')` or `config('services.openai.key')`.
   - If neither key is set (or `use_demo` flag is passed), return a realistic **Demo Sample Analysis** matching the exact schema below.
   - Enforce this strict JSON contract:
     ```json
     {
       "overallScore": 72,
       "riskLevel": "High",
       "hazards": [
         {
           "hazardTitle": "Missing Welding Face Shield & Gloves",
           "category": "PPE Violation",
           "severity": "Critical",
           "description": "Operator near active arc station without face shield or heat-resistant gloves.",
           "complianceStandard": "OSHA 1910.252 / ISO 45001 / Indian Factories Act Sec. 35",
           "immediateAction": "Halt work immediately and issue shade-10 welding shield and leather gauntlets.",
           "ppeRequired": ["Welding Helmet", "Safety Goggles", "Heat-Resistant Gloves"]
         }
       ],
       "positiveObservations": ["Clear yellow walkway markings visible", "Fire extinguisher mounted and accessible"]
     }
     ```
3. **Persistence:** Save the image to `storage/app/public/inspections`, create the `SafetyInspection` record, and insert child `DetectedHazard` records inside a `DB::transaction()`.
4. **Frontend Handshake:** Return JSON containing the inspection ID, public image URL, overall score, hazards array, and positive observations so Alpine.js renders the color-coded report instantly.

## Skill 2: Alpine.js Photo Upload & Live Camera Capture Component
**Goal:** Let shop-floor supervisors either drag-and-drop a photo or capture directly from a mobile camera.
- Use `<input type="file" accept="image/*" capture="environment" class="hidden" x-ref="cameraInput">` for one-tap mobile rear-camera capture.
- Provide a drag-and-drop zone with `@dragover.prevent`, `@dragleave.prevent`, and `@drop.prevent="handleDrop($event)"`.
- Show an instant image preview using `URL.createObjectURL(file)`.
- Submit via `fetch('/api/analyze-safety', { method: 'POST', headers: { 'X-CSRF-TOKEN': ... }, body: formData })` with a loading skeleton and clear error toast if validation fails.
- Include a **"Run Demo Sample Analysis"** button so users without an API key can test the full workflow in one click.

## Skill 3: Create CAPA Ticket from Detected Hazard
**Goal:** Convert any AI-detected hazard into a tracked Corrective & Preventive Action ticket in one click.
- Expose `POST /capa-tickets` accepting `detected_hazard_id` (nullable for manual reports), `title`, `severity`, `plant_zone_id`, `assigned_to`, `due_date`, and `immediate_action`.
- On the Alpine.js Inspection Report view, attach a **"Create CAPA Ticket"** button to each hazard card. On success, switch the button state to a disabled badge (`CAPA #ID Created`) with a link to `/capa`.
- On the `/capa` page, support switching between **Kanban view** (`Open`, `In Progress`, `Pending Verification`, `Closed`) and **Filterable Table view** (filter by Zone, Severity, Status).
- Require an **After / Fixed proof photo** upload via modal when transitioning a ticket to `Pending Verification` or `Closed`.

## Skill 4: Dynamic Digital Checklist & Permit-to-Work (PTW) Form
**Goal:** Render interactive Pass / Fail / N/A checklists with conditional mandatory evidence.
- Store templates as JSON items in `checklist_templates` (pre-seed: *Forklift Pre-Shift Check*, *Fire Extinguisher Audit*, *Hot Work Permit*, *Confined Space Entry*, *Lockout/Tagout - LOTO*).
- Manage per-item state in Alpine.js: `responses[index] = { status: 'pass', note: '', photo: null }`.
- Whenever `status === 'fail'`, dynamically reveal the note input and photo upload field with `x-show` and mark them `required`.
- Validate server-side in `StoreChecklistSubmissionRequest` using `required_if` / custom validator rules so failed items cannot bypass evidence.

## Skill 5: Incident / Near-Miss Portal with 5-Whys Helper
**Goal:** Capture Near-Misses, First-Aid Injuries, Unsafe Acts, and Unsafe Conditions quickly.
- Build an Alpine.js collapsible **5-Whys Root Cause Helper** (`whys: ['', '', '', '', '']`) that serializes into a JSON column (`root_cause_analysis`) on `incident_reports`.
- Include severity selector, witness notes, photo attachment, and auto-generated incident code (e.g., `INC-2026-0042`).

## Skill 6: Printable Executive EHS Report
**Goal:** Generate clean, shareable Shift Safety Audit Reports without heavy dependencies.
- Create a dedicated `/dashboard/print-report` Blade view displaying KPIs (*Safe Man-Hours / Days Without LTI*, *Average Site Safety Score*, *Open Critical Hazards*, *Checklist Completion %*), zone risk summary, and recent AI audits.
- Style with Tailwind `print:` utilities (`print:hidden` for navbars/buttons, `break-inside-avoid` for cards) and trigger `window.print()`.
````

If you'd like, I can also generate the Laravel migration files, `SafetyVisionService.php`, or the Alpine.js Inspection blade view next.
