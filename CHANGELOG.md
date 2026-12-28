# Changelog

## [Unreleased]

### Fixed
- Orders: on PHP 8.4, service charge and VAT could be one cent too low when they came to an exact half cent (10% of 147.15). `App\Libraries\Money` now calculates in whole numbers, with the same result on every PHP version and as the .NET API. The demo data seeder had the same problem. Saved orders are not changed.

### Added
- Stage 03 (.NET setup): .NET 10 solution in `dotnet/` (`Inventory.Core`, `Inventory.Api`, `Inventory.Tests`), nullable and warnings-as-errors for every project, `GET /health` with the version from a DI service.
- Stage 04 (EF Core): `StockDbContext` on the existing `stock` tables with converters for numbers stored as text and 1/2 flags; `GET /api/products` and `GET /api/products/{id}` returning DTOs. API tests run the real app against their own database, `stock_dotnet_test`, reset from `stock.sql`.
- Stage 05 (Brands CRUD): `/api/brands` with list, get, create, replace and delete; request validation; errors as `application/problem+json`.
- Stage 06 (order totals): `OrderCalculator` in `Inventory.Core`, in `decimal`, with the same rules and test cases as the PHP app; ADR on why it is exact where PHP floats can be a cent off.
- Stage 07 (orders): `GET /api/orders/{id}`, `POST /api/orders` and `PUT /api/orders/{id}`; prices from the database, order and stock in one transaction, 409 when there isn't enough stock, safe with simultaneous sales and edits.
- Stage 08 (lists): paging and filters on `GET /api/products`, new `GET /api/orders`, and an OpenAPI document at `/openapi/v1.json` in development.
- Stage 09 (sign-in): `POST /api/auth/login` returns a 60-minute JWT for the PHP app's users and passwords; every endpoint except `/health` and the login needs it; sign-in attempts are limited to 10 a minute per IP address; ADR.
- Stage 10 (permissions): every API endpoint needs one of the PHP app's permission keys, read from the user's group on each request; ADR for reading PHP-serialized permissions instead of migrating the column.
- Stage 12 (CI): GitHub Actions builds and tests the .NET API on MySQL 8.0 and 8.4 for every push to `master` and every pull request.
- Stage 13 (containers): multi-stage `dotnet/Dockerfile` on a chiseled image, and `dotnet/compose.yaml` with the API and its own MySQL; CI builds the image too.
- Stage 13b (search by meaning): `GET /api/products/search?q=` ranks products by meaning with a local model (Ollama, `nomic-embed-text`) through `Microsoft.Extensions.AI`; 30 requests a minute per user; 503 when no model is set up, without affecting the rest; ADR on keeping the vectors in memory.
- Stage 18 (demo): `docs/DEMO.md`, a 15-minute walkthrough of the architecture, a live run and the decisions.

## [2.0.0] - 2026-12-17
The app now runs on CodeIgniter 4.7 (PHP 8.2+). The CodeIgniter 3 version is in the `v1` tag.

### Licensing
- Licence statements now say which parts are not MIT: the views and `stock.sql` still come from the original CodersFolder download, which has no open-source licence (README, `THIRD_PARTY_NOTICES.md`). The README no longer says the app can be used commercially under MIT, and no longer calls it open-source. `composer.json` gets this project's own name, description and links, and no longer declares the whole package MIT.

### Security
- Privilege escalation closed: a user can no longer edit their own group, edit a group or user that has permissions they lack, or grant permissions they don't hold (before, anyone with `updateGroup` or `updateUser` could give themselves every permission).
- Logout is a POST with a CSRF token; login attempts are throttled (10 a minute per IP), and an unknown email takes as long to reject as a wrong password; `/` redirects to the dashboard instead of showing the CodeIgniter welcome page with the version.

### Fixed
- Orders: stock can no longer go negative ("Not enough stock for …"); new lines must use an active product; an order whose product was later deleted or made inactive can still be edited and marked paid; editing keeps who created the order.
- Users: an administrator can edit members of the Administrator group (the group was missing from the dropdown).
- The order edit page showed today's date and time instead of the order's; the second "Date:" label is now "Time:". The login page's "Remember Me" checkbox, which did nothing, was removed.

