## Why

The owner can do the CodeIgniter 3 → 4 port in about two days. Day 1 sets up CI4 next to the CI3 code and ports the shared plumbing (layout, login, permissions) plus every simple CRUD screen, using Brands as the pattern. Day 2 (Stage 02) does the hard screens and the demo data.

## What Changes

- Toolchain on macOS: PHP 8.2+, Composer, MySQL; `stock.sql` imported.
- CI4 4.7 app **next to** the CI3 code: `app/`, `public/`, `writable/`, `spark`, `tests/`. CI3 keeps `application/` and `system/` until Stage 02, so both can run for comparison.
- Root `composer.json`/`composer.lock` replaced by CI4's; `.env` for local config; `app.indexPage = ''` so URLs match CI3.
- `public/assets` → symlink to `../assets` (moved for real in Stage 02).
- **Layout:** the four template views become one CI4 layout with `$this->extend()` / `$this->section()`.
- **Auth:** `Auth` controller + an `auth` filter on every route except `auth/*`.
- **Permissions:** a `permission` filter taking a key as its argument (`['filter' => 'permission:viewBrand']`), JSON 403 for AJAX routes.
- **Screens:** Dashboard, Brands, Categories, Stores, Attributes (and values).

## Capabilities

### New Capabilities
- `ci4-skeleton`: CI4 app served by `php spark serve`
- `ci4-auth-permissions`: login, logout, `auth` and `permission` filters

### Modified Capabilities
- `inventory-core` (see `openspec/specs/inventory-core/spec.md`): same behaviour, now on CI4 for the screens above

## Non-goals

- Products, Orders, Reports, Users, Groups, Company (Stage 02).
- Any schema change.
- Deleting CI3 (Stage 02).

## Impact

- **New files**: `app/**` (Controllers: `Auth`, `Dashboard`, `Brands`, `Category`, `Stores`, `Attributes`; Models for those; `Filters/AuthFilter.php`, `Filters/PermissionFilter.php`; `Views/layouts/main.php` and the screen views), `public/**`, `writable/**`, `spark`, `env`
- **Modified files**: `composer.json`, `composer.lock`, `.gitignore`, `README.md`, `CHANGELOG.md`
- **Local only**: `.env`, `vendor/`
