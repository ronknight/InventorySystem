using System.Net;
using System.Net.Http.Json;
using Inventory.Api.Products;

namespace Inventory.Tests.Api;

public class ProductTests(ApiFactory factory) : ApiTest(factory)
{
    [Fact]
    public async Task List_returns_the_products_with_real_numbers()
    {
        await AddProduct("Mug", 12.5m, 30);

        var products = await Client.GetFromJsonAsync<List<ProductDto>>("/api/products");

        var mug = Assert.Single(products!);
        Assert.Equal(("Mug", 12.5m, 30, true), (mug.Name, mug.Price, mug.Qty, mug.Available));
    }

    [Fact]
    public async Task Get_returns_one_product()
    {
        var id = await AddProduct("Mug", 12.5m, 30, available: false);

        var mug = await Client.GetFromJsonAsync<ProductDto>($"/api/products/{id}");

        Assert.Equal(id, mug!.Id);
        Assert.False(mug.Available);
    }

    [Fact]
    public async Task Get_an_unknown_id_is_404()
    {
        var response = await Client.GetAsync("/api/products/999999");

        Assert.Equal(HttpStatusCode.NotFound, response.StatusCode);
    }

    [Fact]
    public async Task Numbers_are_stored_the_way_the_PHP_app_stores_them()
    {
        var id = await AddProduct("Mug", 12.5m, 30, available: false);

        Assert.Equal("12.50|30|2", await Factory.Raw($"SELECT CONCAT_WS('|', price, qty, availability) FROM products WHERE id = {id}"));
    }
}
