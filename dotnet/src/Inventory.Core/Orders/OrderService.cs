using System.Data;
using System.Security.Cryptography;
using Inventory.Core.Data;
using Inventory.Core.Entities;
using Microsoft.EntityFrameworkCore;

namespace Inventory.Core.Orders;

public record OrderLine(int ProductId, int Qty);

public record OrderDraft(string CustomerName, string CustomerAddress, string CustomerPhone, decimal Discount, IReadOnlyList<OrderLine> Lines);

/// <summary>What happened to a create or update: saved, or the reason it wasn't.</summary>
public abstract record OrderResult
{
    public sealed record Saved(Order Order) : OrderResult;
    public sealed record NotFound : OrderResult;
    public sealed record ProductUnavailable(int ProductId) : OrderResult;
    public sealed record NotEnoughStock(string ProductName, int Left) : OrderResult;
}

/// <summary>
/// Writes orders with the rules of the PHP app's Model_orders: prices come from the products
/// table, and the order, its lines and the stock changes are saved in one transaction or not at all.
/// </summary>
public class OrderService(StockDbContext db, TimeProvider clock)
{
    private static readonly Dictionary<int, decimal> NoKeptRates = [];

    public async Task<OrderResult> CreateAsync(OrderDraft draft, int userId, CancellationToken ct = default)
    {
        await using var transaction = await db.Database.BeginTransactionAsync(IsolationLevel.ReadCommitted, ct);

        var (items, unavailable) = await BuildItems(draft.Lines, NoKeptRates, ct);
        if (unavailable is not null)
        {
            return unavailable;
        }

        var order = new Order
        {
            BillNo = await NewBillNo(ct),
            Date = clock.GetUtcNow(),
            UserId = userId,
            Paid = false,
            Items = items,
        };
        await Fill(order, draft, ct);
        db.Orders.Add(order);
        await db.SaveChangesAsync(ct);

        if (await ChangeStock(StockChanges(before: [], after: items), ct) is { } shortage)
        {
            return shortage; // leaving without a commit rolls everything back
        }

        await transaction.CommitAsync(ct);
        return new OrderResult.Saved(order);
    }

    /// <summary>
    /// Replaces the customer fields and lines. Products already on the order keep the rate they were
    /// sold at, even if they have since been repriced, made inactive or deleted.
    /// </summary>
    /// <param name="paid">Null leaves the paid status as it is.</param>
    public async Task<OrderResult> UpdateAsync(int id, OrderDraft draft, bool? paid, CancellationToken ct = default)
    {
        // Read committed, so the reads after the lock see what the previous holder of it committed.
        await using var transaction = await db.Database.BeginTransactionAsync(IsolationLevel.ReadCommitted, ct);

        // Lock the order first: two edits at once would otherwise both give the same old lines back to stock.
        var order = (await db.Orders.FromSql($"SELECT * FROM orders WHERE id = {id} FOR UPDATE").ToListAsync(ct)).SingleOrDefault();
        if (order is null)
        {
            return new OrderResult.NotFound();
        }

        var oldItems = await db.OrderItems.AsNoTracking().Where(i => i.OrderId == id).OrderBy(i => i.Id).ToListAsync(ct);
        var keptRates = new Dictionary<int, decimal>();
        foreach (var item in oldItems)
        {
            keptRates[item.ProductId] = item.Rate;
        }

        var (items, unavailable) = await BuildItems(draft.Lines, keptRates, ct);
        if (unavailable is not null)
        {
            return unavailable;
        }

        await db.OrderItems.Where(i => i.OrderId == id).ExecuteDeleteAsync(ct);
        order.Items = items;
        order.Paid = paid ?? order.Paid;
        await Fill(order, draft, ct);
        await db.SaveChangesAsync(ct);

        if (await ChangeStock(StockChanges(oldItems, items), ct) is { } shortage)
        {
            return shortage;
        }

        await transaction.CommitAsync(ct);
        return new OrderResult.Saved(order);
    }

