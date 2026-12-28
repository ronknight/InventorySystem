using System.Net;
using System.Net.Http.Headers;
using System.Net.Http.Json;
using Inventory.Api.Auth;
using Inventory.Api.Products;
using Inventory.Core.Entities;
using Inventory.Tests.Search;
using Microsoft.AspNetCore.Hosting;
using Microsoft.AspNetCore.Mvc.Testing;
using Microsoft.AspNetCore.TestHost;
using Microsoft.EntityFrameworkCore;
using Microsoft.Extensions.AI;
using Microsoft.Extensions.DependencyInjection;

namespace Inventory.Tests.Api;

public class ProductSearchTests(ApiFactory factory) : ApiTest(factory)
{
    private readonly FakeEmbeddings _model = new();

    /// <summary>The API with the fake model. Tests never need Ollama.</summary>
    private WebApplicationFactory<Program> WithModel(int requestsPerMinute = 1000) => Factory.WithWebHostBuilder(b =>
    {
        b.UseSetting("Ai:RequestsPerMinute", requestsPerMinute.ToString(System.Globalization.CultureInfo.InvariantCulture));
        b.ConfigureTestServices(s => s.AddSingleton<IEmbeddingGenerator<string, Embedding<float>>>(_model));
    });

    private static HttpClient SignedIn(WebApplicationFactory<Program> app, int userId = 1)
    {
        var token = app.Services.GetRequiredService<TokenService>().Create(new User { Id = userId, Username = "test", Email = "", PasswordHash = "" });
        var client = app.CreateClient();
        client.DefaultRequestHeaders.Authorization = new AuthenticationHeaderValue("Bearer", token.Value);
        return client;
    }

    private static async Task<string[]> Names(HttpClient client, string query) =>
        [.. (await client.GetFromJsonAsync<ProductMatchDto[]>($"/api/products/search?{query}"))!.Select(m => m.Product.Name)];

    [Fact]
    public async Task Finds_products_that_share_no_word_with_the_question()
    {
        await AddProduct("Tea mug", 1m, 1);
        await AddProduct("Baby gift", 12.5m, 30);
        using var app = WithModel();
        var client = SignedIn(app);

        var matches = await client.GetFromJsonAsync<ProductMatchDto[]>("/api/products/search?q=present");

        Assert.Equal(["Baby gift", "Tea mug"], matches!.Select(m => m.Product.Name));
        Assert.Equal((12.5m, 30), (matches![0].Product.Price, matches[0].Product.Qty));
        Assert.True(matches[0].Score > matches[1].Score);
        Assert.Equal(["Baby gift"], await Names(client, "q=present&limit=1"));
    }

    [Fact]
    public async Task Sees_changes_made_after_the_first_search()
    {
        var id = await AddProduct("Tea mug", 1m, 1);
        await AddProduct("Bag", 1m, 1);
        using var app = WithModel();
        var client = SignedIn(app);
        Assert.Equal("Bag", (await Names(client, "q=shopping"))[0]);

        await Factory.Db(async db =>
        {
            (await db.Products.FindAsync(id))!.Name = "Shopping bag bag";
            db.Products.RemoveRange(db.Products.Where(p => p.Name == "Bag"));
            return await db.SaveChangesAsync();
        });

        Assert.Equal(["Shopping bag bag"], await Names(client, "q=shopping"));
    }

    [Theory]
    [InlineData("")]
    [InlineData("q=")]
    [InlineData("q=%20%20")]
    [InlineData("q=mug&limit=0")]
    [InlineData("q=mug&limit=51")]
    public async Task Bad_questions_are_a_400(string query)
    {
        using var app = WithModel();

        Assert.Equal(HttpStatusCode.BadRequest, (await SignedIn(app).GetAsync($"/api/products/search?{query}")).StatusCode);
        Assert.Empty(_model.Asked);
    }

    [Fact]
    public async Task Without_a_provider_search_is_a_503_and_the_list_still_works()
    {
        await AddProduct("Mug", 1m, 1);

        var response = await Client.GetAsync("/api/products/search?q=mug");

        Assert.Equal(HttpStatusCode.ServiceUnavailable, response.StatusCode);
        Assert.Equal("application/problem+json", response.Content.Headers.ContentType!.MediaType);
        Assert.Equal(HttpStatusCode.OK, (await Client.GetAsync("/api/products?search=mug")).StatusCode);
    }

    [Fact]
    public async Task A_model_that_is_down_is_a_503_without_the_cause()
    {
        await AddProduct("Mug", 1m, 1);
        _model.Failure = new HttpRequestException("connection refused (secret-host:11434)");
        using var app = WithModel();

        var response = await SignedIn(app).GetAsync("/api/products/search?q=mug");

        Assert.Equal(HttpStatusCode.ServiceUnavailable, response.StatusCode);
        Assert.DoesNotContain("secret-host", await response.Content.ReadAsStringAsync());
    }

    [Fact]
    public async Task Needs_a_token_and_the_view_product_permission()
    {
        Assert.Equal(HttpStatusCode.Unauthorized, (await Factory.CreateClient().GetAsync("/api/products/search?q=mug")).StatusCode);
        Assert.Equal(HttpStatusCode.Forbidden, (await Factory.ClientFor(999).GetAsync("/api/products/search?q=mug")).StatusCode);
    }

    [Fact]
    public async Task The_limit_counts_per_user()
    {
        await Factory.Db(async db =>
        {
            // A second user in the administrators' group.
            await db.Database.ExecuteSqlAsync($"INSERT INTO users (id, username, password, email, firstname, lastname, phone, gender) VALUES (50, 'tess', '', 't@example.com', '', '', '', 1)");
            return await db.Database.ExecuteSqlAsync($"INSERT INTO user_group (user_id, group_id) VALUES (50, 1)");
        });
        using var app = WithModel(requestsPerMinute: 2);
        var first = SignedIn(app);

        Assert.Equal(HttpStatusCode.OK, (await first.GetAsync("/api/products/search?q=mug")).StatusCode);
        Assert.Equal(HttpStatusCode.OK, (await first.GetAsync("/api/products/search?q=mug")).StatusCode);
        Assert.Equal(HttpStatusCode.TooManyRequests, (await first.GetAsync("/api/products/search?q=mug")).StatusCode);
        Assert.Equal(HttpStatusCode.OK, (await first.GetAsync("/api/products")).StatusCode);
        Assert.Equal(HttpStatusCode.OK, (await SignedIn(app, 50).GetAsync("/api/products/search?q=mug")).StatusCode);
    }
}
