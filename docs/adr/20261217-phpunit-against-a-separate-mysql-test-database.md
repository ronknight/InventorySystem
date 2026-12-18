# ADR: PHPUnit runs against a separate MySQL test database loaded from stock.sql

## Date (ISO)
2026-12-17

**Context**: The CI4 port was checked with Python scripts that drove the running app over HTTP and wrote to the real `stock` database. They took a checksum of each table first, used `zz-test-` names, and cleaned up afterwards. That worked, but it was risky: a bug in a test could damage real rows, and that happened once, to a brand. The scripts also lived outside the repo, needed a running server and a signed-in session, and contributors couldn't run them.

CodeIgniter's default `tests` database group is SQLite in memory. This app's SQL is MySQL-specific (`CAST(qty AS SIGNED)`, the quoted `` `groups` `` table, `stock.sql` itself), and the PHP builds used here often ship without the SQLite extension.

Three options:
- **(a)** Keep the HTTP scripts against `stock`.
- **(b)** PHPUnit on SQLite, with migrations written to mirror `stock.sql`.
- **(c)** PHPUnit on a separate MySQL/MariaDB database, `stock_test`, rebuilt from `stock.sql`.

## Decision
Use **(c)**. The `tests` group in `app/Config/Database.php` points at `stock_test`. `.env` can override it. `tests/_support/AppTestCase.php` does three things:
- It refuses to run unless the database name ends in `_test`.
- The first test of a run builds the tables from `stock.sql`.
- Before every later test, it empties the tables, resets their ids, and reruns the inserts from `stock.sql`.

Feature tests use CI4's `FeatureTestTrait`, so the app runs in the same process and no server is needed. Each test signs in by setting the session, as `Auth::login` does. CSRF is off in feature tests except `CsrfTest`. The login throttle uses an in-memory cache in `AuthTest`. CodeIgniter's example tests and their migration were removed: their migrations would rebuild tables in the same database.

## Consequences

**Positive**:
- Tests can never write to `stock`. No checksums or cleanup are needed.
- The same SQL runs in tests and in production, so MySQL behaviour (string `qty`, transactions, reserved words) is what's tested.
- One command, `vendor/bin/phpunit`, for anyone with XAMPP. No running server is needed.
- `stock.sql` remains the one source of the schema (Part A rule: no schema changes, no migrations).
- The same setup runs on GitHub Actions, with a MySQL 8.0 or MariaDB 10.11 service per job (`.github/workflows/tests.yml`), so every pull request is tested.

**Tradeoffs**:
- A one-time `CREATE DATABASE stock_test` is needed. SQLite would have needed nothing.
- Resetting the data before every test costs about 0.3 s. The suite of 83 tests takes about 30 s.
- `Session::destroy()` does nothing in the testing environment, so the logout test can only check the redirect.

**Risks**:
- Someone points `database.tests.database` at the real database → *Mitigation*: the `_test` suffix check throws before anything is dropped.
- `stock.sql` gains a statement the simple splitter can't handle (a `;` at the end of a line inside a string) → *Mitigation*: the first test fails loudly. Fix the splitter or the dump.

## Decision Owner
Project owner

## Implemented By
Claude Code, at the owner's request

## Git Tag
adr/phpunit-against-a-separate-mysql-test-database
