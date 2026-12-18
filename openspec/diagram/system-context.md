# System context and containers (C4 levels 1 and 2)

The [C4 model](https://c4model.com) describes software at zoom levels. Level 1 shows the system and who uses it; level 2 shows the deployable parts inside it.

## Level 1: system context

```mermaid
flowchart TB
    admin(["👤 Administrator<br/>sets up the company, users and groups"])
    staff(["👤 Staff<br/>manages products and takes orders"])
    viewer(["👤 Viewer / owner<br/>looks at stock and reports"])
    dev(["👩‍💻 Developer or student<br/>runs it locally, contributes"])

    sys["<b>InventorySystem</b><br/>web app for products, stock,<br/>orders, invoices and sales reports"]

    printer["🖨️ Printer / PDF<br/>(browser print dialog)"]
    excel["📊 Excel or any spreadsheet<br/>(CSV export)"]
    uci["📦 UCI Online Retail II<br/>open dataset (demo data)"]

    admin --> sys
    staff --> sys
    viewer --> sys
    dev -->|"php spark serve,<br/>php spark db:seed DemoSeeder"| sys
    sys -->|"invoices, reports"| printer
    sys -->|"paid-sales-YYYY.csv"| excel
    uci -.->|"one-off extract, committed CSVs"| sys
```

## Level 2: containers

```mermaid
flowchart TB
    user(["👤 User"])

    subgraph app["InventorySystem"]
        browser["Web browser<br/><i>AdminLTE 2, jQuery, DataTables, Chart.js</i><br/>pages, modals, AJAX"]
        web["PHP web app<br/><i>CodeIgniter 4.7 on PHP 8.2+</i><br/>routes, filters, controllers, models"]
        db[("Database<br/><i>MySQL 8 / MariaDB 10.4+</i><br/>`stock`: 12 tables")]
        files[["File storage<br/><i>assets/images/product_image</i><br/>product images"]]
        sess[["Sessions and cache<br/><i>writable/</i><br/>session files, login throttle"]]
        cli["Command line<br/><i>php spark</i><br/>serve, db:seed DemoSeeder"]
    end

    user --> browser
    browser -->|"HTTPS: HTML pages, JSON (AJAX), CSV"| web
    web -->|"SQL over MySQLi"| db
    web -->|"move uploaded file"| files
    web -->|"read/write"| sess
    cli -->|"seed demo data"| db
```
