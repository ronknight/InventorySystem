# Workflows and lifecycles

Business workflows (who does what, in which order), state diagrams (the life of an order and of a product's stock), and the developer and contributor workflows.

## Sales workflow: from product to report (swimlanes)

```mermaid
flowchart LR
    subgraph Admin["Administrator"]
        A1["Set company:<br/>currency, VAT, service charge"] --> A2["Create groups<br/>and tick permissions"] --> A3["Create users<br/>and assign groups"]
    end
    subgraph Staff["Staff"]
        S1["Add brands, categories,<br/>stores, attributes"] --> S2["Add products<br/>price, stock, image"] --> S3["Create order<br/>customer + lines"] --> S4["Print invoice"] --> S5["Customer pays:<br/>mark order Paid"]
    end
    subgraph System["InventorySystem"]
        Y1["Check stock<br/>and take it out"] --> Y2["Compute totals<br/>VAT, service, discount"]
        Y3["Count paid orders<br/>per month"]
    end
    subgraph Owner["Owner / viewer"]
        O1["Open Reports,<br/>pick a year"] --> O2["Print or<br/>download CSV"]
    end
    A3 --> S1
    S3 --> Y1 --> Y2 --> S4
    S5 --> Y3 --> O1
```

## Order lifecycle (state diagram)

```mermaid
stateDiagram-v2
    [*] --> Unpaid: create order<br/>(stock taken out)
    Unpaid --> Unpaid: edit lines<br/>(old qty back, new qty out)
    Unpaid --> Paid: edit, Paid status
    Paid --> Unpaid: edit, Unpaid status
    Paid --> Paid: edit customer details
    Unpaid --> [*]: delete<br/>(stock given back)
    Paid --> [*]: delete<br/>(stock given back)
    note right of Unpaid
        paid_status = 2.
        Counted in reports only once Paid.
    end note
    note right of Paid
        paid_status = 1.
        Counted in Reports by month.
    end note
```

## Product stock states

```mermaid
stateDiagram-v2
    [*] --> InStock: create with qty ≥ 11
    [*] --> Low: create with qty 1–10 ("Low !")
    [*] --> OutOfStock: create with qty 0 ("Out of stock !")
    InStock --> Low: orders take stock
    Low --> OutOfStock: orders take the rest
    OutOfStock --> InStock: edit qty / order deleted
    Low --> InStock: edit qty / order deleted
    state Availability {
        Active --> Inactive: edit availability
        Inactive --> Active: edit availability
    }
    note right of OutOfStock
        An order can never take more than is left:
        "Not enough stock for …".
        Inactive products can't go on new orders.
    end note
```

## Permission check for every request

```mermaid
flowchart TD
    R["Request, e.g. POST /orders/create"] --> C{"CSRF token valid?<br/>(POST only)"}
    C -->|no| E1["403 error"]
    C -->|yes| A{"Signed in?<br/>(auth filter)"}
    A -->|no| L["Redirect to /auth/login"]
    A -->|yes| P{"Group has the route's key?<br/>e.g. createOrder"}
    P -->|"no, page"| D["Redirect to /dashboard"]
    P -->|"no, AJAX"| J["403 JSON"]
    P -->|yes| G{"Changing users or groups?"}
    G -->|no| OK["Run the controller"]
    G -->|yes| H{"Only rights the editor<br/>holds? Not their own group?"}
    H -->|yes| OK
    H -->|no| F["Refused with a message"]
```

## First run (replaces the old setup flowchart)

```mermaid
flowchart TD
    S([Start]) --> I["Install PHP 8.2+, Composer,<br/>MySQL or XAMPP"]
    I --> G["git clone the repo"]
    G --> DB["Create database `stock`,<br/>import stock.sql"]
    DB --> C["composer install,<br/>copy env to .env"]
    C --> L["Link public/assets to assets/"]
    L --> R["php spark serve"]
    R --> Q{"Want sample data?"}
    Q -->|yes| D["php spark db:seed DemoSeeder"] --> O
    Q -->|no| O["Open http://localhost:8080<br/>admin@admin.com / password"]
    O --> P["Change the admin password<br/>(Setting page)"] --> E([Explore])
```

## First-time user journey (student)

```mermaid
journey
    title A student's first hour with InventorySystem
    section Set up
      Clone and install: 4: Student
      Import stock.sql: 3: Student
      Load demo data: 5: Student
    section Explore
      Sign in and see the dashboard: 5: Student
      Browse 500 products: 5: Student
      Create an order and print the invoice: 5: Student
      Look at the 2011 sales chart: 5: Student
    section Learn
      Read a route, controller and model: 4: Student
      Read the ADRs and diagrams: 4: Student
      Pick a good first issue: 5: Student
```

## Contributor workflow

```mermaid
flowchart LR
    I["Pick or open<br/>an issue"] --> F["Fork, then branch<br/>from master"]
    F --> C["Code + update docs,<br/>diagrams, CHANGELOG"]
    C --> T["Test: vendor/bin/phpunit<br/>(add a test),<br/>click through"]
    T --> PR["Open a pull request<br/>'Fixes #123'"]
    PR --> CI{"Tests (Actions),<br/>CodeQL and review"}
    CI -->|changes asked| C
    CI -->|approved| M["Merge to master"] --> Rel["Next release<br/>credits you"]
```
