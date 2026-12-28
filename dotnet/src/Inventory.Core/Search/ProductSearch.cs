using Inventory.Core.Data;
using Inventory.Core.Entities;
using Microsoft.EntityFrameworkCore;

namespace Inventory.Core.Search;

public record ProductMatch(Product Product, float Score);

/// <summary>Finds products by meaning: "present for a baby" finds a gift set without sharing a word with it.</summary>
public class ProductSearch(StockDbContext db, ProductIndex index)
{
    public async Task<IReadOnlyList<ProductMatch>> FindAsync(string query, int limit, CancellationToken ct = default)
    {
        // Read on every search, because the PHP app changes products too. Small columns, a few hundred rows.
        var categories = await db.Categories.AsNoTracking().ToDictionaryAsync(c => c.Id, c => c.Name, ct);
        var rows = await db.Products.AsNoTracking()
            .Select(p => new { p.Id, p.Name, p.Description, p.CategoryIds })
            .ToListAsync(ct);
        var texts = rows.ToDictionary(p => p.Id, p => ProductText.For(p.Name, p.Description, p.CategoryIds, categories));

        var ranked = await index.RankAsync(query, texts, limit, ct);

        var ids = ranked.Select(m => m.Id).ToList();
        var products = await db.Products.AsNoTracking().Where(p => ids.Contains(p.Id)).ToDictionaryAsync(p => p.Id, ct);

        // A product deleted since the first read is left out.
        return [.. ranked.Where(m => products.ContainsKey(m.Id)).Select(m => new ProductMatch(products[m.Id], m.Score))];
    }
}
