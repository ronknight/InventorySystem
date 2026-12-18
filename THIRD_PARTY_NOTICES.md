# Third-party notices and credits

InventorySystem is maintained by [ronknight](https://github.com/ronknight) and [contributors](https://github.com/ronknight/InventorySystem/graphs/contributors). It is built on, and includes, work by other people. This file credits that work. The [MIT License](LICENSE) in this repository covers only the code written for this project. It does not cover the CodersFolder material listed under [Where the app came from](#where-the-app-came-from), and it does not replace the licences of the third-party work listed below: each one keeps its own licence and copyright. The licence files ship next to the code in `assets/` and `vendor/`.

Names such as CodeIgniter, AdminLTE, Bootstrap, jQuery and Font Awesome are trademarks or names of their owners. This project is not affiliated with or endorsed by them.

## Where the app came from
This project started in 2018 from **"Online Inventory Management Software – V2 – PHP" (Stock Management System v2)**, published as a free download by [CodersFolder](https://codersfolder.com/2018/02/stock-management-system-v2-codeigniter/). The original page offers the software for free download but states no open-source licence, and that work remains its authors'. **It is not covered by this repository's MIT License.**

What is still CodersFolder material (compared with the 2018 import, commit `79bd1da`):

| Path | State in v2.0 |
|---|---|
| `stock.sql` (schema and sample rows, including the default `admin@admin.com` login and the "ABC Inc." company) | Unchanged since 2018 |
| `app/Views/` except `app/Views/errors/` (CodeIgniter's) | Ported to CodeIgniter 4 with small changes; most lines are the same as the original views. `orders/invoice.php` and `groups/_permissions.php` are new but reuse markup from the original. |
| `app/Controllers/` and `app/Models/` (the `Model_*` classes) | Rewritten for CodeIgniter 4, but with the original's class names, actions, routes and permission keys |

The parts in this table will be replaced with code written for this project. Already written for this project, and MIT: the security fixes, the filters (`app/Filters/`), the order-total, stock and permission checks, the invoice and report export, the demo data seeder, the tests, and the docs. If you are the original author and want the credit or terms changed, please [open an issue](https://github.com/ronknight/InventorySystem/issues).

## Framework and PHP packages (installed by Composer into `vendor/`)
| Package | Licence | Copyright |
|---|---|---|
| [CodeIgniter 4](https://codeigniter.com) (`codeigniter4/framework`) | MIT | British Columbia Institute of Technology and the CodeIgniter Foundation |
| `laminas/laminas-escaper` | BSD-3-Clause | Laminas Project a Series of LF Projects, LLC |
| `psr/log` | MIT | PHP Framework Interoperability Group |
| Dev only: [Faker](https://fakerphp.org) (`fakerphp/faker`) | MIT | François Zaninotto and contributors |
| Dev only: PHPUnit and its `sebastian/*`, `phar-io/*` packages, `mikey179/vfsstream`, `nikic/php-parser`, `myclabs/deep-copy`, `psr/container` | BSD-3-Clause or MIT | their authors; see `composer.lock` |

## User interface (bundled in `assets/`)
| Library | Version | Licence | Copyright |
|---|---|---|---|
| [AdminLTE 2](https://adminlte.io) (`assets/dist`) | 2.4.0 | MIT | Almsaeed Studio |
| Bootstrap | 3.4.1 | MIT | Twitter, Inc. and The Bootstrap Authors |
| jQuery | 3.7.1 | MIT | OpenJS Foundation and contributors |
| jQuery UI | 1.13.3 | MIT | OpenJS Foundation and contributors |
| Font Awesome | 4.7.0 | Font: SIL OFL 1.1; CSS: MIT | Dave Gandy |
| Ionicons | 2.0.0 | MIT | Drifty (Ionic) |
| DataTables (+ Bootstrap integration) | 1.13.11 | MIT | SpryMedia Ltd |
| Chart.js | 1.0.2 | MIT | Nick Downie |
| Select2 | 4.0.13 | MIT | Kevin Brown, Igor Vaynberg and contributors |
| Moment.js | 2.30.1 | MIT | JS Foundation and contributors |
| Morris.js | 0.5.0 | BSD-2-Clause | Olly Smith |
| Raphaël / eve | 2.x / 0.5.0 | MIT | Dmitry Baranovskiy |
| Flot | 0.8.3 | MIT | IOLA and Ole Laursen |
| bootstrap-datepicker | 1.7.1 | Apache-2.0 | Stefan Petre, Andrew Rowls and contributors |
| bootstrap-daterangepicker | 2.1.25 | MIT | Dan Grossman |
| bootstrap-colorpicker | 2.x | Apache-2.0 | Stefan Petre, Javier Aguilar |
| bootstrap-slider | 2.0.0 | Apache-2.0 | Stefan Petre, Kyle Kemp and contributors |
| bootstrap-timepicker | 0.5.2 | MIT | Joris de Wit and contributors |
| bootstrap3-wysihtml5 (includes wysihtml5) | – | MIT | XING AG (wysihtml5); James Hollingworth and contributors |
| bootstrap-fileinput (Krajee) | – | BSD-3-Clause | Kartik Visweswaran, Krajee.com |
| iCheck | 1.x | MIT | Damir Sultanov |
| Inputmask | 3.3.8 | MIT | Robin Herbots |
| FullCalendar | – | MIT | Adam Shaw |
| ion.rangeSlider | 2.2.0 | MIT | Denis Ineshin |
| jQuery Knob | 1.2.13 | MIT | Anthony Terrien |
| jQuery slimScroll | 1.3.8 | MIT | Piotr Rochala |
| jQuery Sparkline | 2.1.3 | BSD-3-Clause | Splunk Inc. |
| FastClick | – | MIT | FT Labs (The Financial Times) |
| PACE | 1.0.2 | MIT | HubSpot, Inc. |
| Mocha (ships inside a bower package, not loaded by the app) | 1.17.1 | MIT | TJ Holowaychuk and contributors |

jVectorMap (AGPL-3.0 or a paid commercial licence) was bundled by the original template and has been **removed**, because no page used it.

## Demo data (`app/Database/Seeds/data/`)
> Product and transaction data adapted from Chen, D. (2012). *Online Retail II* [Dataset]. UCI Machine Learning Repository. https://doi.org/10.24432/C5CG6D. Licensed under [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/).

Changes are listed in [app/Database/Seeds/data/NOTICE.md](app/Database/Seeds/data/NOTICE.md). Customer names, addresses, brands, stores and demo users are generated by Faker; they are not real people or companies. The extract script (`tools/extract_online_retail.py`) uses [openpyxl](https://openpyxl.readthedocs.io) (MIT).

## Documents
- [CODE_OF_CONDUCT.md](CODE_OF_CONDUCT.md) is adapted from the [Contributor Covenant](https://www.contributor-covenant.org) 2.0 (CC BY 4.0).
- Diagrams are written in [Mermaid](https://mermaid.js.org) (MIT); the earlier Eraser diagrams were retired in 2.0.

## Help from tools and other contributors
- Commits marked `Co-Authored-By: Claude` were written with [Claude Code](https://claude.com/claude-code) (Anthropic) under the maintainer's direction. Commits marked `copilot-swe-agent` were written with GitHub Copilot.
- Earlier contributors are listed in the git history and on the [contributors page](https://github.com/ronknight/InventorySystem/graphs/contributors).

If you find work here that isn't credited correctly, please open an issue and it will be fixed.
