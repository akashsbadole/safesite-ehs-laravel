# Architecture — Backend, Alpine.js UI, Data Layer

## Architecture map

| Path | Purpose |
|---|---|
| `config/ehs.php` | Roles, permission-related lists, severities, incident/permit/equipment taxonomies, permit checklists, AI model names |
| `config/registers.php` | Config-driven CRUD registers (chemicals, equipment, compliance, contractors, observations, drills, contacts, courses, zones, sites, work-hours) rendered by `RegistryController` |
| `app/Models/User.php::allows($action,$module)` | Single source of truth for authorization (`@allows` Blade directive, `Gate 'ehs'`, `Controller::allow()`) |
| `app/Models/Concerns/` | `BelongsToSite` (global scope + default site), `Auditable` (audit log on create/update/delete), `HasAttachments` (attachments, comments, audit trail) |
| `app/Http/Middleware/SetCurrentSite.php` | Binds `current_site` (forced for site-bound users). Prepended before `SubstituteBindings` in `bootstrap/app.php` |
| `app/Services/Kpi.php` | One KPI snapshot used by dashboard, reports, API, AI context |
| `app/Services/Ai/` | `AiClient` (Gemini/OpenAI over `Http`), `AiTasks` (prompts + sanitizers), `Fallbacks` (offline rule-based equivalents), `Copilot`, `Insights` |
| `app/Services/{Notifier,TrainingService,ChemicalCheck}.php` | Cross-cutting domain services |
| `app/Support/` | `Ui` (badge tones), `Expiry`, `Ref` (reference numbers), `Score`, `RegisterHooks` |
| `resources/views/components/` | `x-field`, `x-badge`, `x-kpi`, `x-matrix`, `x-bars`, `x-page-header` |
| `database/seeders/DemoSeeder.php` | Realistic demo workspace (2 sites, 11 users, all modules) |

## Layer mapping

| Layer | Responsibility | Key files |
|---|---|---|
| **Backend** | PHP/Laravel controllers, services, routes, authorization, validation | `app/Http/Controllers/`, `app/Services/`, `routes/web.php`, `routes/api.php`, `app/Models/User.php` |
| **Alpine.js UI** | Blade views, Alpine.js interactivity, Tailwind styling, components | `resources/views/`, `resources/views/components/`, `public/js/alpine.min.js`, `public/css/app.css` |
| **Data layer** | Migrations, Eloquent models, global scopes, seeders, attachments | `database/migrations/`, `app/Models/`, `app/Models/Concerns/`, `database/seeders/`, `storage/` |
