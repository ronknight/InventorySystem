using Inventory.Core.Entities;
using Microsoft.EntityFrameworkCore;

namespace Inventory.Core.Data;

/// <summary>Maps the existing `stock` schema (see docs/DATA_MODEL.md). It never creates or changes tables.</summary>
public class StockDbContext(DbContextOptions<StockDbContext> options) : DbContext(options)
{
    public DbSet<Product> Products => Set<Product>();
    public DbSet<Brand> Brands => Set<Brand>();
    public DbSet<Category> Categories => Set<Category>();
    public DbSet<Store> Stores => Set<Store>();

    protected override void OnModelCreating(ModelBuilder modelBuilder)
    {
        modelBuilder.Entity<Product>(e =>
        {
            e.ToTable("products");
            e.Property(p => p.Id).HasColumnName("id");
            e.Property(p => p.Name).HasColumnName("name");
            e.Property(p => p.Sku).HasColumnName("sku");
            e.Property(p => p.Price).HasColumnName("price").HasConversion(Converters.Money);
            e.Property(p => p.Qty).HasColumnName("qty").HasConversion(Converters.WholeNumber);
            e.Property(p => p.Image).HasColumnName("image");
            e.Property(p => p.Description).HasColumnName("description");
            e.Property(p => p.AttributeValueIds).HasColumnName("attribute_value_id");
            e.Property(p => p.BrandIds).HasColumnName("brand_id");
            e.Property(p => p.CategoryIds).HasColumnName("category_id");
            e.Property(p => p.StoreId).HasColumnName("store_id");
            e.Property(p => p.Available).HasColumnName("availability").HasConversion(Converters.OneTwo);
        });

        modelBuilder.Entity<Brand>(e =>
        {
            e.ToTable("brands");
            e.Property(b => b.Id).HasColumnName("id");
            e.Property(b => b.Name).HasColumnName("name");
            e.Property(b => b.Active).HasColumnName("active").HasConversion(Converters.OneTwo);
        });
        modelBuilder.Entity<Category>(e =>
        {
            e.ToTable("categories");
            e.Property(c => c.Id).HasColumnName("id");
            e.Property(c => c.Name).HasColumnName("name");
            e.Property(c => c.Active).HasColumnName("active").HasConversion(Converters.OneTwo);
        });
        modelBuilder.Entity<Store>(e =>
        {
            e.ToTable("stores");
            e.Property(s => s.Id).HasColumnName("id");
            e.Property(s => s.Name).HasColumnName("name");
            e.Property(s => s.Active).HasColumnName("active").HasConversion(Converters.OneTwo);
        });
    }
}
