## Completion Status

- [ ] Task 1: Check the data first
- [ ] Task 2: Add EF Core and the connection string
- [ ] Task 3: Map the entities by hand
- [ ] Task 4: Endpoints with DTOs
- [ ] Task 5: README, CHANGELOG, push

## Tasks

### Task 1: Check the data first
**Why**: ADR mitigation: find bad values before a converter throws on them.
**Changes**: in MySQL, find products whose `price` or `qty` isn't a number: `SELECT id, price, qty FROM products WHERE price NOT REGEXP '^[0-9]+(\\.[0-9]+)?$' OR qty NOT REGEXP '^-?[0-9]+$';`
**Check**: zero rows, or you've fixed the rows in your local copy and noted it.

### Task 2: Add EF Core and the connection string
**Changes**: `dotnet add src/Inventory.Core package MySql.EntityFrameworkCore`; in the Api project `dotnet user-secrets init` and `dotnet user-secrets set "ConnectionStrings:Stock" "server=localhost;database=stock;user=root;password=..."`. Register with `builder.Services.AddDbContext<StockDbContext>(o => o.UseMySQL(builder.Configuration.GetConnectionString("Stock")!));`
**Check**: the app starts; `git status` shows no secrets.

### Task 3: Map the entities by hand
**Files**: `Entities/Product.cs`, `Brand.cs`, `Category.cs`, `Store.cs`, `Data/StockDbContext.cs`
**Why**: scaffolding works, but writing the mapping teaches it. Run `dotnet ef dbcontext scaffold` into a scratch folder afterwards and compare.
**Changes**: `Product.Price` as `decimal` and `Qty` as `int` with `HasConversion` from the `varchar` columns; `ToTable("products")` etc.; `Product.StoreId` as `int`. Leave the JSON id columns as `string` for now.
**Check**: a quick `await db.Products.CountAsync()` in `/health` (then remove it) matches `SELECT COUNT(*) FROM products`.

### Task 4: Endpoints with DTOs
**Files**: `Products/ProductDto.cs`, `Products/ProductEndpoints.cs`
**Changes**: a `record ProductDto(int Id, string Sku, string Name, decimal Price, int Qty, bool Available)`. `GET /api/products` projects with `.Select(...)` (no entity leaves the API) and uses `AsNoTracking()` and `ToListAsync()`. `GET /api/products/{id:int}` returns `Results.NotFound()` when missing. Group them with `app.MapGroup("/api/products")`.
**Check**: both URLs work; a missing id returns 404.

### Task 5: README, CHANGELOG, push
**Changes**: README note on user secrets; CHANGELOG line; push `stage-04-net-ef-core-products`; ask for a review.

## Learn
- DbContext lifetime (scoped) and why
- Value converters
- `IQueryable` vs `IEnumerable`, projection with `Select`
- `AsNoTracking`, `async`/`await`, `CancellationToken`
- Why DTOs instead of returning entities

## Check your understanding
1. What's the N+1 problem and how does `Select` projection avoid it?
2. Why is `DbContext` registered as scoped?
3. Where do you keep connection strings locally, in CI and in the cloud?
