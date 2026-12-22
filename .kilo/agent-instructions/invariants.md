# Invariants — Do Not Break

1. **Authorization:** every controller action calls `$this->allow($action, $module)`; every nav/button uses `@allows`. Add new modules to `User::allows()` rules and `config/ehs.php` lists, never ad-hoc `if ($user->role === …)` in controllers.
2. **Site isolation:** any model holding site data uses `BelongsToSite` and has a `site_id` column. Never resolve records with `withoutGlobalScopes()` in request code (only in console jobs). Route-model binding is safe only because `SetCurrentSite` runs first — keep the priority line in `bootstrap/app.php`.
3. **Segregation of duties:** CAPA verifier ≠ assignee, permit approver ≠ requester, risk approver ≠ assessor (admin may override). Closing an incident requires a root cause and all linked CAPA closed. API cannot close CAPA.
4. **Audit:** state-changing models include `Auditable`. Passwords/tokens are excluded in `AuditLog::record`.
5. **AI output is untrusted:** every task result passes through `AiTasks::sanitize()` (enums repaired, numbers clamped, residual ≤ inherent, risk never below computed). Prompts treat user/site text as data. Every AI feature must have an offline fallback in `Fallbacks`/`Copilot::offline` and must degrade gracefully (`AiException` → flash/JSON error, never a 500).
6. **Secrets:** AI keys are stored with `Setting::put($k,$v,true)` (encrypted with `APP_KEY`), never logged, never rendered back to the browser.
7. **Uploads:** go to the private `local` disk and are served only via `AttachmentController` (authenticated, site-scoped via the morph owner). Validate mimes and size.
8. **Output escaping:** Blade `{{ }}` only for user text. Never build HTML from model/AI text with `{!! !!}` or Alpine `x-html` without escaping (see the copilot `esc()` helper).
9. **Demo credentials:** exist only in `DemoSeeder`; never add default users to migrations.
