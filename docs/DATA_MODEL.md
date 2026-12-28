# Data model

Source: [`stock.sql`](../stock.sql), MySQL, database `stock`. Part A changes nothing here.

| Table | Purpose | Notes |
|---|---|---|
| `users` | Login accounts | `password` is a `password_hash` hash; `gender` 1/2 |
| `groups` | Permission groups | `permission` is a PHP-serialized array of permission keys. **`groups` is a reserved word in MySQL 8.0.2+; always quote it.** Group 1 = administrators |
| `user_group` | User → group (one group per user) | |
| `company` | Single row (id 1) | VAT and service charge rates are percentages stored as text |
| `brands`, `categories`, `stores` | Lookup lists | `active` 1/2 |
| `attributes`, `attribute_value` | e.g. Size → S, M, L | `attribute_value.attribute_parent_id` → `attributes.id` |
| `products` | Stock items | `brand_id`, `category_id`, `attribute_value_id` are **JSON arrays in text columns**; `store_id` is a plain id; `availability` 1/2 |
| `orders` | Order header | `date_time` is a Unix timestamp in text; money columns are text; `paid_status` 1 = paid, 2 = unpaid |
| `orders_item` | Order lines | `rate` is the price at the time of sale |

## Quirks to plan for
- **No foreign keys** and many numbers stored as `varchar`. Keep this in Part A. In Part B, EF Core maps them with value conversions (see ADR `20261216-dotnet-shares-the-existing-mysql-schema.md`).
- **JSON-in-text** for product brand, category and attributes. Part B reads them with a converter. A later normalization would be a separate, ADR-backed change.
- **PHP-serialized permissions.** C# can't read `serialize()` output natively. Part B reads them with a small parser and never writes them (ADR `20261227-read-php-permissions-in-dotnet.md`).

See [diagram: ER](../openspec/diagram/data-model.md).
