namespace Inventory.Core.Entities;

public class Order
{
    public int Id { get; set; }
    public required string BillNo { get; set; }
    public string CustomerName { get; set; } = "";
    public string CustomerAddress { get; set; } = "";
    public string CustomerPhone { get; set; } = "";
    public DateTimeOffset Date { get; set; }
    public decimal Gross { get; set; }
    public decimal ServiceRate { get; set; }
    public decimal ServiceCharge { get; set; }
    public decimal VatRate { get; set; }
    public decimal VatCharge { get; set; }
    public decimal Net { get; set; }
    public decimal Discount { get; set; }
    public bool Paid { get; set; }

    /// <summary>The user who created the order.</summary>
    public int UserId { get; set; }

    public List<OrderItem> Items { get; set; } = [];
}

public class OrderItem
{
    public int Id { get; set; }
    public int OrderId { get; set; }
    public int ProductId { get; set; }
    public int Qty { get; set; }

    /// <summary>The price at the time of sale.</summary>
    public decimal Rate { get; set; }

    public decimal Amount { get; set; }
}
