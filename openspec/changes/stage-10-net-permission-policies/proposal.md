## Why

Signing in says who someone is. The PHP app also limits what each group may do, and the API must apply the same limits.

## What Changes

- Read the user's permission keys from their group on every request.
- One policy per key; every endpoint except the login and `/health` names the key it needs.

| Endpoint | Key |
|---|---|
| `GET /api/brands`, `GET /api/brands/{id}` | `viewBrand` |
| `POST` / `PUT` / `DELETE` on brands | `createBrand` / `updateBrand` / `deleteBrand` |
| `GET /api/products`, `GET /api/products/{id}` | `viewProduct` |
| `GET /api/orders`, `GET /api/orders/{id}` | `viewOrder` |
| `POST /api/orders` / `PUT /api/orders/{id}` | `createOrder` / `updateOrder` |

Design: ADR `20261227-read-php-permissions-in-dotnet.md`.

## Non-goals

- Managing users and groups through the API.
