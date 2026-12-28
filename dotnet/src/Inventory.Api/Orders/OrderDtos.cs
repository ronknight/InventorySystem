using System.ComponentModel.DataAnnotations;
using Inventory.Core.Entities;
using Inventory.Core.Orders;

namespace Inventory.Api.Orders;

public record OrderLineRequest(
    [Range(1, int.MaxValue)] int ProductId,
    [Range(1, 1_000_000)] int Qty);

/// <summary>JSON such as [null] passes the other checks, because there is no line to validate.</summary>
public sealed class NoNullItemsAttribute() : ValidationAttribute("{0} must not contain null.")
{
    public override bool IsValid(object? value) => value is not System.Collections.IEnumerable items || !items.Cast<object?>().Contains(null);
}

/// <summary>There is no price here on purpose: the server takes it from the products table.</summary>
public record CreateOrderRequest(
    [Required, MinLength(1), MaxLength(500), NoNullItems] List<OrderLineRequest> Items,
    [StringLength(255)] string? CustomerName = null,
    [StringLength(255)] string? CustomerAddress = null,
    [StringLength(255)] string? CustomerPhone = null,
    [Range(0, 1_000_000_000)] decimal Discount = 0)
{
    internal OrderDraft ToDraft() => new(
        CustomerName?.Trim() ?? "", CustomerAddress?.Trim() ?? "", CustomerPhone?.Trim() ?? "", Discount,
        [.. Items.Select(i => new OrderLine(i.ProductId, i.Qty))]);
}

/// <summary>Replaces the order. Leave <c>paid</c> out to keep the paid status.</summary>
public record UpdateOrderRequest(
    List<OrderLineRequest> Items,
    string? CustomerName = null,
    string? CustomerAddress = null,
    string? CustomerPhone = null,
    decimal Discount = 0,
    bool? Paid = null) : CreateOrderRequest(Items, CustomerName, CustomerAddress, CustomerPhone, Discount);

public record OrderLineDto(int ProductId, int Qty, decimal Rate, decimal Amount);

public record OrderDto(
    int Id, string BillNo, DateTimeOffset Date,
    string CustomerName, string CustomerAddress, string CustomerPhone,
    decimal Gross, decimal ServiceRate, decimal ServiceCharge, decimal VatRate, decimal VatCharge, decimal Discount, decimal Net,
    bool Paid, int UserId, IReadOnlyList<OrderLineDto> Items)
{
    internal static OrderDto From(Order o) => new(
        o.Id, o.BillNo, o.Date, o.CustomerName, o.CustomerAddress, o.CustomerPhone,
        o.Gross, o.ServiceRate, o.ServiceCharge, o.VatRate, o.VatCharge, o.Discount, o.Net,
        o.Paid, o.UserId, [.. o.Items.OrderBy(i => i.Id).Select(i => new OrderLineDto(i.ProductId, i.Qty, i.Rate, i.Amount))]);
}

public record OrderSummaryDto(int Id, string BillNo, DateTimeOffset Date, string CustomerName, int LineCount, decimal Net, bool Paid);

public record OrderQuery : PageQuery
{
    /// <summary>Part of the bill number or customer name.</summary>
    [StringLength(255)]
    public string? Search { get; init; }

    public bool? Paid { get; init; }
}
