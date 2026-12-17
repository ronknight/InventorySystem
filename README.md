<p><a target="_blank" href="https://app.eraser.io/workspace/m5slGlRfBf7Xmi5HwElp" id="edit-in-eraser-github-link"><img alt="Edit in Eraser" src="https://firebasestorage.googleapis.com/v0/b/second-petal-295822.appspot.com/o/images%2Fgithub%2FOpen%20in%20Eraser.svg?alt=media&amp;token=968381c8-a7e7-472a-8ed6-4a6626da5501"></a></p>


<h1 align="center"><a href="https://github.com/ronknight/InventorySystem">Inventory System</a></h1>
<h4 align="center">A free, open-source inventory, ordering and sales-report web app for small shops: PHP 8, CodeIgniter 4, MySQL and AdminLTE.</h4>

<p align="center">
<a href="https://github.com/ronknight/InventorySystem/releases/latest"><img alt="Latest release" src="https://img.shields.io/github/v/release/ronknight/InventorySystem"></a>
<img alt="PHP 8.2+" src="https://img.shields.io/badge/PHP-8.2%2B-777bb4?logo=php&logoColor=white">
<img alt="CodeIgniter 4.7" src="https://img.shields.io/badge/CodeIgniter-4.7-ee4323?logo=codeigniter&logoColor=white">
<a href="LICENSE"><img alt="License: MIT" src="https://img.shields.io/badge/License-MIT-yellow.svg"></a>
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
  <a href="#screenshots">Screenshots</a> •
  <a href="#run-it-locally">Run it locally</a> •
  <a href="#contributing">Contributing</a> •
  <a href="#roadmap">Roadmap</a> •
  <a href="#license-and-credits">License and credits</a>
</p>

---

## What's new in 2.0
Version 2.0 moves the whole app to **CodeIgniter 4.7 on PHP 8.2+**. The old CodeIgniter 3 code is gone; it is still in the git history and the `v1` tag.

- **Up to date:** CodeIgniter 4.7, PHP 8.4 tested, and explicit routes in place of auto routing.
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

## Screenshots
![Login page](assets/images/screenshots/login.PNG)

![Dashboard](assets/images/screenshots/dashboard.PNG)

![Database](assets/images/screenshots/database.PNG)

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

**Troubleshooting:** "Unable to connect to the database … actively refused" means MySQL isn't running.

### Before you put it on a server
This is a sample and learning project, provided as-is. If you deploy it, read [SECURITY.md](SECURITY.md) first: change the default login, use `CI_ENVIRONMENT = production`, HTTPS, and a real database user with a password, and serve only `public/`.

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
- **Next:** an ASP.NET Core 10 API that shares the same database, then tests, Docker, deployments to free cloud tiers, and AI features.

Plans and decisions are public: [PRD.md](PRD.md), [docs/ROADMAP.md](docs/ROADMAP.md), [docs/adr/](docs/adr/) and [openspec/](openspec/). Ideas and help are welcome on any stage.

## License and credits
- **License:** the code written for this project is released under the [MIT License](LICENSE). You may use, change and share it, including commercially, as long as you keep the copyright notice. It comes **without warranty**.
- **Third-party work:** this project is built on other people's work, which keeps its own licence: CodeIgniter 4 (MIT), AdminLTE 2 (MIT), Bootstrap, jQuery, DataTables, Chart.js, Font Awesome (SIL OFL 1.1 / MIT) and others. The full list with licences and copyright holders is in [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md). Their names and logos are trademarks of their owners, and this project isn't affiliated with or endorsed by them.
- **Origin:** this project started in 2018 from the free "Stock Management System v2" download by [CodersFolder](https://codersfolder.com/2018/02/stock-management-system-v2-codeigniter/). That original work remains its authors'.
- **Demo data:** adapted from Chen, D. (2012), *Online Retail II*, UCI Machine Learning Repository, https://doi.org/10.24432/C5CG6D, [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). Names and addresses in the demo data are generated by Faker and are not real people.
- **Made by** [ronknight](https://github.com/ronknight) and [contributors](https://github.com/ronknight/InventorySystem/graphs/contributors), with help from AI coding tools (see [THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md)).

<!-- eraser-additional-content -->
## Diagrams
<!-- eraser-additional-files -->
<a href="/README-Inventory System Architecture-1.eraserdiagram" data-element-id="AbcPsRGDY-UhIUl_iSekL"><img src="/.eraser/m5slGlRfBf7Xmi5HwElp___3Jivg2tjMecMlrHwbIVIBR8f7U03___---diagram----183155d7d2295f14751da1849205be06-Inventory-System-Architecture.png" alt="" data-element-id="AbcPsRGDY-UhIUl_iSekL" /></a>
<a href="/README-Inventory System Process Flow-2.eraserdiagram" data-element-id="6wk2ZJlDbVDMNHFUYGpnA"><img src="/.eraser/m5slGlRfBf7Xmi5HwElp___3Jivg2tjMecMlrHwbIVIBR8f7U03___---diagram----403eabcbfe259f79a6f1d3bdc45a37fa-Inventory-System-Process-Flow.png" alt="" data-element-id="6wk2ZJlDbVDMNHFUYGpnA" /></a>
<!-- end-eraser-additional-files -->
<!-- end-eraser-additional-content -->
<!--- Eraser file: https://app.eraser.io/workspace/m5slGlRfBf7Xmi5HwElp --->
