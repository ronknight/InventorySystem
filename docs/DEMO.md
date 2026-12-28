# Demo walkthrough (about 15 minutes)

For showing the project to someone. It needs Docker, `curl` and [`jq`](https://jqlang.org) (part of macOS 15 and later).

## 1. The idea (2 minutes)
A PHP inventory app, moved to CodeIgniter 4, and a new ASP.NET Core API on **the same database**, so both can run during the move. Show the [target architecture](../openspec/diagram/architecture.md).

## 2. Start it (1 minute; the first build takes longer)
```bash
cd dotnet
[ -e .env ] || for name in DB_PASSWORD DB_ROOT_PASSWORD JWT_KEY; do echo "$name=$(openssl rand -hex 32)"; done > .env
docker compose up --build --wait
curl -s localhost:8081/health
```

## 3. Live run (5 minutes)
```bash
api=localhost:8081/api
json='Content-Type: application/json'

# No token: 401
curl -s $api/orders | jq

# Sign in with the PHP app's user; the password hash was made by PHP
token=$(curl -s $api/auth/login -H "$json" -d '{"email":"admin@admin.com","password":"password"}' | jq -r .accessToken)
auth="Authorization: Bearer $token"

# A bad request names the field
curl -s $api/brands -H "$auth" -H "$json" -d '{"name":"","active":true}' | jq .errors

# A product with 5 in stock (the API can't create products yet, so straight into the database)
docker compose exec -T db sh -c 'mysql -uinventory -p"$MYSQL_PASSWORD" stock 2>/dev/null' <<'SQL'
INSERT INTO products (name, sku, price, qty, image, description, brand_id, category_id, store_id, availability)
VALUES ('Demo mug', 'DEMO-MUG', '12.00', '5', '', '', '["4"]', '["4"]', 1, 1);
SQL
mug=$(curl -s "$api/products?search=DEMO-MUG" -H "$auth" | jq '.items[0].id')

# Order 3, sending a false price: it is ignored, and the totals add 13% service and 10% VAT
curl -s $api/orders -H "$auth" -H "$json" -d "{\"customerName\":\"Ana\",\"items\":[{\"productId\":$mug,\"qty\":3,\"rate\":0.01}]}" | jq

# Order 3 more: 409, only 2 left, and nothing is saved
curl -s $api/orders -H "$auth" -H "$json" -d "{\"items\":[{\"productId\":$mug,\"qty\":3}]}" | jq
curl -s $api/products/$mug -H "$auth" | jq .qty
```

## 4. The decisions (5 minutes)
| Question | Short answer | ADR |
|---|---|---|
| Why keep the old schema? | Both apps run on the same rows, with no migration first | [shared schema](adr/20261216-dotnet-shares-the-existing-mysql-schema.md) |
| Why an API before web pages? | Scripts, apps and AI agents can all use it | [API and MCP first](adr/20261216-api-and-mcp-before-mvc.md) |
| Why `decimal`? | PHP floats were a cent off on 74 of 2,000 orders on PHP 8.4 | [order money](adr/20261227-order-money-in-decimal.md) |
| Why JWT, and what isn't in it? | No shared sessions; permissions stay in the database, so removing one works at once | [JWT](adr/20261227-jwt-for-the-api.md) |
| Why parse PHP's format? | No migration, and damaged data grants nothing | [PHP permissions](adr/20261227-read-php-permissions-in-dotnet.md) |

Worth showing in the code: [`OrderService`](../dotnet/src/Inventory.Core/Orders/OrderService.cs) (one transaction, stock can't be oversold) and [`OrderTests`](../dotnet/tests/Inventory.Tests/Api/OrderTests.cs) (eight orders at once for three items).

## 5. What it doesn't do yet (1 minute)
- Products, users and groups are managed in the PHP app; the API can't delete orders.
- `/health` doesn't check the database, and there is no structured logging (Stage 11).
- It isn't deployed anywhere (Stages 14–16).

## Clean up
`docker compose down` stops it and keeps the data. `docker compose down --volumes` also deletes this demo database.
