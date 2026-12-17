## Why

The API needs to read the existing `stock` database. Mapping EF Core onto a real, imperfect schema (numbers in text columns, JSON ids, a reserved table name) is a common real-world problem worth learning well.

## What Changes

- Add EF Core with the MySQL provider to `Inventory.Core`.
- A `StockDbContext` with `Product`, `Brand`, `Category` and `Store` entities mapped to the existing tables.
- Value converters for text-stored numbers.
- `GET /api/products` and `GET /api/products/{id}` returning DTOs, async all the way.
- Connection string from configuration (user secrets locally), never committed.

## Capabilities

### New Capabilities
- `products-read-api`: list and get products from the existing database

### Modified Capabilities
- `dotnet-skeleton`: `Program.cs` registers the DbContext

## Non-goals

- Writes (Stage 05), paging (Stage 08), auth (Stages 09–10).
- Schema changes or migrations (none until the stock ledger, after Jan 13).

## Impact

- **New files**: `src/Inventory.Core/Data/StockDbContext.cs`, `src/Inventory.Core/Entities/*.cs`, `src/Inventory.Api/Products/ProductEndpoints.cs`, `src/Inventory.Api/Products/ProductDto.cs`
- **Modified files**: `Program.cs`, `.csproj` package references, `README.md`, `CHANGELOG.md`
- **New dependencies**: `MySql.EntityFrameworkCore` 10.x (see ADR `20261216-dotnet-shares-the-existing-mysql-schema.md` for why not Pomelo)
