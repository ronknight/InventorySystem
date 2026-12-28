using Inventory.Api.Ai;
using Inventory.Api.Auth;
using Inventory.Api.Brands;
using Inventory.Api.Orders;
using Inventory.Api.Products;
using Inventory.Core;
using Inventory.Core.Data;
using Inventory.Core.Orders;
using Microsoft.EntityFrameworkCore;

var builder = WebApplication.CreateBuilder(args);

builder.Services.AddSingleton<ISystemInfo, SystemInfo>();
builder.Services.AddDbContext<StockDbContext>(options =>
    options.UseMySQL(builder.Configuration.GetConnectionString("Stock")
        ?? throw new InvalidOperationException("Set ConnectionStrings:Stock (see README, \"Run the .NET API\").")));
builder.Services.AddSingleton(TimeProvider.System);
builder.Services.AddScoped<OrderService>();
builder.AddInventoryAuth();
builder.AddInventoryAi();
builder.Services.AddValidation();     // checks the attributes on request records; failures are a 400
builder.Services.AddProblemDetails(); // errors are application/problem+json
builder.Services.AddOpenApi();

var app = builder.Build();

app.UseStatusCodePages(); // gives empty 4xx responses (such as 404) a problem+json body too
app.UseAuthentication();
app.UseAuthorization();
app.UseRateLimiter(); // after sign-in, because the AI limit counts per user

if (app.Environment.IsDevelopment())
{
    app.MapOpenApi().AllowAnonymous(); // /openapi/v1.json
}

app.MapGet("/health", (ISystemInfo info) => Results.Ok(new { status = "ok", version = info.Version })).AllowAnonymous();
app.MapAuth();
app.MapBrands();
app.MapProducts();
app.MapOrders();

app.Run();

/// <summary>Public so the integration tests can start the app with WebApplicationFactory.</summary>
public partial class Program;
