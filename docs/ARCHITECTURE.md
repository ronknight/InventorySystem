# Architecture

## Today (CodeIgniter 3.1.13)
- **Entry:** `index.php` at the repo root. URLs map to `Controller/method/arg` by CI3 auto routing.
- **Controllers** (`application/controllers/`) extend `Admin_Controller` (`application/core/MY_Controller.php`), which loads the signed-in user's group permissions, renders the AdminLTE layout and provides `require_permission()`.
- **Models** (`application/models/Model_*.php`) run SQL through `$this->db`. `Model_orders` reads the posted form directly and computes totals on the server.
- **Views** (`application/views/`): AdminLTE 2 pages. List pages load rows over AJAX (`fetch*Data`) into DataTables, and create/edit/delete for simple entities happen in Bootstrap modals that post AJAX.
- **Assets:** `assets/` (AdminLTE, Bootstrap 3, jQuery, plugins). Product images are uploaded to `assets/images/product_image/`.
- **Security already in place:** CSRF tokens (added to every jQuery POST in `templates/header.php`), `password_hash`, permission checks on every action, prices taken from the DB rather than the browser.

See [diagram: current architecture](../openspec/diagram/architecture.md).

## Part A target (CodeIgniter 4.7)
- Web root moves to `public/`. Assets move to `public/assets/`.
- `app/Controllers`, `app/Models`, `app/Views`, with PSR-4 namespaces (`App\...`).
- Explicit routes in `app/Config/Routes.php`.
- Login and permission checks move from constructors into **filters**.
- Controllers return responses (`return redirect()->to(...)`) instead of calling `exit`.

## Part B target (ASP.NET Core)
One solution with a shared core and three front doors:

- `Inventory.Core`: entities, EF Core `DbContext`, services (orders, stock, reports)
- `Inventory.Tests`: xUnit unit and integration tests
- `Inventory.Api`: REST + OpenAPI
- `Inventory.Mcp`: MCP server calling the same services
- `Inventory.Web`: MVC pages (last)

See [diagram: target architecture](../openspec/diagram/architecture.md) and the ADRs in [docs/adr/](adr/).
