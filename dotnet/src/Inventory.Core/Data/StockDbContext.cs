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
    public DbSet<Company> Companies => Set<Company>();
    public DbSet<Order> Orders => Set<Order>();
    public DbSet<OrderItem> OrderItems => Set<OrderItem>();
    public DbSet<User> Users => Set<User>();
    public DbSet<Group> Groups => Set<Group>();
    public DbSet<UserGroup> UserGroups => Set<UserGroup>();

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

        modelBuilder.Entity<Company>(e =>
        {
            e.ToTable("company");
            e.Property(c => c.Id).HasColumnName("id");
            e.Property(c => c.ServiceRate).HasColumnName("service_charge_value").HasConversion(Converters.Rate);
            e.Property(c => c.VatRate).HasColumnName("vat_charge_value").HasConversion(Converters.Rate);
        });

        modelBuilder.Entity<Order>(e =>
        {
            e.ToTable("orders");
            e.Property(o => o.Id).HasColumnName("id");
            e.Property(o => o.BillNo).HasColumnName("bill_no");
            e.Property(o => o.CustomerName).HasColumnName("customer_name");
            e.Property(o => o.CustomerAddress).HasColumnName("customer_address");
            e.Property(o => o.CustomerPhone).HasColumnName("customer_phone");
            e.Property(o => o.Date).HasColumnName("date_time").HasConversion(Converters.UnixTime);
            e.Property(o => o.Gross).HasColumnName("gross_amount").HasConversion(Converters.Money);
            e.Property(o => o.ServiceRate).HasColumnName("service_charge_rate").HasConversion(Converters.Rate);
            e.Property(o => o.ServiceCharge).HasColumnName("service_charge").HasConversion(Converters.Money);
            e.Property(o => o.VatRate).HasColumnName("vat_charge_rate").HasConversion(Converters.Rate);
            e.Property(o => o.VatCharge).HasColumnName("vat_charge").HasConversion(Converters.Money);
            e.Property(o => o.Net).HasColumnName("net_amount").HasConversion(Converters.Money);
            e.Property(o => o.Discount).HasColumnName("discount").HasConversion(Converters.Money);
            e.Property(o => o.Paid).HasColumnName("paid_status").HasConversion(Converters.OneTwo);
            e.Property(o => o.UserId).HasColumnName("user_id");
            // The database has no foreign keys; this only tells EF how the tables join.
            e.HasMany(o => o.Items).WithOne().HasForeignKey(i => i.OrderId);
        });
        modelBuilder.Entity<OrderItem>(e =>
        {
            e.ToTable("orders_item");
            e.Property(i => i.Id).HasColumnName("id");
            e.Property(i => i.OrderId).HasColumnName("order_id");
            e.Property(i => i.ProductId).HasColumnName("product_id");
            e.Property(i => i.Qty).HasColumnName("qty").HasConversion(Converters.WholeNumber);
            e.Property(i => i.Rate).HasColumnName("rate").HasConversion(Converters.Money);
            e.Property(i => i.Amount).HasColumnName("amount").HasConversion(Converters.Money);
        });

        modelBuilder.Entity<User>(e =>
        {
            e.ToTable("users");
            e.Property(u => u.Id).HasColumnName("id");
            e.Property(u => u.Username).HasColumnName("username");
            e.Property(u => u.Email).HasColumnName("email");
            e.Property(u => u.PasswordHash).HasColumnName("password");
        });

        modelBuilder.Entity<Group>(e =>
        {
            e.ToTable("groups"); // a reserved word in MySQL 8; the provider quotes every name
            e.Property(g => g.Id).HasColumnName("id");
            e.Property(g => g.Name).HasColumnName("group_name");
            e.Property(g => g.Permission).HasColumnName("permission");
        });
        modelBuilder.Entity<UserGroup>(e =>
        {
            e.ToTable("user_group");
            e.Property(m => m.Id).HasColumnName("id");
            e.Property(m => m.UserId).HasColumnName("user_id");
            e.Property(m => m.GroupId).HasColumnName("group_id");
        });
    }
}
