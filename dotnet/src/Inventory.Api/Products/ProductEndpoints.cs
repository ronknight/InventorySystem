using Inventory.Core.Data;
using Inventory.Core.Users;
using Microsoft.AspNetCore.Http.HttpResults;
using Microsoft.EntityFrameworkCore;

namespace Inventory.Api.Products;

public static class ProductEndpoints
{
    public static void MapProducts(this IEndpointRouteBuilder app)
    {
        var products = app.MapGroup("/api/products").WithTags("Products");

        products.MapGet("/", List).RequireAuthorization(Permissions.ViewProduct).WithSummary("List products, by name").ProducesValidationProblem();
        products.MapGet("/{id:int}", Get).RequireAuthorization(Permissions.ViewProduct).WithSummary("Get one product");
    }

    private static async Task<Ok<PagedResult<ProductDto>>> List([AsParameters] ProductQuery query, StockDbContext db, CancellationToken ct)
    {
        var products = db.Products.AsNoTracking();

        if (!string.IsNullOrWhiteSpace(query.Search))
        {
            var search = query.Search.Trim();
            products = products.Where(p => p.Name.Contains(search) || p.Sku.Contains(search));
        }

        if (query.StoreId is { } storeId)
        {
            products = products.Where(p => p.StoreId == storeId);
        }

        if (query.BrandId is { } brandId)
        {
            // brand_id is a JSON array of text ids, e.g. ["4","12"]; with the quotes, 4 can't match 14.
            var quoted = $"\"{brandId}\"";
            products = products.Where(p => p.BrandIds.Contains(quoted));
        }

        if (query.Available is { } available)
        {
            products = products.Where(p => p.Available == available);
        }

        return TypedResults.Ok(await products
            .OrderBy(p => p.Name).ThenBy(p => p.Id)
            .Select(p => new ProductDto(p.Id, p.Sku, p.Name, p.Price, p.Qty, p.Available))
            .ToPageAsync(query, ct));
    }

    private static async Task<Results<Ok<ProductDto>, NotFound>> Get(int id, StockDbContext db, CancellationToken ct)
    {
        var product = await db.Products.AsNoTracking()
            .Where(p => p.Id == id)
            .Select(p => new ProductDto(p.Id, p.Sku, p.Name, p.Price, p.Qty, p.Available))
            .FirstOrDefaultAsync(ct);

        return product is null ? TypedResults.NotFound() : TypedResults.Ok(product);
    }
}
