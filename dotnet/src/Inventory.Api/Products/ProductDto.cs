using System.ComponentModel.DataAnnotations;

namespace Inventory.Api.Products;

public record ProductDto(int Id, string Sku, string Name, decimal Price, int Qty, bool Available);

public record ProductQuery : PageQuery
{
    /// <summary>Part of the name or SKU.</summary>
    [StringLength(255)]
    public string? Search { get; init; }

    public int? StoreId { get; init; }
    public int? BrandId { get; init; }
    public bool? Available { get; init; }
}
