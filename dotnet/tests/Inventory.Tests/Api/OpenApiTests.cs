using System.Net;
using System.Text.Json;
using Microsoft.AspNetCore.Hosting;
using Microsoft.AspNetCore.Mvc.Testing;

namespace Inventory.Tests.Api;

public class OpenApiTests(ApiFactory factory) : ApiTest(factory)
{
    [Fact]
    public async Task The_document_describes_the_endpoints_in_development()
    {
        using var development = Factory.WithWebHostBuilder(b => b.UseEnvironment("Development"));

        using var document = JsonDocument.Parse(await development.CreateClient().GetStringAsync("/openapi/v1.json"));

        var paths = document.RootElement.GetProperty("paths");
        Assert.True(paths.GetProperty("/api/orders").TryGetProperty("post", out _));
        var parameters = paths.GetProperty("/api/products").GetProperty("get").GetProperty("parameters");
        Assert.Contains(parameters.EnumerateArray(), p => p.GetProperty("name").GetString()!.Equals("pageSize", StringComparison.OrdinalIgnoreCase));
    }

    [Fact]
    public async Task The_document_is_not_served_outside_development() =>
        Assert.Equal(HttpStatusCode.NotFound, (await Client.GetAsync("/openapi/v1.json")).StatusCode);
}
