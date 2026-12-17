# Demo data from free, openly licensed datasets

**Goal:** a realistic demo database (thousands of products, real-looking orders and returns) that is safe to put in a public repo and on the free cloud databases.

## Sources (licenses checked 2026-12-16)

| Source | What we take | License | Fit for a public repo? |
|---|---|---|---|
| **[UCI Online Retail II](https://archive.ics.uci.edu/dataset/502/online+retail+ii)** (Chen, 2012) | Products (StockCode → SKU, Description → name, UnitPrice → price), invoices → orders and lines, cancelled invoices (`C…`) → returns, Country | **CC BY 4.0**: reuse and adapt for any purpose with credit | **Yes**, with the attribution below. **Primary source.** |
| **[Faker](https://fakerphp.org/)** (ships with CodeIgniter 4 for seeding; Faker is the .NET equivalent) | Users, customer names and addresses, suppliers, store/warehouse names | MIT (the generated data is ours) | **Yes** |
| **[Open Food Facts](https://world.openfoodfacts.org/data)** | Real barcodes (EAN-13), brands, categories for a grocery demo | **ODbL** (database), DbCL (contents), CC BY-SA (images) | Yes, but **share-alike**: any adapted subset we publish must also be ODbL. Keep it in its own file with its own notice. **Optional, after Jan 13** (barcode stage) |

**Not used:** Kaggle datasets with unclear or "unknown" licenses, scraped store catalogs, anything with real personal data. Online Retail II's `CustomerID` is an anonymous number; we replace it with Faker names anyway.

## What the importer builds (into the existing `stock` schema)

| Table | From | Rule |
|---|---|---|
| `products` | Online Retail II distinct `StockCode` | Take the **top 500 SKUs by sales** to keep it small; latest `UnitPrice` as price; random starting `qty` 0–500 (a few under 10 to show "Low !") |
| `brands` | Generated | 20 made-up brands (Faker `Company.CompanyName()`), assigned round-robin |
| `categories` | Keyword rules on `Description` | e.g. `MUG\|CUP` → Kitchen, `BAG` → Bags, `CANDLE\|LIGHT` → Home & Lighting, `CARD\|WRAP` → Stationery, else General |
| `stores` | Generated | 3 stores; later the locations in the ledger stage |
| `orders`, `orders_item` | Online Retail II invoices for **one year (2011)**, up to **2,000 invoices** | Date → `date_time`; lines priced from the file; totals recomputed with company VAT/service rates; `paid_status` 1 for most, 2 for the last month |
| returns | Invoices starting with `C` | Kept aside for the returns feature (after Jan 13) |
| `users`, `user_group` | Faker | admin (group 1) plus a "staff" and a "viewer" user with fewer permissions, for testing policies. Demo passwords are documented and never used anywhere real |

Determinism: Faker is seeded (`$faker->seed(2026)`), so every run produces the same data, which makes tests repeatable.

## Where it lives
- `data/raw/`: **not committed**. You download `online_retail_II.xlsx` (43.5 MB) yourself.
- `app/Database/Seeds/data/`: the small CSV subset (a few MB), **committed**, with a `NOTICE.md` holding the attribution.

## Attribution (goes in `app/Database/Seeds/data/NOTICE.md` and the README)
> Product and transaction data adapted from Chen, D. (2012). *Online Retail II* [Dataset]. UCI Machine Learning Repository. https://doi.org/10.24432/C5CG6D. Licensed under CC BY 4.0. Changes: subset of 500 products and 2,000 invoices from 2011, categories derived from descriptions, customer and user names replaced with generated data.

## The stage (Stage 02, in the CodeIgniter 4 app)
You write a CI4 **seeder** (`php spark db:seed DemoSeeder`): read a CSV subset of Online Retail II, map it to the `stock` tables, and fill users, brands and stores with Faker (built into CI4) using a fixed seed. Because the .NET API and every cloud stage use the same `stock` database, this one seeder feeds everything.

Where the files go in the PHP app: `app/Database/Seeds/DemoSeeder.php`, `app/Database/Seeds/data/*.csv` (committed, with `NOTICE.md`). Converting the 43.5 MB xlsx to the small CSV subset is a one-off step: open it in Excel/Numbers and filter, or ask for a short script.
