using System.ComponentModel.DataAnnotations;

namespace Inventory.Api.Products;

public record ProductDto(int Id, string Sku, string Name, decimal Price, int Qty, bool Available);

/// <param name="Score">How close the meaning is, up to 1. Only good for ranking: unrelated products still score about 0.5.</param>
public record ProductMatchDto(ProductDto Product, float Score);

public record ProductSearchQuery
{
    /// <summary>What to look for, in plain words.</summary>
    [Required, StringLength(255)]
    public string Q { get; init; } = "";

    /// <summary>How many products, 10 if left out.</summary>
    [Range(1, 50)]
    public int? Limit { get; init; }
}

public record ProductQuery : PageQuery
{
    /// <summary>Part of the name or SKU.</summary>
    [StringLength(255)]
    public string? Search { get; init; }

    public int? StoreId { get; init; }
    public int? BrandId { get; init; }
    public bool? Available { get; init; }
}
