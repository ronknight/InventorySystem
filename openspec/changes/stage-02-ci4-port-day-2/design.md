## Context

Day 1 left a working CI4 app next to CI3, plus a pattern (Brands): plain model classes with the CI3 method names, explicit routes with one `permission:` filter each, and `BaseController::render()` adding `user_permission` and `company_data`. Day 2 follows the same pattern.

## Decisions

1. **The permission list lives in one place.** `Model_groups::PERMISSION_TABLE` drives the group form's checkboxes and the allow-list for posted keys. `decodePermissions()` unserializes with `allowed_classes => false`.
2. **Uploads use CI4's `UploadedFile`.** Rules `uploaded|is_image|mime_in|ext_in|max_size[1000]`, a random name, saved to `assets/images/product_image`, then `getimagesize()` must succeed.
3. **Orders trust the database, not the form.** Line rates come from `products.price` (edits keep the rate a line was sold at). The discount must be ≥ 0 and is capped at the total. Stock changes and the order rows commit together (see `openspec/diagram/order-flow.md`).
4. **The invoice is a view.** CI3 built it as a string in the controller; `orders/invoice.php` escapes every value.
5. **One route can accept several permissions.** `permission:createOrder,updateOrder` lets either form call the shared AJAX helpers.
6. **Reports sum per month in the model**, and the posted year must be one the dropdown offers.
7. **The demo seeder refuses a database that already has data** unless `DEMO_SEED_RESET=true` (ADR `docs/adr/20261217-demo-seeder-refuses-non-empty-database.md`).

## Demo data flow

```mermaid
flowchart LR
    X["online_retail_II.xlsx<br/>(data/raw, not committed)"] -->|tools/extract_online_retail.py| C["app/Database/Seeds/data/*.csv<br/>(committed, NOTICE.md)"]
    C --> S[DemoSeeder]
    F["Faker en_GB, seed 2026"] --> S
    S -->|"products and orders empty,<br/>or DEMO_SEED_RESET=true"| DB[(MySQL stock)]
    S -->|otherwise| N[stop, change nothing]
```

## Risks

- Write paths (create, edit, delete for Users, Company, Products, Orders) were only checked by reading pages; automated write tests need the owner's approval because they touch the live `stock` database. Run them against a copy, or with `zz-test-` rows that the test removes.
