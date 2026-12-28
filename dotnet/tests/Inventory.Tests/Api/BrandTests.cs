using System.Net;
using System.Net.Http.Json;
using Inventory.Api.Brands;
using Microsoft.AspNetCore.Http;

namespace Inventory.Tests.Api;

public class BrandTests(ApiFactory factory) : ApiTest(factory)
{
    [Fact]
    public async Task List_returns_the_brands_by_name()
    {
        await Client.PostAsJsonAsync("/api/brands", new { name = "Aardvark", active = false });

        var brands = await Client.GetFromJsonAsync<List<BrandDto>>("/api/brands");

        Assert.Equal(["Aardvark", "ABC Inc."], brands!.Select(b => b.Name));
        Assert.Equal([false, true], brands!.Select(b => b.Active));
    }

    [Fact]
    public async Task Create_answers_201_with_the_new_brands_address()
    {
        var response = await Client.PostAsJsonAsync("/api/brands", new { name = "  Acme  ", active = true });

        Assert.Equal(HttpStatusCode.Created, response.StatusCode);
        var brand = await Client.GetFromJsonAsync<BrandDto>(response.Headers.Location);
        Assert.Equal("Acme", brand!.Name);
        Assert.True(brand.Active);
    }

    [Theory]
    [InlineData("""{"name":"","active":true}""", "Name")]
    [InlineData("""{"name":"   ","active":true}""", "Name")]
    [InlineData("""{"active":true}""", "Name")]
    [InlineData("""{"name":"Acme"}""", "Active")]
    public async Task Create_refuses_missing_fields_and_names_the_field(string json, string field)
    {
        var response = await Client.PostAsync("/api/brands", new StringContent(json, null, "application/json"));

        Assert.Equal(HttpStatusCode.BadRequest, response.StatusCode);
        var problem = await response.Content.ReadFromJsonAsync<HttpValidationProblemDetails>();
        Assert.Contains(field, problem!.Errors.Keys, StringComparer.OrdinalIgnoreCase);
        Assert.Equal("1", await Factory.Raw("SELECT COUNT(*) FROM brands"));
    }

    [Fact]
    public async Task Create_refuses_a_name_longer_than_the_column()
    {
        var response = await Client.PostAsJsonAsync("/api/brands", new { name = new string('x', 256), active = true });

        Assert.Equal(HttpStatusCode.BadRequest, response.StatusCode);
    }

    [Fact]
    public async Task Update_changes_the_brand()
    {
        var response = await Client.PutAsJsonAsync("/api/brands/4", new { name = "ABC Ltd.", active = false });

        Assert.Equal(HttpStatusCode.OK, response.StatusCode);
        Assert.Equal("ABC Ltd.|2", await Factory.Raw("SELECT CONCAT_WS('|', name, active) FROM brands WHERE id = 4"));
    }

    [Fact]
    public async Task Delete_removes_the_brand()
    {
        var response = await Client.DeleteAsync("/api/brands/4");

        Assert.Equal(HttpStatusCode.NoContent, response.StatusCode);
        Assert.Equal("0", await Factory.Raw("SELECT COUNT(*) FROM brands"));
    }

    [Fact]
    public async Task An_unknown_id_is_a_404_problem()
    {
        HttpResponseMessage[] responses =
        [
            await Client.GetAsync("/api/brands/999"),
            await Client.PutAsJsonAsync("/api/brands/999", new { name = "X", active = true }),
            await Client.DeleteAsync("/api/brands/999"),
        ];

        Assert.All(responses, r => Assert.Equal(HttpStatusCode.NotFound, r.StatusCode));
        Assert.All(responses, r => Assert.Equal("application/problem+json", r.Content.Headers.ContentType?.MediaType));
    }
}
