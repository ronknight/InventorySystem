# Tests

PHPUnit tests for the PHP app. They run in a few seconds per file, need no browser
and never touch your real data.

```console
vendor/bin/phpunit                          # everything
vendor/bin/phpunit tests/feature/OrdersTest.php   # one file
vendor/bin/phpunit --filter Escalation      # tests whose name matches
```

On Windows: `vendor\bin\phpunit`.

## One-time setup: the test database

The tests need their own empty MySQL/MariaDB database called `stock_test`:

```console
mysql -u root -e "CREATE DATABASE stock_test CHARACTER SET utf8mb4"
```

The connection is the `tests` group in `app/Config/Database.php` (localhost, root, no
password, as XAMPP ships). If yours differs, override it in `.env`:

```ini
database.tests.username = me
database.tests.password = secret
```

Before every test, `tests/_support/AppTestCase.php` empties `stock_test` and loads
`stock.sql` into it, so each test starts from a clean install: company 1, the
Administrator (1) and Owners (4) groups, and user 1 `admin`. It refuses to run unless the
database name ends in `_test`, so a wrong setting can't wipe `stock`.

## What's here

| File | What it checks |
| --- | --- |
| `unit/OrderTotalsTest.php` | Order totals: service charge, VAT, discount capping, bad discounts |
| `unit/MoneyTest.php` | Line amounts and percentages, exact to the cent on every PHP version |
| `unit/PermissionKeysTest.php` | The permission allow-list and the safe unserialize |
| `unit/HealthTest.php` | CodeIgniter's own sanity checks (paths, baseURL) |
| `feature/AuthTest.php` | Sign in, one message for bad email or password, throttling, logout is POST only |
| `feature/PagesTest.php` | Every sidebar page opens; the permission filter redirects or answers 403 |
| `feature/GroupsTest.php` | Group CRUD, and you can't grant or edit rights you don't have |
| `feature/UsersTest.php` | User CRUD, hashed passwords, and no promoting anyone above yourself |
| `feature/OrdersTest.php` | Prices from the database, stock in and out, never below zero |
| `feature/ReportsTest.php` | Paid-only totals and the CSV export |
| `feature/CsrfTest.php` | A POST without the CSRF token is refused |

## Writing a test

Feature tests extend `Tests\Support\AppTestCase`, which gives you:

- `asAdmin()` / `asUser($id)`: sign in by putting the user in the session, then
  `->get('path')` or `->post('path', [...])`.
- `makeGroup($name, [$keys])`, `makeUser($username, $groupId)` (password `TestPass123`),
  `makeProduct($name, $price, $qty)`, `makeStore()`.
- `value($sql, $binds)` to read one value back, `groupPermissions($id)`.

CSRF is off in feature tests so forms can be posted directly; `CsrfTest` turns it back on.
Check the result in the database, not only the page: an escalation test should prove the
row didn't change.

```php
public function testCantCreateAGroupWithAPermissionYouLack(): void
{
    $this->asUser($this->manager)->post('groups/create', ['group_name' => 'Sneaky', 'permission' => ['viewUser']]);

    $this->assertSame(0, $this->groupCount('Sneaky'));
}
```

Pure functions (no request, no database) go in `tests/unit/` and extend
`CodeIgniter\Test\CIUnitTestCase`.

## On GitHub

`.github/workflows/tests.yml` runs the suite on every push to master and every pull
request: PHP 8.2 and 8.4, each against MySQL 8.0 and MariaDB 10.11 (four jobs). Each job
starts its own empty database server and points `database.tests.*` at it through `.env`.

More: [CodeIgniter testing guide](https://codeigniter.com/user_guide/testing/index.html),
[PHPUnit docs](https://docs.phpunit.de/en/10.5/).
