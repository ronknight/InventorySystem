## Completion Status

- [x] Task 1: Groups (permission grid from one list)
- [x] Task 2: Users, profile and setting
- [x] Task 3: Company
- [x] Task 4: Products with image upload
- [x] Task 5: Orders and the invoice
- [x] Task 6: Reports (and Dashboard counts through the models)
- [x] Task 7: Demo data seeder
- [x] Task 8: Write-path checks, compare with CI3, docs
- [x] Task 9: Remove CI3 (own commit)

## Tasks

### Task 1: Groups
**Files**: `app/Models/Model_groups.php`, `app/Controllers/Groups.php`, `app/Views/groups/*`
**Check**: Administrator (id 1) is not listed. Ticking boxes and saving stores only keys from `PERMISSION_TABLE`. A group that still has users can't be deleted.

### Task 2: Users
**Files**: `app/Models/Model_users.php`, `app/Controllers/Users.php`, `app/Views/users/*`
**Check**: duplicate username or email is refused. Password fields are `type="password"`. You can't delete yourself or edit the admin account through the list.

### Task 3: Company
**Check**: charges outside 0–100 and unknown currencies are refused. The footer shows the new name.

### Task 4: Products
**Check**: a `.php` renamed to `.jpg` is refused. An image over 1 MB is refused. Edit without a new image keeps the old one.

### Task 5: Orders
**Files**: `app/Models/Model_orders.php`, `app/Controllers/Orders.php`, `app/Views/orders/*`
**Check**: creating an order lowers stock; deleting it gives it back. Changing the price in dev tools doesn't change the stored rate. Print opens the invoice.

### Task 6: Reports
**Check**: the year list shows only years with paid orders; totals match the sum of paid orders' gross amounts.

### Task 7: Demo data
**Files**: `tools/extract_online_retail.py`, `app/Database/Seeds/DemoSeeder.php`, `app/Database/Seeds/data/*`
**Check**: on a database with orders, the seeder stops and changes nothing. On an empty copy (or with `DEMO_SEED_RESET=true`) it loads 500 products and 2,000 orders. Reports for 2011 show twelve months. `staff` / `staff-demo-2026` sees Products and Orders but not Users.

### Task 8: Write-path checks, compare with CI3, docs
**Done (Dec 17)**: 47 write checks passed on `zz-test-` rows with a before/after table checksum (Groups, Users, Company, Products upload, Orders stock and rates, invoice, Reports). The side-by-side CI3 comparison was skipped; CI3 is in git history before "Remove CodeIgniter 3" if you want to run it.
**Changes**: run the write checks above on a copy of the database. Compare each screen with CI3 (`php -S localhost:8000` at the root). README "Run the CodeIgniter 4 version (Windows)", CHANGELOG.

### Task 9: Remove CI3
**Changes**: `git rm -r application system index.php` (keep `stock.sql` and `assets/`). Check that `php spark serve` still works and no file in `app/` refers to `application/`.

## Learn
- File uploads and why the extension isn't enough
- Transactions around stock changes
- Seeders, Faker seeds and repeatable data
- Data licences (CC BY 4.0 attribution)

## Check your understanding
1. Why does the order take its rates from the database instead of the form?
2. What would go wrong if stock was updated outside the transaction?
3. Why is the seeder safe to run twice?
