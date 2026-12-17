## Completion Status

- [ ] Task 1: Toolchain and database
- [ ] Task 2: CI4 starter next to CI3
- [ ] Task 3: Config: `.env`, `indexPage`, CSRF, assets link
- [ ] Task 4: Layout and Dashboard
- [ ] Task 5: Login and the two filters
- [ ] Task 6: Brands end to end (the pattern)
- [ ] Task 7: Categories, Stores, Attributes on your own
- [ ] Task 8: Compare with CI3, docs, push

## Tasks

### Task 1: Toolchain and database
**Changes**: `brew install php composer mysql`; `brew services start mysql`; `mysql -u root -e 'CREATE DATABASE stock CHARACTER SET utf8mb4'`; `mysql -u root stock < stock.sql`.
**Check**: `php -v` ≥ 8.2; `php -m` lists `intl`, `mbstring`, `mysqli`; `mysql -u root stock -e 'SELECT COUNT(*) FROM \`groups\`'` works. Try it without backticks once and read the error.

### Task 2: CI4 starter next to CI3
**Changes**: `git switch -c stage-01-ci4-port-day-1`; `composer create-project codeigniter4/appstarter /tmp/ci4`; copy `app public writable tests spark env phpunit.dist.xml preload.php composer.json composer.lock` into the repo; merge `.gitignore` (ignore `vendor/`, `.env`, `writable/*` contents); `composer install`.
**Check**: `php spark --version` prints 4.7.x; `git status` shows no `vendor/` or `.env`.

### Task 3: Config
**Files**: `.env`, `app/Config/App.php`, `app/Config/Filters.php`, `app/Config/Security.php`, `public/assets`
**Changes**: `.env`: `CI_ENVIRONMENT = development`, `app.baseURL`, `database.default.*`. `App.php`: `$indexPage = ''`. `Filters.php`: enable `csrf` in `$globals['before']`. `Security.php`: `$regenerate = false`. `cd public && ln -s ../assets assets`.
**Check**: `php spark serve` shows the welcome page; http://localhost:8080/assets/dist/css/AdminLTE.min.css loads.

### Task 4: Layout and Dashboard
**Files**: `app/Views/layouts/main.php`, `app/Views/dashboard.php`, `app/Controllers/Dashboard.php`
**Changes**: merge CI3's `templates/header.php`, `header_menu.php`, `side_menubar.php`, `footer.php` into one layout with `<?= $this->renderSection('content') ?>`. Replace the CI3-only calls using the cheat sheet in `design.md`. Port the dashboard counts.
**Check**: `/dashboard` renders with the sidebar (temporarily without auth).

### Task 5: Login and the two filters
**Files**: `app/Controllers/Auth.php`, `app/Models/Model_auth.php`, `app/Models/Model_groups.php`, `app/Filters/AuthFilter.php`, `app/Filters/PermissionFilter.php`, `app/Config/Filters.php`, `app/Config/Routes.php`
**Changes**: port login/logout (keep `regenerate(true)` and the single error message). `AuthFilter::before()` returns `redirect()->to('auth/login')` when not signed in. `PermissionFilter::before($request, $arguments)` loads the user's group, `unserialize(..., ['allowed_classes' => false])`, and returns a redirect (or a 403 JSON response for AJAX) when `$arguments[0]` is missing. Register both as aliases.
**Check**: signed out, `/dashboard` goes to login; `admin@admin.com` / `password` gets in (change it!); a wrong password shows the error.

### Task 6: Brands end to end (the pattern)
**Files**: `app/Models/Model_brands.php`, `app/Controllers/Brands.php`, `app/Views/brands/index.php`, routes
**Changes**: port the model with the cheat sheet; port the controller methods `index`, `fetchBrandData`, `fetchBrandDataById/(:num)`, `create`, `update/(:num)`, `remove`, returning `setJSON` for the AJAX ones; one route group with `permission:viewBrand` etc. per route.
**Check**: list, add, edit and delete a brand through the modals; with the browser dev tools, confirm each POST carries `csrf_test_name`.

### Task 7: Categories, Stores, Attributes on your own
**Changes**: same pattern as Brands. Attributes also has the values sub-page (`addvalue/(:num)`, `createValue`, `updateValue`, `removeValue`).
**Check**: every action works for a user with permissions; a user without `viewStore` is redirected.

### Task 8: Compare with CI3, docs, push
**Changes**: run CI3 at the root with `php -S localhost:8000` (expect deprecation notices) and compare each ported screen. Add "Run the CodeIgniter 4 version (macOS)" to `README.md`, a CHANGELOG line, push, ask for a review.

## Learn
- Composer, `.env`, `public/` as web root
- PSR-4 namespaces
- Routes, filters, returning responses
- View layouts and sections
- CSRF and sessions in CI4

## Check your understanding
1. Why is `public/` a safer web root than the project root?
2. What problem do filters (middleware) solve compared with checks in constructors?
3. Why did you replace auto routing with explicit routes?
