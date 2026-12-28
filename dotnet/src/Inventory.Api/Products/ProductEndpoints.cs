using Inventory.Core.Data;
using Microsoft.AspNetCore.Http.HttpResults;
using Microsoft.EntityFrameworkCore;

namespace Inventory.Api.Products;

public static class ProductEndpoints
{
    public static void MapProducts(this IEndpointRouteBuilder app)
    {
        var products = app.MapGroup("/api/products").WithTags("Products");

        products.MapGet("/", List);
        products.MapGet("/{id:int}", Get);
    }

    private static async Task<Ok<List<ProductDto>>> List(StockDbContext db, CancellationToken ct) =>
        TypedResults.Ok(await db.Products.AsNoTracking()
            .OrderBy(p => p.Id)
            .Select(p => new ProductDto(p.Id, p.Sku, p.Name, p.Price, p.Qty, p.Available))
            .ToListAsync(ct));

    private static async Task<Results<Ok<ProductDto>, NotFound>> Get(int id, StockDbContext db, CancellationToken ct)
    {
        var product = await db.Products.AsNoTracking()
            .Where(p => p.Id == id)
            .Select(p => new ProductDto(p.Id, p.Sku, p.Name, p.Price, p.Qty, p.Available))
            .FirstOrDefaultAsync(ct);

        return product is null ? TypedResults.NotFound() : TypedResults.Ok(product);
    }
}
