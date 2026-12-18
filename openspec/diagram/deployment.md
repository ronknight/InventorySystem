# Deployment

Where the pieces run. The cloud targets for later stages are in [architecture.md](architecture.md).

## Local development (what the README sets up)

```mermaid
flowchart TB
    subgraph pc["Your computer (Windows, macOS or Linux)"]
        br["Web browser"]
        subgraph php["PHP 8.2+"]
            spark["php spark serve<br/>localhost:8080"]
            ci["CodeIgniter 4 app<br/>app/, vendor/"]
        end
        subgraph xampp["XAMPP or a local MySQL"]
            db[("MariaDB / MySQL<br/>database `stock`")]
            tdb[("database `stock_test`<br/>reloaded from stock.sql<br/>before every test")]
        end
        fs[["Files<br/>assets/ (linked as public/assets)<br/>writable/ (sessions, logs, cache)"]]
        unit["vendor/bin/phpunit<br/>ENVIRONMENT = testing"]
    end
    br -->|"http://localhost:8080"| spark --> ci
    ci -->|"MySQLi, port 3306"| db
    ci --> fs
    unit -->|"runs the app in-process,<br/>`tests` DB group"| tdb
```

The tests never connect to `stock`: in the testing environment the app's default database
group becomes `tests`, and the test base class refuses a database whose name doesn't end in `_test`.

## A small production server (if you deploy it)

```mermaid
flowchart TB
    user(["Users"]) -->|"HTTPS 443"| web
    subgraph server["Linux server or VM"]
        web["Apache or Nginx<br/>document root = public/ only"]
        fpm["PHP-FPM 8.2+<br/>CI_ENVIRONMENT = production"]
        app["app/, vendor/<br/>(not web-readable)"]
        wr[["writable/<br/>owned by the web user"]]
        up[["assets/images/product_image<br/>no script execution"]]
    end
    subgraph data["Database server"]
        db[("MySQL 8<br/>app user with a password,<br/>not root")]
    end
    web --> fpm --> app
    app --> wr
    app --> up
    app -->|"TLS where possible"| db
```

Checklist: see [SECURITY.md](../../SECURITY.md#before-you-run-this-on-a-server).
