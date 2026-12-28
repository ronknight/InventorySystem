## Why

With the demo data, `GET /api/products` returned all 500 products at once. Lists need pages and filters, and callers need a description of the API they can generate a client from.

## What Changes

- `GET /api/products`: `page`, `pageSize` (20, at most 100), `search`, `storeId`, `brandId`, `available`.
- `GET /api/orders` (new): `page`, `pageSize`, `search`, `paid`; newest first.
- Lists answer `{ items, page, pageSize, total }`.
- `/openapi/v1.json`, in development only.

## Design

- **Filters build one `IQueryable`**, so MySQL does the filtering and only one page of rows leaves the database.
- **Always a unique last sort key** (`id`). Without it, a row can appear on two pages.
- **No sorting or comparing on price or stock.** Those columns are text in the schema, so MySQL would put 9 after 10.
- **Query records use properties, not constructor parameters.** The OpenAPI generator in ASP.NET Core 10.0.16 throws on validation attributes on the latter.

## Known limit

`orders_item` has no index on `order_id` and the schema doesn't change in this plan, so counting lines makes a full page of 100 orders take about 0.2 s with the demo data (2,000 orders).
