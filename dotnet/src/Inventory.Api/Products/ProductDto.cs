namespace Inventory.Api.Products;

public record ProductDto(int Id, string Sku, string Name, decimal Price, int Qty, bool Available);
