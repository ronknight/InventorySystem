# Contributing to InventorySystem

Thanks for helping! Bug reports, fixes, docs, translations and new features are all welcome, from first-time contributors too.

## Good places to start
- Issues labelled [`good first issue`](https://github.com/ronknight/InventorySystem/labels/good%20first%20issue) or [`help wanted`](https://github.com/ronknight/InventorySystem/labels/help%20wanted). For example, [#2: import products from CSV](https://github.com/ronknight/InventorySystem/issues/2).
- Anything in [docs/ROADMAP.md](docs/ROADMAP.md) that has no owner yet.
- Typos and unclear steps in the README or `docs/`.

Comment on an issue before starting something big, so two people don't build the same thing.

## Set up
Follow "Run it locally" in the [README](README.md). Load the demo data (`php spark db:seed DemoSeeder`) so every screen has something to show.

## Make a change
1. Fork the repo and create a branch from `master`: `git switch -c fix-short-description`.
2. Keep a pull request to **one change**. Small PRs get reviewed faster.
3. Follow the rules the code already follows ([AGENTS.md](AGENTS.md)):
   - Don't change the database schema (`stock.sql`) without opening an issue first.
   - Quote the `groups` table as `` `groups` `` in raw SQL (it is reserved in MySQL 8).
   - Add an explicit route in `app/Config/Routes.php` with a `permission:` filter; there is no auto routing.
   - Every form that POSTs needs `<?= csrf_field() ?>`. Escape output with `esc()`. Passwords only through `password_hash` / `password_verify`.
4. Update what your change affects: `docs/`, the matching diagram in `openspec/diagram/`, and a line in [CHANGELOG.md](CHANGELOG.md) under "Unreleased". For a design decision, add an ADR in `docs/adr/`.
5. Test it: run `vendor/bin/phpunit` (one-time setup: an empty `stock_test` database, see [tests/README.md](tests/README.md)), add a test for what you changed when you can, and click through the screens you touched. GitHub Actions runs the same tests on your pull request (PHP 8.2 and 8.4, MySQL 8 and MariaDB); a red check means something broke.
6. Open the pull request and say what you changed, why, and how you tested it. Link the issue (`Fixes #123`).

## Licensing of contributions
By opening a pull request you agree that your contribution is licensed under the project's [MIT License](LICENSE), and that you have the right to submit it. Only submit code, images or data that you wrote yourself, or that come with a licence that allows it. Then add the credit to [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md). Never commit real customer data, passwords or keys.

## Reporting bugs and asking questions
- Bugs and ideas: [open an issue](https://github.com/ronknight/InventorySystem/issues/new/choose) with the steps to reproduce, what you expected, and your PHP and MySQL versions.
- Security problems: don't open a public issue. See [SECURITY.md](SECURITY.md).

Everyone taking part agrees to the [Code of Conduct](CODE_OF_CONDUCT.md).
