# Conventions & Gotchas

## Conventions

PSR-12 / Laravel style; thin controllers, domain logic in `app/Services`; validate with `$request->validate()` (allow-list rules); money/time in UTC-agnostic Carbon; reference numbers via `Ref::next()`; status/severity badges via `<x-badge :v="…">` (add tones in `Ui::tone`). Keep views mobile-first (44 px touch targets, `.input`, `.btn`). Prefer extending `config/registers.php` over writing a new CRUD controller.

## Gotchas learned the hard way

- Arrow functions capture by value — they cannot append to a parent array (bug found in `Insights::heuristic`); use `function () use (&$arr)`.
- `throttle:N,M` shares one bucket per IP across all routes. Use the named limiters in `AppServiceProvider` (`ai`, `api`, `password-reset`).
- Tailwind only sees literal class names. Never assemble classes with string concatenation/`str_replace`; list full class strings, then `npm run build`.
- `Http::fake()` stubs accumulate (first match wins). In tests reset with `Http::swap(new Factory)` (see `SelfTest::fake`).
- `View::composer` data is only available to the listed views (`layouts.app`, `dashboard.*`, `reports.*`) — add a view pattern there if a new page needs `$orgName`/`$activeSite`.
- Don't put JSON inside HTML attributes in Blade components; pass data via `x-data="{ foo: @js($foo) }"`.
- `x-field` accepts arrays or Collections for `options`; list arrays are auto-keyed by value.
- Blade `<x-field name="gas[o2]">` → error keys use dot notation (`gas.o2`); the component handles the conversion.
