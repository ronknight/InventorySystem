namespace Inventory.Core.Entities;

public class Product
{
    public int Id { get; set; }
    public required string Name { get; set; }
    public required string Sku { get; set; }
    public decimal Price { get; set; }
    public int Qty { get; set; }
    public string Image { get; set; } = "";
    public string Description { get; set; } = "";

    /// <summary>JSON array of attribute_value ids, e.g. ["5","7"]; null when none.</summary>
    public string? AttributeValueIds { get; set; }

    /// <summary>JSON array of brand ids as text, e.g. ["4"].</summary>
    public string BrandIds { get; set; } = "[]";

    /// <summary>JSON array of category ids as text, e.g. ["4"].</summary>
    public string CategoryIds { get; set; } = "[]";

    public int StoreId { get; set; }
    public bool Available { get; set; }
}
