<h1 align="center"><a href="https://github.com/ronknight/InventorySystem">Inventory System</a></h1>
<h4 align="center">Free inventory, orders, invoices and sales reports for small businesses, and a real-world PHP project for students to learn from.<br/>PHP 8 · CodeIgniter 4 · MySQL · AdminLTE</h4>

<p align="center">
<a href="https://github.com/ronknight/InventorySystem/actions/workflows/tests.yml"><img alt="Tests" src="https://github.com/ronknight/InventorySystem/actions/workflows/tests.yml/badge.svg"></a>
<a href="https://github.com/ronknight/InventorySystem/releases/latest"><img alt="Latest release" src="https://img.shields.io/github/v/release/ronknight/InventorySystem"></a>
<img alt="PHP 8.2+" src="https://img.shields.io/badge/PHP-8.2%2B-777bb4?logo=php&logoColor=white">
<img alt="CodeIgniter 4.7" src="https://img.shields.io/badge/CodeIgniter-4.7-ee4323?logo=codeigniter&logoColor=white">
<a href="#license-and-credits"><img alt="License: MIT, with exceptions" src="https://img.shields.io/badge/License-MIT%2C%20with%20exceptions-yellow.svg"></a>
<a href="CONTRIBUTING.md"><img alt="PRs welcome" src="https://img.shields.io/badge/PRs-welcome-brightgreen.svg"></a>
<a href="https://github.com/ronknight/InventorySystem/labels/good%20first%20issue"><img alt="Good first issues" src="https://img.shields.io/github/issues/ronknight/InventorySystem/good%20first%20issue?label=good%20first%20issues&color=7057ff"></a>
<a href="https://github.com/ronknight/InventorySystem/stargazers"><img alt="Stars" src="https://img.shields.io/github/stars/ronknight/InventorySystem?logo=github"></a>
<a href="https://github.com/ronknight/InventorySystem/network/members"><img alt="Forks" src="https://img.shields.io/github/forks/ronknight/InventorySystem?color=blue&logo=github"></a>
<br>
<a href="https://twitter.com/PinoyITSolution"><img src="https://img.shields.io/twitter/follow/PinoyITSolution?style=social"></a>
<a href="https://youtube.com/@PinoyITSolution"><img src="https://img.shields.io/youtube/channel/subscribers/UCeoETAlg3skyMcQPqr97omg"></a>
<a href="https://github.com/ronknight?tab=followers"><img src="https://img.shields.io/github/followers/ronknight?style=social"></a>
</p>

<p align="center">
  <a href="#whats-new-in-20">What's new</a> •
  <a href="#features">Features</a> •
  <a href="#for-small-businesses">For small businesses</a> •
  <a href="#screenshots">Screenshots</a> •
  <a href="#run-it-locally">Run it locally</a> •
  <a href="#learn-with-it">Learn with it</a> •
  <a href="#diagrams">Diagrams</a> •
  <a href="#contributing">Contributing</a> •
  <a href="#roadmap">Roadmap</a> •
  <a href="#license-and-credits">License and credits</a>
</p>

---

## What's new in 2.0
Version 2.0 moves the whole app to **CodeIgniter 4.7 on PHP 8.2+**. The old CodeIgniter 3 code is gone; it is still in the git history and the `v1` tag.

- **Up to date:** CodeIgniter 4.7, PHP 8.4 tested, and explicit routes in place of auto routing.
- **Tested:** 83 PHPUnit tests cover sign-in, permissions and escalation, orders and stock, and reports.
- **Safer:**
  - CSRF on every form, and a permission check on every route.
  - Order prices come from the database, not the browser.
  - Uploaded images are checked by their content.
  - Output is escaped, JSON is HTML-safe, and the `nosniff` header is sent.
- **New:** a printable invoice, a print button and CSV export on Reports, and month names in the report.
- **Demo data:** one command loads 500 real products and 2,000 orders (from an open dataset) to try everything.
- **Documented:** a requirements doc, a roadmap, architecture decision records (ADRs), specs and diagrams in [`docs/`](docs/) and [`openspec/`](openspec/).

See the [CHANGELOG](CHANGELOG.md) for details.

