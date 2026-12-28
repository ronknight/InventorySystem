# Architecture

## Today (CodeIgniter 4.7, since Stage 02)
- **Entry:** `public/index.php`; `public/` is the web root (`php spark serve`, or Apache through the root `.htaccess`, which forwards into `public/`). Every URL is listed in `app/Config/Routes.php` (no auto routing).
- **Filters:** `auth` on every route except `auth/*`; `permission:<key>[,<key>...]` per route (redirect to the dashboard, or 403 JSON for AJAX). CSRF is a global filter.
- **Controllers** (`app/Controllers/`) extend `BaseController`, which loads the user's permissions on every request and renders views with `user_permission` and `company_data`.
- **Models** (`app/Models/Model_*.php`) are plain classes on `db_connect()` that keep the CI3 method names. `Model_orders` takes rates from `products`, computes totals and changes stock in one transaction.
- **Views** (`app/Views/`): one AdminLTE layout (`layouts/main.php`) with sections. List pages load rows over AJAX (`fetch*Data`) into DataTables; simple entities use Bootstrap modals that post AJAX. The invoice is `orders/invoice.php`.
- **Assets:** `assets/` (AdminLTE, Bootstrap 3, jQuery, plugins), linked as `public/assets`. Product images are uploaded to `assets/images/product_image/`.
- **Demo data:** `php spark db:seed DemoSeeder` (see [DEMO_DATA.md](DEMO_DATA.md)).
- **Security in place:** CSRF on every POST, `password_hash` / `password_verify`, a permission filter on every route, prices taken from the DB rather than the browser, uploaded images checked by content.

Before Stage 02 the app was CodeIgniter 3.1.13 (`index.php` at the root, `application/`, `system/`, auto routing). That code was removed; it is in git history before the "Remove CodeIgniter 3" commit.

See [diagram: current architecture](../openspec/diagram/architecture.md).

## Part A target (CodeIgniter 4.7)
- Web root moves to `public/`. Assets move to `public/assets/`.
- `app/Controllers`, `app/Models`, `app/Views`, with PSR-4 namespaces (`App\...`).
- Explicit routes in `app/Config/Routes.php`.
- Login and permission checks move from constructors into **filters**.
- Controllers return responses (`return redirect()->to(...)`) instead of calling `exit`.

## Part B target (ASP.NET Core)
One solution with a shared core and three front doors:

Built (Stages 03–13b), in `dotnet/`:
- `Inventory.Core`: entities, EF Core `DbContext` with converters for the text columns, `OrderCalculator`, `OrderService`, sign-in and permission reading, and product search by meaning (`Search/`). It knows nothing about HTTP, or about which AI provider is used.
- `Inventory.Api`: minimal API endpoints for brands, products and orders, validation, JWT sign-in, one policy per permission key, OpenAPI in development
- `Inventory.Tests`: xUnit unit tests, and API tests against a real MySQL database (`stock_dotnet_test`)

A request passes: status code pages (problem+json) → JWT authentication → permission policy → rate limiter (login per IP address, AI per user) → validation → endpoint → service → EF Core.

Planned:
- `Inventory.Mcp`: MCP server calling the same services
- `Inventory.Web`: MVC pages (last)

See [diagram: target architecture](../openspec/diagram/architecture.md) and the ADRs in [docs/adr/](adr/).
