using Inventory.Api.Products;
using Inventory.Core;
using Inventory.Core.Data;
using Microsoft.EntityFrameworkCore;

var builder = WebApplication.CreateBuilder(args);

builder.Services.AddSingleton<ISystemInfo, SystemInfo>();
builder.Services.AddDbContext<StockDbContext>(options =>
    options.UseMySQL(builder.Configuration.GetConnectionString("Stock")
        ?? throw new InvalidOperationException("Set ConnectionStrings:Stock (see README, \"Run the .NET API\").")));

var app = builder.Build();

app.MapGet("/health", (ISystemInfo info) => Results.Ok(new { status = "ok", version = info.Version }));
app.MapProducts();

app.Run();

/// <summary>Public so the integration tests can start the app with WebApplicationFactory.</summary>
public partial class Program;
