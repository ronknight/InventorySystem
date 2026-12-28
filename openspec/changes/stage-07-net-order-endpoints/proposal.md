## Why

Creating and editing orders is the core of the app, and the place where a mistake costs stock or money.

## What Changes

- `OrderService` in `Inventory.Core` with `CreateAsync` and `UpdateAsync`.
- `GET /api/orders/{id}`, `POST /api/orders`, `PUT /api/orders/{id}`.

## Design

- **One transaction** covers the order, its lines and the stock. Returning before the commit rolls everything back.
- **Stock changes are one SQL statement each** (`qty = qty - n WHERE qty >= n`), so two sales of the last item can't both succeed.
- **An edit locks its order row first** (`SELECT … FOR UPDATE`). Otherwise two edits at once would both return the same old lines to stock.
- **Products are updated in id order**, so two orders with the same products can't deadlock on them.
- **Results, not exceptions,** for expected refusals. The endpoint turns them into 404, 400 (product unavailable) or 409 (not enough stock).
- **No price in the request.** It comes from `products`; lines already on the order keep their rate.

## Non-goals

- Deleting orders: use the PHP app for now.
- Idempotency keys: they need a new table, and the schema doesn't change in this plan.
