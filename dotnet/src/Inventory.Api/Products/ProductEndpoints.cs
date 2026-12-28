using Inventory.Api.Ai;
using Inventory.Core.Data;
using Inventory.Core.Search;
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
        products.MapGet("/search", Search).RequireAuthorization(Permissions.ViewProduct).RequireRateLimiting(AiSetup.AiLimit)
            .WithSummary("Find products by meaning, best match first").ProducesValidationProblem().ProducesProblem(StatusCodes.Status503ServiceUnavailable);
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

    private static async Task<Results<Ok<IReadOnlyList<ProductMatchDto>>, ProblemHttpResult>> Search(
        [AsParameters] ProductSearchQuery query, ProductSearch search, ILogger<ProductSearch> log, CancellationToken ct)
    {
        try
        {
            var matches = await search.FindAsync(query.Q.Trim(), query.Limit ?? 10, ct);
            return TypedResults.Ok<IReadOnlyList<ProductMatchDto>>([.. matches.Select(m => new ProductMatchDto(
                new ProductDto(m.Product.Id, m.Product.Sku, m.Product.Name, m.Product.Price, m.Product.Qty, m.Product.Available),
                MathF.Round(m.Score, 3)))]);
        }
        catch (AiUnavailableException e)
        {
            // The rest of the API works without the model, so say what is missing and keep the cause in the log.
            log.LogWarning(e, "Product search is unavailable");
            return TypedResults.Problem("Search by meaning is not available right now. GET /api/products?search= still works.",
                statusCode: StatusCodes.Status503ServiceUnavailable);
        }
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
