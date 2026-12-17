<p><a target="_blank" href="https://app.eraser.io/workspace/m5slGlRfBf7Xmi5HwElp" id="edit-in-eraser-github-link"><img alt="Edit in Eraser" src="https://firebasestorage.googleapis.com/v0/b/second-petal-295822.appspot.com/o/images%2Fgithub%2FOpen%20in%20Eraser.svg?alt=media&amp;token=968381c8-a7e7-472a-8ed6-4a6626da5501"></a></p>


<h1 align="center"><a href="https://github.com/ronknight/InventorySystem">Inventory System</a></h1>
<h4 align="center">Create an Inventory System using CodeIgniter, MySQL & PHP</h4>

<p align="center">
<a href="https://twitter.com/PinoyITSolution"><img src="https://img.shields.io/twitter/follow/PinoyITSolution?style=social"></a>
<a href="https://github.com/ronknight?tab=followers"><img src="https://img.shields.io/github/followers/ronknight?style=social"></a>
<a href="https://github.com/ronknight/ronknight/stargazers"><img src="https://img.shields.io/github/stars/BEPb/BEPb.svg?logo=github"></a>
<a href="https://github.com/ronknight/ronknight/network/members"><img src="https://img.shields.io/github/forks/BEPb/BEPb.svg?color=blue&logo=github"></a>
  <a href="https://youtube.com/@PinoyITSolution"><img src="https://img.shields.io/youtube/channel/subscribers/UCeoETAlg3skyMcQPqr97omg"></a>
<a href="https://github.com/ronknight/InventorySystem/issues"><img src="https://img.shields.io/badge/contributions-welcome-brightgreen.svg?style=flat"></a>
<a href="https://github.com/ronknight/InventorySystem/blob/master/LICENSE"><img src="https://img.shields.io/badge/License-MIT-yellow.svg"></a>
<a href="https://github.com/ronknight"><img src="https://img.shields.io/badge/Made%20with%20%F0%9F%A4%8D%20by%20-%20Ronknight%20-%20red"></a>
</p>

<p align="center">
  <a href="#screenshots">Screenshots</a> •
  <a href="#features">Features</a> •
  <a href="#credential">Credential</a> •
  <a href="#requirements">Requirements</a> •
  <a href="#installation">Installation</a> •
  <a href="#resources">Resources</a> •
  <a href="#diagrams">Diagrams</a> •
</p>

---

# Modernization plan (2026–2027)
This app is being upgraded to CodeIgniter 4 and rebuilt in ASP.NET Core, in small hands-on stages, with deployments to Azure, Google Cloud and AWS free tiers and AI features. Start with [PRD.md](PRD.md) and [docs/ROADMAP.md](docs/ROADMAP.md). Decisions are in [docs/adr/](docs/adr/), specs and diagrams in [openspec/](openspec/).

---

