# Demo data notice

`products.csv`, `orders.csv`, `order_lines.csv` and `returns.csv` are adapted from:

> Chen, D. (2012). *Online Retail II* [Dataset]. UCI Machine Learning Repository. https://doi.org/10.24432/C5CG6D. Licensed under [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/).

**Changes:** a subset of the top 500 products by 2011 sales and 2,000 invoices spread over 2011 (sheet "Year 2010-2011"). Non-product codes such as postage and fees were removed, product names were title-cased, and cancelled invoices were moved to `returns.csv`. The anonymous customer numbers were dropped. `DemoSeeder` adds generated customer names, addresses, brands, stores and users (Faker, seed 2026), and derives categories from the product names.

Rebuild these files with `tools/extract_online_retail.py` (see `docs/DEMO_DATA.md`).

## Demo logins

Created by `DemoSeeder`. Use them only on demo databases.

| Username | Email | Password | Group |
|---|---|---|---|
| staff | staff@demo.invalid | staff-demo-2026 | Demo Staff: products and orders (view, create, update), view lists and reports |
| viewer | viewer@demo.invalid | viewer-demo-2026 | Demo Viewer: view only, no users or groups |
