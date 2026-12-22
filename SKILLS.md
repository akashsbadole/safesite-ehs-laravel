# SKILLS.md — task playbooks for SafeSite EHS

Each skill = **when to use it → steps → files → verify**. Conventions and invariants are in [AGENTS.md](AGENTS.md); read it first.

All playbooks live in [.kilo/agent-instructions/skills.md](.kilo/agent-instructions/skills.md). Every skill ends with the same gate: `php -l` on touched files → `DB_DATABASE=/tmp/x.sqlite php artisan ehs:selftest` → `python3 tests/e2e.py` → no `local.ERROR` in `storage/logs/laravel.log`.

**Index:** [1. Add a simple register](#) · [2. Add a full module with workflow](#) · [3. Add an AI task](#) · [4. Add or change a role / permission](#) · [5. Add a KPI / dashboard tile](#) · [6. Add a permit type or checklist](#) · [7. Add a checklist template](#) · [8. Add a reminder / scheduled job](#) · [9. Add an API endpoint](#) · [10. Change styling / markup](#) · [11. Move to MySQL / PostgreSQL](#) · [12. Release checklist](#) · [13. Debugging](#)

See [skills.md](.kilo/agent-instructions/skills.md) for the full steps of each playbook.