    private async Task<(List<OrderItem> Items, OrderResult? Unavailable)> BuildItems(
        IReadOnlyList<OrderLine> lines, Dictionary<int, decimal> keptRates, CancellationToken ct)
    {
        var newIds = lines.Select(l => l.ProductId).Where(id => !keptRates.ContainsKey(id)).Distinct().ToList();
        var prices = await db.Products.AsNoTracking()
            .Where(p => newIds.Contains(p.Id) && p.Available == true)
            .ToDictionaryAsync(p => p.Id, p => p.Price, ct);

        var items = new List<OrderItem>();
        foreach (var line in lines)
        {
            if (!keptRates.TryGetValue(line.ProductId, out var rate) && !prices.TryGetValue(line.ProductId, out rate))
            {
                return ([], new OrderResult.ProductUnavailable(line.ProductId));
            }

            items.Add(new OrderItem
            {
                ProductId = line.ProductId,
                Qty = line.Qty,
                Rate = OrderCalculator.Cents(rate),
                Amount = OrderCalculator.LineAmount(rate, line.Qty),
            });
        }

        return (items, null);
    }

    private async Task Fill(Order order, OrderDraft draft, CancellationToken ct)
    {
        var rates = await db.Companies.AsNoTracking().Where(c => c.Id == 1)
            .Select(c => new ChargeRates(c.ServiceRate, c.VatRate))
            .FirstOrDefaultAsync(ct) ?? new ChargeRates(0m, 0m);
        var totals = OrderCalculator.Totals(order.Items.Select(i => i.Amount), rates, draft.Discount);

        order.CustomerName = draft.CustomerName;
        order.CustomerAddress = draft.CustomerAddress;
        order.CustomerPhone = draft.CustomerPhone;
        order.Gross = totals.Gross;
        order.ServiceRate = totals.ServiceRate;
        order.ServiceCharge = totals.ServiceCharge;
        order.VatRate = totals.VatRate;
        order.VatCharge = totals.VatCharge;
        order.Discount = totals.Discount;
        order.Net = totals.Net;
    }

    /// <summary>How much each product's stock changes. Sorted by id, so two orders lock products in the same order.</summary>
    private static SortedDictionary<int, int> StockChanges(IEnumerable<OrderItem> before, IEnumerable<OrderItem> after)
    {
        var changes = new SortedDictionary<int, int>();
        foreach (var item in before)
        {
            changes[item.ProductId] = changes.GetValueOrDefault(item.ProductId) + item.Qty;
        }

        foreach (var item in after)
        {
            changes[item.ProductId] = changes.GetValueOrDefault(item.ProductId) - item.Qty;
        }

        return changes;
    }

    /// <summary>
    /// Changes stock with one statement per product (never read-then-write), and only takes out what is
    /// there. Products that no longer exist are skipped. Returns the first shortage, or null.
    /// </summary>
    private async Task<OrderResult?> ChangeStock(SortedDictionary<int, int> changes, CancellationToken ct)
    {
        foreach (var (productId, change) in changes)
        {
            if (change == 0)
            {
                continue;
            }

            var needed = Math.Max(-change, 0);
            var changed = await db.Database.ExecuteSqlAsync(
                $"UPDATE products SET qty = CAST(qty AS SIGNED) + {change} WHERE id = {productId} AND ({needed} = 0 OR CAST(qty AS SIGNED) >= {needed})", ct);

            if (changed == 0 && needed > 0)
            {
                var product = await db.Products.AsNoTracking().Where(p => p.Id == productId)
                    .Select(p => new { p.Name, p.Qty }).FirstOrDefaultAsync(ct);
                if (product is not null)
                {
                    return new OrderResult.NotEnoughStock(product.Name, product.Qty);
                }
            }
        }

        return null;
    }

    /// <summary>BILPR- and 4 random hex digits, like the PHP app, but never one already used.</summary>
    private async Task<string> NewBillNo(CancellationToken ct)
    {
        while (true)
        {
            var billNo = "BILPR-" + RandomNumberGenerator.GetHexString(4);
            if (!await db.Orders.AnyAsync(o => o.BillNo == billNo, ct))
            {
                return billNo;
            }
        }
    }
}
