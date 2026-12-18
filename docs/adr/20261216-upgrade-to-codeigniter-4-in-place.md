# ADR: Upgrade to CodeIgniter 4.7 in place, keeping the same database, URLs and screens

## Date (ISO)
2026-12-16

**Context**: The app runs on CodeIgniter 3.1.13 (`system/core/CodeIgniter.php`). The latest release is CodeIgniter 4.7.7, which needs PHP 8.2+. CI4 is not a drop-in upgrade: the folder layout, namespaces, routing, request/response handling, validation, sessions and the query builder API all change. The app code itself is small (12 controllers, 11 models, about 3,700 lines plus views). The owner wants the PHP app modernized before the .NET rebuild, and wants to learn by doing it.

## Decision
1. **Port in place** over two days (Stages 01–02 in `docs/ROADMAP.md`), feature area by feature area, Brands first as the pattern. No big-bang rewrite.
2. **Keep the database exactly as it is** (`stock.sql`). No schema changes in Part A.
3. **Keep URLs, screens and permission keys.** AdminLTE views move almost unchanged; only CI3-only calls in them change (`$this->session` → `session()`, `$this->security` → `csrf_token()`/`csrf_hash()`, `validation_errors()`).
4. **Explicit routes only** in `app/Config/Routes.php`. CI3 auto routing exposed every public controller method (`password_hash`, `upload_image`, `currency`); CI4 must not.
5. **Login and permission checks move to filters** (`auth`, plus a permission check per route group) instead of controller constructors, because CI4 controllers can't redirect from a constructor.
6. **Controllers return responses.** `redirect()` no longer exits, so every redirect is `return redirect()->to(...)`.

## Consequences

**Positive**:
- The owner learns modern PHP (namespaces, PSR-4, DI-style services) on code they already know.
- The same DB means the CI4 app and the later .NET app can run side by side.
- Explicit routes and filters close the auto-routing exposure.

**Tradeoffs**:
- Schema quirks (numbers in `varchar`, JSON in text, PHP-serialized permissions) stay for now.
- AdminLTE 2 / Bootstrap 3 stays; no UI refresh in Part A.

**Risks**:
- Behaviour drifts during the port (for example order totals) → *Mitigation*: each stage's `tasks.md` lists manual checks against the CI3 version; Orders is checked against the CI3 totals on day 2.
- MySQL 8 rejects unquoted `groups` → *Mitigation*: rule in `AGENTS.md`; always quote it.

## Decision Owner
Project owner

## Implemented By
Project owner

## Git Tag
adr/upgrade-to-codeigniter-4-in-place
