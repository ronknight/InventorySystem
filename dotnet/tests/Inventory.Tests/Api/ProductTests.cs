using System.Net;
using System.Net.Http.Json;
using Inventory.Api;
using Inventory.Api.Products;

namespace Inventory.Tests.Api;

public class ProductTests(ApiFactory factory) : ApiTest(factory)
{
    [Fact]
    public async Task List_returns_the_products_with_real_numbers()
    {
        await AddProduct("Mug", 12.5m, 30);

        var products = await Client.GetFromJsonAsync<PagedResult<ProductDto>>("/api/products");

        var mug = Assert.Single(products!.Items);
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

    private async Task<string> Names(string query)
    {
        var page = await Client.GetFromJsonAsync<PagedResult<ProductDto>>($"/api/products?{query}");
        return string.Join(",", page!.Items.Select(p => p.Name));
    }

    [Fact]
    public async Task List_is_paged_by_name_and_counts_everything()
    {
        foreach (var name in new[] { "E", "C", "A", "D", "B" })
        {
            await AddProduct(name, 1m, 1);
        }

        var page = await Client.GetFromJsonAsync<PagedResult<ProductDto>>("/api/products?page=2&pageSize=2");

        Assert.Equal(["C", "D"], page!.Items.Select(p => p.Name));
        Assert.Equal((2, 2, 5), (page.Page, page.PageSize, page.Total));
        Assert.Equal("", await Names("page=4&pageSize=2"));
    }

    [Fact]
    public async Task Filters_narrow_the_list_and_combine()
    {
        await AddProduct("Red mug", 1m, 1, storeId: 1, brandIds: "[\"4\"]");
        await AddProduct("Blue mug", 1m, 1, available: false, storeId: 2, brandIds: "[\"14\",\"5\"]");
        await AddProduct("100% wool", 1m, 1, storeId: 2, brandIds: "[\"4\",\"5\"]");

        Assert.Equal("Blue mug,Red mug", await Names("search=MUG"));
        Assert.Equal("100% wool", await Names("search=%25")); // a typed % is a character, not a wildcard
        Assert.Equal("100% wool,Blue mug", await Names("storeId=2"));
        Assert.Equal("100% wool,Red mug", await Names("brandId=4"));
        Assert.Equal("Blue mug", await Names("available=false"));
        Assert.Equal("Red mug", await Names("available=true&search=mug"));
    }

    [Theory]
    [InlineData("page=0")]
    [InlineData("pageSize=0")]
    [InlineData("pageSize=101")]
    [InlineData("page=abc")]
    public async Task Bad_paging_is_a_400(string query)
    {
        var response = await Client.GetAsync($"/api/products?{query}");

        Assert.Equal(HttpStatusCode.BadRequest, response.StatusCode);
    }
}
