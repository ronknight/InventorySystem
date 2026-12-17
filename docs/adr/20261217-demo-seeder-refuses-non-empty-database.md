# ADR: The demo seeder refuses to run on a database that already has data

## Date (ISO)
2026-12-17

**Context**: Stage 02 adds `DemoSeeder` (`php spark db:seed DemoSeeder`), which loads 500 products and 2,000 orders from the Online Retail II subset (see `docs/DEMO_DATA.md`). The same `stock` database is used on the owner's laptop, by the .NET stages and on the free cloud databases. Some of those copies hold data someone typed in by hand. A seeder that adds or wipes rows without checking could mix demo orders into real ones or delete real ones. `spark db:seed` takes no options of its own.

Three options:
- **(a)** Always truncate the demo tables, then insert.
- **(b)** Always insert, never delete.
- **(c)** Insert only when `products` and `orders` are empty. Empty six tables first only when the `DEMO_SEED_RESET=true` environment variable is set.

## Decision
Use **(c)**. Without the flag, the seeder prints why it stopped and changes nothing. With the flag, it truncates `orders_item`, `orders`, `products`, `brands`, `categories` and `stores` and removes the two demo users. It never touches the company row, existing groups or the admin user. Everything after the reset runs in one transaction. Faker is seeded (2026), so every run produces the same data.

## Consequences

**Positive**:
- Running the command by mistake on a database with orders does nothing.
- Same data on every run, so tests and screenshots repeat.
- No schema change (Part A rule).

**Tradeoffs**:
- On a database that has only products, you have to reset to seed. That is acceptable for a demo tool.
- `TRUNCATE` commits on its own in MySQL, so the reset step can't be rolled back with the inserts.

**Risks**:
- Someone sets `DEMO_SEED_RESET=true` in `.env` and forgets it → *Mitigation*: the docs say to set it only in the shell for one run, and to `mysqldump` first. The seeder prints a yellow warning listing the tables it empties.

## Decision Owner
Project owner

## Implemented By
Claude Code, at the owner's request

## Git Tag
adr/demo-seeder-refuses-non-empty-database
