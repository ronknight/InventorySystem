using Inventory.Core.Data;
using Inventory.Core.Entities;
using Inventory.Core.Users;
using Microsoft.AspNetCore.Http.HttpResults;
using Microsoft.EntityFrameworkCore;

namespace Inventory.Api.Brands;

public static class BrandEndpoints
{
    public static void MapBrands(this IEndpointRouteBuilder app)
    {
        var brands = app.MapGroup("/api/brands").WithTags("Brands");

        brands.MapGet("/", List).RequireAuthorization(Permissions.ViewBrand).WithSummary("List brands, by name");
        brands.MapGet("/{id:int}", Get).RequireAuthorization(Permissions.ViewBrand).WithSummary("Get one brand");
        brands.MapPost("/", Create).RequireAuthorization(Permissions.CreateBrand).WithSummary("Create a brand").ProducesValidationProblem();
        brands.MapPut("/{id:int}", Update).RequireAuthorization(Permissions.UpdateBrand).WithSummary("Replace a brand").ProducesValidationProblem();
        brands.MapDelete("/{id:int}", Delete).RequireAuthorization(Permissions.DeleteBrand).WithSummary("Delete a brand");
    }

    private static async Task<Ok<List<BrandDto>>> List(StockDbContext db, CancellationToken ct) =>
        TypedResults.Ok(await db.Brands.AsNoTracking()
            .OrderBy(b => b.Name).ThenBy(b => b.Id)
            .Select(b => new BrandDto(b.Id, b.Name, b.Active))
            .ToListAsync(ct));

    private static async Task<Results<Ok<BrandDto>, NotFound>> Get(int id, StockDbContext db, CancellationToken ct)
    {
        var brand = await db.Brands.AsNoTracking().FirstOrDefaultAsync(b => b.Id == id, ct);

        return brand is null ? TypedResults.NotFound() : TypedResults.Ok(ToDto(brand));
    }

    private static async Task<Created<BrandDto>> Create(BrandRequest request, StockDbContext db, CancellationToken ct)
    {
        var brand = new Brand { Name = request.Name.Trim(), Active = request.Active!.Value };
        db.Brands.Add(brand);
        await db.SaveChangesAsync(ct);

        return TypedResults.Created($"/api/brands/{brand.Id}", ToDto(brand));
    }

    private static async Task<Results<Ok<BrandDto>, NotFound>> Update(int id, BrandRequest request, StockDbContext db, CancellationToken ct)
    {
        var brand = await db.Brands.FirstOrDefaultAsync(b => b.Id == id, ct);
        if (brand is null)
        {
            return TypedResults.NotFound();
        }

        brand.Name = request.Name.Trim();
        brand.Active = request.Active!.Value;
        await db.SaveChangesAsync(ct);

        return TypedResults.Ok(ToDto(brand));
    }

    private static async Task<Results<NoContent, NotFound>> Delete(int id, StockDbContext db, CancellationToken ct)
    {
        var deleted = await db.Brands.Where(b => b.Id == id).ExecuteDeleteAsync(ct);

        return deleted == 0 ? TypedResults.NotFound() : TypedResults.NoContent();
    }

    private static BrandDto ToDto(Brand brand) => new(brand.Id, brand.Name, brand.Active);
}
