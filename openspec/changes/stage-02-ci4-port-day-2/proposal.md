## Why

Day 2 of the CodeIgniter 3 → 4 port. Day 1 (Stage 01) set up CI4, the layout, login, the two filters and the simple CRUD screens. Day 2 ports the screens with real logic (uploads, money, stock, permissions editing), adds repeatable demo data, and then removes CI3.

## What Changes

- **Groups**: list, create, edit, delete, with the permission grid built from one list (`Model_groups::PERMISSION_TABLE`). Posted keys are filtered against that list before they are stored.
- **Users**: list, create, edit, delete, profile and setting. Usernames and emails are unique. The admin account (id 1) is protected, and you can't delete yourself.
- **Company**: one settings form (charges 0–100, currency from the CI3 list).
- **Products**: list, create, edit, delete with image upload (CI4 `UploadedFile`, image checks, random file name).
- **Orders**: list, create, edit, delete and a printable invoice. Prices come from the database, stock changes run in one transaction, and the invoice is a real view instead of an HTML string.
- **Reports**: paid totals per month for a chosen year.
- **Demo data**: `DemoSeeder` plus a committed CSV subset of UCI Online Retail II (CC BY 4.0), with Faker seeded at 2026.
- **PermissionFilter** accepts several keys (any of them is enough).
- **CI3 removed** (`application/`, `system/`, root `index.php`) in its own commit.

## Capabilities

### New Capabilities
- `demo-data`: `php spark db:seed DemoSeeder`

### Modified Capabilities
- `inventory-core`: same behaviour, now on CI4 for every screen
- `ci4-auth-permissions`: route filters can list several keys

## Non-goals

- Any schema change (Part A).
- Returns (the CSV is kept for after Jan 13).
- Converting the models to `CodeIgniter\Model`.

## Impact

- **New files**: `app/Controllers/{Groups,Users,Company,Products,Orders,Reports}.php`, the matching models and views, `app/Views/orders/invoice.php`, `app/Database/Seeds/DemoSeeder.php`, `app/Database/Seeds/data/*`, `tools/extract_online_retail.py`
- **Modified files**: `app/Config/Routes.php`, `app/Filters/PermissionFilter.php`, `app/Controllers/{BaseController,Dashboard}.php`, `.gitignore`, `README.md`, `CHANGELOG.md`, `docs/DEMO_DATA.md`
- **Removed**: `application/`, `system/`, `index.php` (last commit)