# Screenshots
![Login Page](https://github.com/ronknight/InventorySystem/blob/master/assets/images/screenshots/login.PNG "")

![Dashboard](https://github.com/ronknight/InventorySystem/blob/master/assets/images/screenshots/dashboard.PNG "")

![Database](https://github.com/ronknight/InventorySystem/blob/master/assets/images/screenshots/database.PNG "")

# Features
1. Manage Users
- Add new user detail
- View, Update, and remove user information
1. Manage Groups
- Add new group information
- View, Update, and remove group information
1. Manage Brands
- Add new brand data
- View, Update, and remove brand information
1. Manage Category
- Add new category information
- View, Update, and remove category information
1. Manage Stores
- Add new store information
- View, Update, and remove stores information
1. Manage Attributes
- Add new attribute information
- View, Update, and remove attributes information
1. Manage Products
- Add new product information
- View, Update, and remove products information
1. Manage Orders
- Add new order information
- View, Update, and remove orders information
1. Reports
- View total amount of sales represented on the graphical chart based on yearly.
1. Company
- Update the company information
- That includes company name, address, phone, message, vat charge, service charge and more..
1. Profile
- View the logged in user information
1. Setting
- View, and Update logged in user information

# Credential
email: [﻿admin@admin.com](mailto:admin@admin.com)
password: password

Change this password right after your first login (Setting page). Anyone who has read this README knows the default.

database name: stock

# Requirements
PHP 7.4 or newer is required (PHP 8.x recommended).

```
It should work on 5.3.7 as well, but we strongly advise you NOT to run
such old versions of PHP, because of potential security and performance
issues, as well as missing features.
```
Application Server

```
You can choose to install any of the following Application Server: LAMP, MAMP, XAMMP.
```
# Installation
1. Clone or download files. Add them to your Root folder if you are using XAMMP the location is "C:\xampp\htdocs\InventorySystem".
2. Open PhpMyAdmin from your local Application Server.
3. Create new database and name it as "stock"
4. Import stock.sql to your stock database.
5. Turn On Apache and MySQL on your Application Server Control Panel.
6. Your system show be found on [﻿http://localhost/InventorySystem/](http://localhost/InventorySystem/) 

# Run the CodeIgniter 4 version (Windows)
The CI4 app lives in `app/` with `public/` as the web root. These steps match the setup used during the port.

1. **PHP 8.2+ and Composer.** `winget install PHP.PHP.8.4`, then in `php.ini` enable `intl`, `mbstring`, `mysqli`, `fileinfo`, `openssl`, `curl` and `zip`. Install Composer from https://getcomposer.org. Check with `php -v` and `php -m`.
2. **MySQL.** Start MySQL from the XAMPP Control Panel. Create the `stock` database in phpMyAdmin and import `stock.sql`.
3. **Install.** In the repo folder: `composer install`, then `copy env .env` and set:
   ```
   CI_ENVIRONMENT = development
   app.baseURL = 'http://localhost:8080/'
   database.default.hostname = localhost
   database.default.database = stock
   database.default.username = root
   database.default.password =
   database.default.DBDriver = MySQLi
   ```
4. **Assets.** `public/assets` must point at the root `assets/` folder. In PowerShell: `New-Item -ItemType Junction -Path public\assets -Target assets`.
5. **Run.** `php spark serve`, then open http://localhost:8080 and sign in with the credential above.
6. **Demo data (optional).** `php spark db:seed DemoSeeder` loads 500 products and 2,000 orders from 2011 into an empty database. It stops without changing anything if you already have products or orders. See [docs/DEMO_DATA.md](docs/DEMO_DATA.md).

"Unable to connect to the database ... actively refused" means MySQL isn't running.

Demo data: product and transaction data adapted from Chen, D. (2012). *Online Retail II*. UCI Machine Learning Repository. https://doi.org/10.24432/C5CG6D. CC BY 4.0.

# Security settings for a real server
The app reads these server environment variables (set them in Apache with `SetEnv`, or in your hosting panel). Without them it falls back to the local XAMPP defaults.

| Variable | What it is |
|---|---|
| `CI_ENV` | Leave unset (or `production`) on a live server. Set `development` locally to see PHP errors. |
| `CI_BASE_URL` | Full site URL, e.g. `https://inventory.example.com/` |
| `CI_ENCRYPTION_KEY` | A random 32+ character secret |
| `DB_HOSTNAME`, `DB_USERNAME`, `DB_PASSWORD`, `DB_DATABASE` | Database connection. Don't use `root` with an empty password on a live server. |

Run the site over HTTPS; the session cookie is then marked Secure automatically.

# Resources
Original Sourcecode from CodeFolder - [﻿https://codersfolder.com/2018/02/stock-management-system-v2-codeigniter/](https://codersfolder.com/2018/02/stock-management-system-v2-codeigniter/)
CodeIgniter - Web Framework
AdminLTE - Theme

<!-- eraser-additional-content -->
## Diagrams
<!-- eraser-additional-files -->
<a href="/README-Inventory System Architecture-1.eraserdiagram" data-element-id="AbcPsRGDY-UhIUl_iSekL"><img src="/.eraser/m5slGlRfBf7Xmi5HwElp___3Jivg2tjMecMlrHwbIVIBR8f7U03___---diagram----183155d7d2295f14751da1849205be06-Inventory-System-Architecture.png" alt="" data-element-id="AbcPsRGDY-UhIUl_iSekL" /></a>
<a href="/README-Inventory System Process Flow-2.eraserdiagram" data-element-id="6wk2ZJlDbVDMNHFUYGpnA"><img src="/.eraser/m5slGlRfBf7Xmi5HwElp___3Jivg2tjMecMlrHwbIVIBR8f7U03___---diagram----403eabcbfe259f79a6f1d3bdc45a37fa-Inventory-System-Process-Flow.png" alt="" data-element-id="6wk2ZJlDbVDMNHFUYGpnA" /></a>
<!-- end-eraser-additional-files -->
<!-- end-eraser-additional-content -->
<!--- Eraser file: https://app.eraser.io/workspace/m5slGlRfBf7Xmi5HwElp --->