## Features
| Area | What you can do |
|---|---|
| **Dashboard** | Totals for products, paid orders, users and stores at a glance |
| **Products** | Add, edit and remove products with SKU, price, stock, image, brand, category, store and attributes; low-stock and out-of-stock flags |
| **Orders** | Create orders from the product list. Totals include service charge, VAT and discount. Stock goes down automatically and comes back if an order is deleted. Mark orders paid or unpaid. |
| **Invoices** | Print a clean invoice for any order |
| **Reports** | Paid sales per month for any year, as a chart and a table, with **Print / Save as PDF** and **CSV download** for Excel |
| **Catalog** | Brands, categories, stores and attributes (e.g. size, colour) with their values |
| **Users and groups** | Create users and groups, and choose exactly what each group can view, create, update or delete (36 permissions) |
| **Company settings** | Name, address, phone, currency (150+ currencies), service charge and VAT rates, invoice message |
| **Your account** | Profile page and a settings page to change your details and password |

## For small businesses
No budget for inventory software? InventorySystem is **free to download**: no licence fee, no subscription, no per-user price.

> **Before you use it in a business:** the screens (`app/Views/`) and the database schema (`stock.sql`) still come from the original CodersFolder download, which has no open-source licence. They are being replaced with code written for this project. Until then, only the code written for this project is MIT (see [License and credits](#license-and-credits)). Check with a lawyer before using the app commercially.

- **Runs on what you already have.** A spare Windows PC with [XAMPP](https://www.apachefriends.org) is enough for one shop. For several people or stores, a basic PHP + MySQL web host also works.
- **Covers the daily basics:**
  - products and stock, with low-stock and out-of-stock flags;
  - orders with VAT, service charge and discounts, plus printable invoices;
  - monthly sales reports you can open in Excel;
  - staff accounts with their own permissions.
- **Your data stays yours.** It lives in your own MySQL database, and you can export reports as CSV whenever you like.
- **Try it before you rely on it.** Load the demo data, click through a normal day, then start fresh with your own products.

**Good to know before you switch:**
- It is built for **one company** with one or more stores.
- It has **no** accounting, barcode scanning, purchase orders or online-shop sync yet (see the [roadmap](#roadmap)).
- It's a community project provided **as-is, without warranty or paid support**. Back up the database regularly (for example `mysqldump stock > backup.sql`).
- If you put it online, follow the checklist in [SECURITY.md](SECURITY.md).

Questions or ideas from shop owners are very welcome: [open an issue](https://github.com/ronknight/InventorySystem/issues/new/choose) and describe how you work.

## Screenshots
Taken from the app with the demo data loaded (`php spark db:seed DemoSeeder`). Customer names are made up by Faker.

| | |
|---|---|
| ![Dashboard](docs/screenshots/dashboard.png)<br/>**Dashboard:** totals at a glance | ![Products](docs/screenshots/products.png)<br/>**Products:** search, sort and page through 500 products |
| ![Order edit](docs/screenshots/order-edit.png)<br/>**Orders:** pick products, and the totals and stock update | ![Invoice](docs/screenshots/invoice.png)<br/>**Invoice:** print it or save it as a PDF |
| ![Reports](docs/screenshots/reports.png)<br/>**Reports:** paid sales per month, print or CSV | ![Permissions](docs/screenshots/permissions.png)<br/>**Groups:** tick exactly what each group may do |
| ![Orders list](docs/screenshots/orders.png)<br/>**Order list:** paid and unpaid at a glance | ![Login](docs/screenshots/login.png)<br/>**Sign in** |

## Run it locally
**You need:** PHP 8.2+ with `intl`, `mbstring`, `mysqli`, `fileinfo` and `curl`; [Composer](https://getcomposer.org); MySQL or MariaDB ([XAMPP](https://www.apachefriends.org) works).

1. **Get the code:** `git clone https://github.com/ronknight/InventorySystem.git` and `cd InventorySystem`.
2. **Database:** create a database called `stock` and import `stock.sql`, for example in phpMyAdmin.
3. **Install:** `composer install`, then copy `env` to `.env` and set:
   ```
   CI_ENVIRONMENT = development
   app.baseURL = 'http://localhost:8080/'
   database.default.hostname = localhost
   database.default.database = stock
   database.default.username = root
   database.default.password =
   database.default.DBDriver = MySQLi
   ```
4. **Assets:** link `public/assets` to the `assets/` folder.
   - Windows (PowerShell): `New-Item -ItemType Junction -Path public\assets -Target assets`
   - macOS/Linux: `ln -s ../assets public/assets`
5. **Run:** `php spark serve`, then open http://localhost:8080.
6. **Sign in:** `admin@admin.com` / `password`. **Change this password right away** on the Setting page: everyone who reads this README knows it.
7. **Optional demo data:** `php spark db:seed DemoSeeder` (into an empty database; see [docs/DEMO_DATA.md](docs/DEMO_DATA.md)). Then open Reports and pick **2011**.

**Using XAMPP's Apache instead:** clone into `C:\xampp\htdocs\InventorySystem` and set `app.baseURL = 'http://localhost/InventorySystem/'`. The root `.htaccess` forwards requests to `public/`.

**Run the tests:** create an empty `stock_test` database, then `vendor/bin/phpunit` (89 tests, about 30 seconds). They load `stock.sql` into `stock_test` and never touch `stock`. GitHub runs them on every pull request too. See [tests/README.md](tests/README.md).

**Troubleshooting:** "Unable to connect to the database … actively refused" means MySQL isn't running.

### Run the .NET API
The ASP.NET Core API in [`dotnet/`](dotnet/) is Part B of the [roadmap](docs/ROADMAP.md). You need the .NET 10 SDK (macOS: `brew install dotnet@10` and follow its PATH note, or the installer from [dot.net](https://dot.net)).

It reads the same `stock` database as the PHP app. Tell it where that is once; user secrets are kept outside the repo, so the password is never committed:

```console
cd dotnet/src/Inventory.Api
dotnet user-secrets set "ConnectionStrings:Stock" "server=localhost;database=stock;user=root;password="
dotnet user-secrets set "Jwt:Key" "$(openssl rand -base64 48)"
```

Then, from the repo root:

```console
dotnet build dotnet
dotnet test dotnet                                # creates and uses its own database, stock_dotnet_test
dotnet run --project dotnet/src/Inventory.Api     # then: curl http://localhost:5033/health
```

Everything except `/health` and the login needs a token. Sign in with a user from the PHP app:

```console
curl -s localhost:5033/api/auth/login -H 'Content-Type: application/json' -d '{"email":"admin@admin.com","password":"password"}'
curl -s localhost:5033/api/products -H "Authorization: Bearer <accessToken from above>"
```

In development, the API describes itself at http://localhost:5033/openapi/v1.json.

**Search by meaning (optional):** `GET /api/products/search?q=present for a baby` uses a small AI model on your own computer; nothing is sent to the internet. Install [Ollama](https://ollama.com) (macOS: `brew install ollama`, then `brew services run ollama`) and get the model once with `ollama pull nomic-embed-text` (274 MB). The first search takes a few seconds, because every product goes through the model once. Without Ollama this one address answers 503 and the rest works.

```console
curl -s -G localhost:5033/api/products/search --data-urlencode "q=present for a baby" -H "Authorization: Bearer <accessToken>"
```

**With Docker instead:** `dotnet/compose.yaml` runs the API with its own MySQL, separate from your `stock` database. Copy `dotnet/.env.example` to `dotnet/.env`, fill in the three values, and run `docker compose up --build --wait` in `dotnet/`. The API is then at http://localhost:8081. [docs/DEMO.md](docs/DEMO.md) is a guided tour.

### Before you put it on a server
This is a sample and learning project, provided as-is. If you deploy it, read [SECURITY.md](SECURITY.md) first: change the default login, use `CI_ENVIRONMENT = production`, HTTPS, and a real database user with a password, and serve only `public/`.

## Learn with it
New to PHP or web apps? This project is small enough to read in an afternoon and real enough to be worth it. It's a good next step after tutorials.

- **See a whole app work end to end.** Each feature goes from a route (`app/Config/Routes.php`) to a controller (`app/Controllers`), a model (`app/Models`) and a view (`app/Views`). Pick a screen and follow it.
- **Learn the things tutorials skip:**
  - sign-in and sessions, and permissions per group;
  - CSRF protection and safe file uploads;
  - database transactions (an order and its stock change save together);
  - printing and CSV export.
- **Practice on real-looking data.** One command loads 500 products and 2,000 orders from a public retail dataset.
- **See why, not just how.** Every design decision is written down as a short ADR in [`docs/adr/`](docs/adr/), and there are [diagrams](openspec/diagram/README.md) of the flows. The [roadmap](docs/ROADMAP.md) continues into ASP.NET Core, Docker, the cloud and AI, so you can follow along.
- **Make your first open-source contribution.** Look for [good first issues](https://github.com/ronknight/InventorySystem/labels/good%20first%20issue), and read [CONTRIBUTING.md](CONTRIBUTING.md). Small fixes to docs are welcome too.

**Ideas to try on your own:** add a "low stock" report, export products to CSV, add a search box to Reports, or add a PHPUnit test for Brands or Products next to the ones in [`tests/feature/`](tests/feature/).

## Diagrams
All diagrams are [Mermaid](https://mermaid.js.org) text files in [`openspec/diagram/`](openspec/diagram/README.md), so GitHub draws them and you can edit them in a pull request. The set covers C4 context and containers, the request pipeline, data flow (DFD), the ER model, UML class, sequence, state and use-case diagrams, workflows, deployment and the roadmap Gantt chart.

How a request moves through the app:

```mermaid
flowchart LR
    B["Browser"] --> R["Routes<br/>(explicit)"] --> F{"Filters<br/>CSRF, signed in,<br/>permission"}
    F -->|ok| C["Controller"] --> M["Model"] --> D[("MySQL<br/>stock")]
    C --> V["View<br/>(AdminLTE)"] --> B
    F -->|"no"| X["Login page /<br/>dashboard / 403"]
```

## Contributing
Everyone is welcome: beginners, students and experienced developers alike.

- **New here?** Pick a [good first issue](https://github.com/ronknight/InventorySystem/labels/good%20first%20issue), such as [#2: import products from CSV](https://github.com/ronknight/InventorySystem/issues/2).
- **Found a bug or have an idea?** [Open an issue](https://github.com/ronknight/InventorySystem/issues/new/choose).
- **Ready to code?** Read [CONTRIBUTING.md](CONTRIBUTING.md) for setup, the house rules and how to send a pull request.
- **Found a security problem?** Report it privately; see [SECURITY.md](SECURITY.md).

Please follow the [Code of Conduct](CODE_OF_CONDUCT.md). If this project helps you, a ⭐ helps others find it.

## Roadmap
The app is being rebuilt step by step as an open learning project:
- **Done:** the CodeIgniter 4 port, demo data, and report export (v2.0).
- **Done since v2.0:** an ASP.NET Core 10 API that shares the same database: brands, products and orders, sign-in and permissions, tests, CI and Docker ([demo](docs/DEMO.md)).
- **Next:** deployments to free cloud tiers, and AI features.

Plans and decisions are public: [PRD.md](PRD.md), [docs/ROADMAP.md](docs/ROADMAP.md), [docs/adr/](docs/adr/) and [openspec/](openspec/). Ideas and help are welcome on any stage.

## License and credits
- **License:** the code written for this project is released under the [MIT License](LICENSE). You may use, change and share it, including commercially, as long as you keep the copyright notice. It comes **without warranty**.
- **Not covered by the MIT License:** the views in `app/Views/` (apart from `app/Views/errors/`, which come from CodeIgniter) and the schema and sample data in `stock.sql`. They come from the original CodersFolder download below, are still largely unchanged, and are not ours to license. They are being replaced. The exact list is in [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md#where-the-app-came-from).
- **Third-party work:** this project is built on other people's work, which keeps its own licence: CodeIgniter 4 (MIT), AdminLTE 2 (MIT), Bootstrap, jQuery, DataTables, Chart.js, Font Awesome (SIL OFL 1.1 / MIT) and others. The full list with licences and copyright holders is in [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md). Their names and logos are trademarks of their owners, and this project isn't affiliated with or endorsed by them.
- **Origin:** this project started in 2018 from the free "Stock Management System v2" download by [CodersFolder](https://codersfolder.com/2018/02/stock-management-system-v2-codeigniter/). That original work remains its authors'. The controllers and models were rewritten for CodeIgniter 4 but keep the original's structure.
- **Demo data:** adapted from Chen, D. (2012), *Online Retail II*, UCI Machine Learning Repository, https://doi.org/10.24432/C5CG6D, [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). Names and addresses in the demo data are generated by Faker and are not real people.
- **Made by** [ronknight](https://github.com/ronknight) and [contributors](https://github.com/ronknight/InventorySystem/graphs/contributors), with help from AI coding tools (see [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md)).
