using Inventory.Core;

var builder = WebApplication.CreateBuilder(args);

builder.Services.AddSingleton<ISystemInfo, SystemInfo>();

var app = builder.Build();

app.MapGet("/health", (ISystemInfo info) => Results.Ok(new { status = "ok", version = info.Version }));

app.Run();

/// <summary>Public so the integration tests can start the app with WebApplicationFactory.</summary>
public partial class Program;
