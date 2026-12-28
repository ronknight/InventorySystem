namespace Inventory.Core.Entities;

public class Store
{
    public int Id { get; set; }
    public required string Name { get; set; }
    public bool Active { get; set; }
}
