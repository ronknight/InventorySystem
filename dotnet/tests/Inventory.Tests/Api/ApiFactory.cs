using System.Net.Http.Headers;
using System.Text.RegularExpressions;
using Inventory.Api.Auth;
using Inventory.Core.Data;
using Inventory.Core.Entities;
using Microsoft.AspNetCore.Hosting;
using Microsoft.AspNetCore.Mvc.Testing;
using Microsoft.EntityFrameworkCore;
using Microsoft.Extensions.DependencyInjection;
using MySql.Data.MySqlClient;

namespace Inventory.Tests.Api;

/// <summary>
/// Runs the real API in memory against its own MySQL database, `stock_dotnet_test`
/// (created on first use from stock.sql). Set TEST_DB to use another server; the
/// database name must end in _test, so a wrong setting can't wipe `stock`.
/// </summary>
public class ApiFactory : WebApplicationFactory<Program>, IAsyncLifetime
{
    private static readonly string ConnectionString =
        Environment.GetEnvironmentVariable("TEST_DB")
        ?? "server=127.0.0.1;port=3306;database=stock_dotnet_test;user=root;password=";

    private static readonly string StockSql = File.ReadAllText(Path.Combine(AppContext.BaseDirectory, "stock.sql"));

    public const string JwtKey = "only-for-tests-only-for-tests-only-for-tests";

    protected override void ConfigureWebHost(IWebHostBuilder builder)
    {
        builder.UseEnvironment("Testing"); // not Development, so user secrets are never read
        builder.UseSetting("ConnectionStrings:Stock", ConnectionString);
        builder.UseSetting("Jwt:Key", JwtKey);
        builder.UseSetting("Auth:LoginAttemptsPerMinute", "1000");
    }

    public async Task InitializeAsync()
    {
        // Pooling off: stock.sql changes session settings (autocommit) that must not leak into the API's connections.
        var settings = new MySqlConnectionStringBuilder(ConnectionString) { AllowUserVariables = true, Pooling = false };
        var database = settings.Database;
        if (!Regex.IsMatch(database, "^[a-z0-9_]+_test$"))
        {
            throw new InvalidOperationException($"Refusing to reset '{database}': the test database name must end in _test.");
        }

        settings.Database = "";
        await using var connection = new MySqlConnection(settings.ConnectionString);
        await connection.OpenAsync();
        await Run(connection, $"DROP DATABASE IF EXISTS `{database}`; CREATE DATABASE `{database}` CHARACTER SET utf8mb4; USE `{database}`;");
        await Run(connection, StockSql);
    }

    /// <summary>Puts every table back to a fresh install (the rows in stock.sql).</summary>
    public async Task ResetAsync()
    {
        await using var connection = new MySqlConnection(ConnectionString);
        await connection.OpenAsync();
        string[] tables = ["attributes", "attribute_value", "brands", "categories", "company", "groups", "orders", "orders_item", "products", "stores", "users", "user_group"];
        await Run(connection, string.Concat(tables.Select(t => $"DELETE FROM `{t}`;")));
        await Run(connection, string.Concat(Regex.Matches(StockSql, @"^INSERT INTO.*?\);\s*?$", RegexOptions.Multiline | RegexOptions.Singleline).Select(m => m.Value)));
    }

    /// <summary>A client that sends a valid token for this user, without going through the login.</summary>
    public HttpClient ClientFor(int userId)
    {
        var token = Services.GetRequiredService<TokenService>().Create(new User { Id = userId, Username = "test", Email = "", PasswordHash = "" });
        var client = CreateClient();
        client.DefaultRequestHeaders.Authorization = new AuthenticationHeaderValue("Bearer", token.Value);
        return client;
    }

    /// <summary>Runs code against the database, outside the API.</summary>
    public async Task<T> Db<T>(Func<StockDbContext, Task<T>> work)
    {
        using var scope = Services.CreateScope();
        return await work(scope.ServiceProvider.GetRequiredService<StockDbContext>());
    }

    /// <summary>Reads one value back as MySQL stores it, without the EF converters.</summary>
    public async Task<string?> Raw(string sql)
    {
        await using var connection = new MySqlConnection(ConnectionString);
        await connection.OpenAsync();
        await using var command = new MySqlCommand(sql, connection);
        return Convert.ToString(await command.ExecuteScalarAsync(), System.Globalization.CultureInfo.InvariantCulture);
    }

    Task IAsyncLifetime.DisposeAsync() => Task.CompletedTask;

    private static async Task Run(MySqlConnection connection, string sql)
    {
        await using var command = new MySqlCommand(sql, connection);
        await command.ExecuteNonQueryAsync();
    }
}

/// <summary>All API tests share one app and one database, and run one after another.</summary>
[CollectionDefinition("Api")]
public class ApiCollection : ICollectionFixture<ApiFactory>;

[Collection("Api")]
public abstract class ApiTest(ApiFactory factory) : IAsyncLifetime
{
    protected ApiFactory Factory { get; } = factory;

    /// <summary>Signed in as the admin from stock.sql (user 1).</summary>
    protected HttpClient Client { get; } = factory.ClientFor(1);

    public virtual Task InitializeAsync() => Factory.ResetAsync();
    public Task DisposeAsync() => Task.CompletedTask;

    protected Task<int> AddProduct(string name, decimal price, int qty, bool available = true, int storeId = 1, string brandIds = "[\"4\"]") =>
        Factory.Db(async db =>
        {
            var product = new Product
            {
                Name = name, Sku = name.ToUpperInvariant(), Price = price, Qty = qty,
                Available = available, StoreId = storeId, BrandIds = brandIds, CategoryIds = "[\"4\"]",
            };
            db.Products.Add(product);
            await db.SaveChangesAsync();
            return product.Id;
        });
}
