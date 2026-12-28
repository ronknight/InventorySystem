namespace Inventory.Core.Entities;

/// <summary>The single company row (id 1). Only the columns the API reads are mapped.</summary>
public class Company
{
    public int Id { get; set; }
    public decimal ServiceRate { get; set; }
    public decimal VatRate { get; set; }
}
