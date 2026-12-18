# Data flow diagrams (DFD)

A data flow diagram shows where data comes from, which process changes it, and where it is stored. Notation: rounded boxes are **external entities**, rectangles are **processes**, cylinders are **data stores** (named after the tables in `stock.sql`).

## Level 0: context

```mermaid
flowchart LR
    U(["Users<br/>admin, staff, viewer"])
    P0["<b>0</b><br/>InventorySystem"]
    C(["Customers<br/>(names on orders)"])
    X(["Spreadsheet / printer"])

    U -->|"sign-in, products, orders,<br/>settings, permissions"| P0
    P0 -->|"pages, stock levels,<br/>invoices, reports"| U
    C -.->|"name, address, phone<br/>(typed by staff)"| P0
    P0 -->|"CSV report, printed invoice"| X
```

## Level 1: main processes

```mermaid
flowchart TB
    U(["User"])
    X(["Spreadsheet / printer"])

    P1["<b>1</b> Sign in and<br/>check permissions"]
    P2["<b>2</b> Manage catalog<br/>brands, categories, stores,<br/>attributes, products"]
    P3["<b>3</b> Take and edit orders"]
    P4["<b>4</b> Report sales"]
    P5["<b>5</b> Administer users,<br/>groups and company"]

    D1[("D1 users + user_group")]
    D2[("D2 groups<br/>(permission keys)")]
    D3[("D3 products, brands,<br/>categories, stores,<br/>attributes")]
    D4[("D4 orders + orders_item")]
    D5[("D5 company<br/>(VAT, service charge, currency)")]
    F1[["F1 product images"]]

    U -->|"email, password"| P1
    D1 -->|"password hash"| P1
    D2 -->|"permission keys"| P1
    P1 -->|"session: id, logged_in"| U

    U -->|"product details, image"| P2
    P2 --> D3
    P2 --> F1

    U -->|"customer, product ids, qty, discount"| P3
    D3 -->|"price, stock, availability"| P3
    D5 -->|"VAT and service rates"| P3
    P3 -->|"order, lines, totals"| D4
    P3 -->|"stock − qty (only if enough)"| D3
    P3 -->|"invoice"| X

    D4 -->|"paid orders: date, gross"| P4
    P4 -->|"chart, table"| U
    P4 -->|"paid-sales-YYYY.csv"| X

    U -->|"users, groups, settings"| P5
    P5 -->|"only rights the editor holds"| D1
    P5 --> D2
    P5 --> D5
```

## Demo data flow

```mermaid
flowchart LR
    X["online_retail_II.xlsx<br/>(UCI, CC BY 4.0; not committed)"] -->|"tools/extract_online_retail.py"| C["app/Database/Seeds/data/*.csv<br/>(committed, NOTICE.md)"]
    F["Faker en_GB, seed 2026<br/>names, brands, stores, users"] --> S["DemoSeeder"]
    C --> S
    S -->|"only if products and orders are empty,<br/>or DEMO_SEED_RESET=true"| DB[("stock")]
```