### Added
- README rewritten: what's new, features, run it locally, contributing, roadmap, and licence and credits. `CONTRIBUTING.md` for this project (replaces CodeIgniter's own guide), `SECURITY.md`, and `THIRD_PARTY_NOTICES.md` crediting the original CodersFolder app, CodeIgniter, AdminLTE, every bundled library, the UCI demo data and AI-assisted work.
- Roadmaps and PRD show Stages 01–02 as done.
- New screenshots of every main screen with demo data (`docs/screenshots/`), and README sections for small businesses ("free, runs on a spare PC, know the limits") and for students ("Learn with it").
- Diagrams are all Mermaid now (`openspec/diagram/`, with an index). New: C4 context and containers, data flow diagrams (levels 0 and 1), UML class, sequence (sign in, sign out, report export, AJAX lists), use case, state (order and stock lifecycles), swimlane sales workflow, user journey, deployment, and a roadmap Gantt chart. Architecture and order-flow diagrams updated for v2.0.
- Reports: Print button (or "Save as PDF" from the print dialog) and a CSV download for Excel (#6); months shown by name, and the old "Total Parking" title fixed (#19).
- Planning docs: `PRD.md`, `docs/ROADMAP.md`, `docs/ARCHITECTURE.md`, `docs/DATA_MODEL.md`, `docs/adr/`, `openspec/` specs, changes and mermaid diagrams.
- 4-week roadmap (18 stages), multi-cloud free-tier plan (`docs/CLOUD.md`), demo data plan (`docs/DEMO_DATA.md`), gap analysis (`docs/GAP_ANALYSIS.md`).
- Two-week condensed roadmap (`docs/ROADMAP-2-WEEK.md`), same stage numbers, cloud and AI as stretch lines.
- OpenSpec changes for Stage 01 (CI4 port, day 1), 03 (.NET setup) and 04 (EF Core products).
- ADRs: CI4 in place, staged learning, API and MCP before MVC, shared MySQL schema, new features in .NET only, four-week timeline, multi-cloud free-tier deployment.
- AI on the clouds plan (`docs/AI_CLOUD.md`) and ADR for Microsoft.Extensions.AI provider abstraction.
- Agents plan: shared read-only `IInventoryTools`, stretch stage 13c (local stock agent), restock and order-entry agents, agent cost traps; ADR for one shared tool set.
- Stage 01 (CI4 port): CodeIgniter 4.7 starter next to CI3 (`app/`, `public/`, `writable/`), `.env` config, global CSRF, AdminLTE layout and Dashboard.
- Stage 01 (CI4 port): login and logout, `AuthFilter`, `PermissionFilter` (`permission:<key>` on a route; redirect, or 403 JSON for AJAX), sidebar driven by the user's group; ADR for loading permissions on every request.
- Stage 01 (CI4 port): Brands screen (list, add, edit, remove) with one `permission:` filter per route; the pattern for Category, Stores and Attributes. Fixed on the way: AJAX URLs no longer depend on a trailing slash, and the edit button needs `updateBrand` instead of `viewBrand`.
- Stage 01 (CI4 port): Category, Stores and Attributes (with the values sub-page) on the Brands pattern; shared `can()` and `fieldErrors()` in `BaseController`. Fixed on the way: Attributes buttons and modals now follow the user's permissions (CI3 showed them to everyone), the Action column is only sent when its header is shown (no DataTables column warning for view-only users), labels point at their inputs, and a new attribute value must belong to an existing attribute.
- Stage 02 (CI4 port): Groups (permission grid built from one list; posted keys filtered against it), Users with profile and setting (unique username and email, admin account protected, no self-delete), Company settings.
- Stage 02 (CI4 port): Products with image upload (image type, size and content checked, random file name).
- Stage 02 (CI4 port): Orders with a printable invoice view; line prices come from the database, stock changes and order rows commit in one transaction, discount capped at the total. `PermissionFilter` accepts several keys (any of them). Line rates are stored with two decimals, like the amounts.
- Stage 02 (CI4 port): Reports (paid totals per month; only offered years accepted); Dashboard counts through the models.
- Stage 02: demo data seeder (`php spark db:seed DemoSeeder`) from a committed UCI Online Retail II subset (CC BY 4.0) and Faker (seed 2026); refuses a database that already has products or orders unless `DEMO_SEED_RESET=true`. ADR for that guard. OpenSpec change `stage-02-ci4-port-day-2`.
- PHPUnit suite (83 tests) replacing the ad-hoc scripts: unit tests for order totals and permission keys; feature tests for sign-in and throttling, every page and the permission filter, group and user escalation, orders and stock, reports and CSV, and CSRF. They run against a separate `stock_test` database loaded from `stock.sql` and refuse any database whose name doesn't end in `_test`. CodeIgniter's example tests removed. ADR for the test database. GitHub Actions workflow (`.github/workflows/tests.yml`) runs the suite on every push to master and every pull request, on PHP 8.2 and 8.4 against MySQL 8.0 and MariaDB 10.11; README badge.
- Stage 02: the XSS fix from PR #69 carried into CI4: JSON responses use `JSON_HEX_*` encoding, and the `secureheaders` filter adds `X-Content-Type-Options: nosniff` to every response.
### Removed
- Eraser diagrams (`*.eraserdiagram`, `.eraser/`), replaced by Mermaid; the old screenshots (`assets/images/screenshots/`); the unused CodeIgniter welcome page and `Home` controller.
- Unused jVectorMap (AGPL-3.0 or paid commercial licence) and the AdminLTE demo `pages/dashboard.js` and `dashboard2.js`.
- Unused files from the 2018 download: 12 sample product photos and the `__MACOSX/` and `.DS_Store` metadata. `.gitignore` now ignores macOS metadata and uploaded product images.
- Stage 02: CodeIgniter 3 (`application/`, `system/`, root `index.php`). The root `.htaccess` now forwards into `public/`; README and `docs/ARCHITECTURE.md` describe the CI4 app.
