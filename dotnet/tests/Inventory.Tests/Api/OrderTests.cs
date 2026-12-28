using System.Net;
using System.Net.Http.Json;
using Inventory.Api;
using Inventory.Api.Orders;
using Microsoft.EntityFrameworkCore;

namespace Inventory.Tests.Api;

public class OrderTests(ApiFactory factory) : ApiTest(factory)
{
    private Task<string?> Stock(int productId) => Factory.Raw($"SELECT qty FROM products WHERE id = {productId}");

    private async Task<OrderDto> Create(object body)
    {
        var response = await Client.PostAsJsonAsync("/api/orders", body);
        Assert.Equal(HttpStatusCode.Created, response.StatusCode);
        return (await response.Content.ReadFromJsonAsync<OrderDto>())!;
    }

    [Fact]
    public async Task Create_prices_from_the_database_and_takes_the_stock_out()
    {
        var mug = await AddProduct("Mug", 12m, 10);

        // The rate a browser might send is ignored.
        var created = await Create(new { customerName = "Ana", items = new[] { new { productId = mug, qty = 3, rate = 0.01 } } });
        var order = await Client.GetFromJsonAsync<OrderDto>($"/api/orders/{created.Id}");

        Assert.Equal((36m, 4.68m, 3.60m, 44.28m), (order!.Gross, order.ServiceCharge, order.VatCharge, order.Net));
        Assert.Equal([new OrderLineDto(mug, 3, 12m, 36m)], order.Items);
        Assert.False(order.Paid);
        Assert.Equal("7", await Stock(mug));
    }

    [Fact]
    public async Task Create_stores_the_columns_the_way_the_PHP_app_does()
    {
        var mug = await AddProduct("Mug", 12m, 10);

        var order = await Create(new { discount = 1, items = new[] { new { productId = mug, qty = 3 } } });

        Assert.Equal("36.00|13|4.68|10|3.60|43.28|1.00|2|1",
            await Factory.Raw($"SELECT CONCAT_WS('|', gross_amount, service_charge_rate, service_charge, vat_charge_rate, vat_charge, net_amount, discount, paid_status, user_id) FROM orders WHERE id = {order.Id}"));
        Assert.Equal("1", await Factory.Raw($"SELECT bill_no REGEXP '^BILPR-[0-9A-F]{{4}}$' AND ABS(date_time - UNIX_TIMESTAMP()) < 60 FROM orders WHERE id = {order.Id}"));
        Assert.Equal("3|12.00|36.00", await Factory.Raw($"SELECT CONCAT_WS('|', qty, rate, amount) FROM orders_item WHERE order_id = {order.Id}"));
    }

    [Fact]
    public async Task Too_little_stock_is_a_409_and_saves_nothing()
    {
        var mug = await AddProduct("Mug", 12m, 10);
        var cup = await AddProduct("Cup", 5m, 2);

        var response = await Client.PostAsJsonAsync("/api/orders", new { items = new[] { new { productId = mug, qty = 1 }, new { productId = cup, qty = 3 } } });

        Assert.Equal(HttpStatusCode.Conflict, response.StatusCode);
        Assert.Contains("(2 left)", await response.Content.ReadAsStringAsync());
        Assert.Equal(("10", "2"), (await Stock(mug), await Stock(cup)));
        Assert.Equal("0|0", await Factory.Raw("SELECT CONCAT_WS('|', (SELECT COUNT(*) FROM orders), (SELECT COUNT(*) FROM orders_item))"));
    }

    [Fact]
    public async Task Orders_at_the_same_moment_cannot_oversell()
    {
        var mug = await AddProduct("Mug", 12m, 3);

        var responses = await Task.WhenAll(Enumerable.Range(0, 8).Select(_ =>
            Client.PostAsJsonAsync("/api/orders", new { items = new[] { new { productId = mug, qty = 1 } } })));

        Assert.Equal(3, responses.Count(r => r.StatusCode == HttpStatusCode.Created));
        Assert.Equal(5, responses.Count(r => r.StatusCode == HttpStatusCode.Conflict));
        Assert.Equal("0", await Stock(mug));
    }

    [Fact]
    public async Task An_inactive_or_unknown_product_is_refused()
    {
        var old = await AddProduct("Old mug", 12m, 10, available: false);

        foreach (var id in new[] { old, 999999 })
        {
            var response = await Client.PostAsJsonAsync("/api/orders", new { items = new[] { new { productId = id, qty = 1 } } });
            Assert.Equal(HttpStatusCode.BadRequest, response.StatusCode);
        }

        Assert.Equal("10", await Stock(old));
    }

    [Theory]
    [InlineData("""{}""")]
    [InlineData("""{"items":[]}""")]
    [InlineData("""{"items":[{"productId":1,"qty":0}]}""")]
    [InlineData("""{"items":[{"productId":1,"qty":-2}]}""")]
    [InlineData("""{"items":[{"productId":1,"qty":1}],"discount":-5}""")]
    [InlineData("""{"items":[{"productId":1,"qty":1}],"discount":"5abc"}""")]
    [InlineData("""{"items":[null]}""")]
    public async Task Bad_input_is_a_400(string json)
    {
        StringContent Body() => new(json, null, "application/json");
        var mug = await AddProduct("Mug", 12m, 10);
        var order = await Create(new { items = new[] { new { productId = mug, qty = 1 } } });

        Assert.Equal(HttpStatusCode.BadRequest, (await Client.PostAsync("/api/orders", Body())).StatusCode);
        Assert.Equal(HttpStatusCode.BadRequest, (await Client.PutAsync($"/api/orders/{order.Id}", Body())).StatusCode);
    }

    [Fact]
    public async Task Update_swaps_the_lines_and_moves_the_stock()
    {
        var mug = await AddProduct("Mug", 12m, 10);
        var cup = await AddProduct("Cup", 5m, 10);
        var order = await Create(new { items = new[] { new { productId = mug, qty = 4 } } });

        var response = await Client.PutAsJsonAsync($"/api/orders/{order.Id}", new { customerName = "Ben", paid = true, items = new[] { new { productId = mug, qty = 1 }, new { productId = cup, qty = 2 } } });
        var updated = await response.Content.ReadFromJsonAsync<OrderDto>();

        Assert.Equal((22m, true, "Ben", order.BillNo), (updated!.Gross, updated.Paid, updated.CustomerName, updated.BillNo));
        Assert.Equal(("9", "8"), (await Stock(mug), await Stock(cup)));
        Assert.Equal("2", await Factory.Raw($"SELECT COUNT(*) FROM orders_item WHERE order_id = {order.Id}"));
    }

    [Fact]
    public async Task Update_keeps_the_rate_a_line_was_sold_at_even_when_the_product_is_gone()
    {
        var mug = await AddProduct("Mug", 12m, 10);
        var cup = await AddProduct("Cup", 5m, 10);
        var order = await Create(new { items = new[] { new { productId = mug, qty = 1 }, new { productId = cup, qty = 1 } } });
        await Factory.Db(db => db.Database.ExecuteSqlAsync($"UPDATE products SET price = '99.00' WHERE id = {mug}"));
        await Factory.Db(db => db.Products.Where(p => p.Id == cup).ExecuteDeleteAsync());

        var response = await Client.PutAsJsonAsync($"/api/orders/{order.Id}", new { items = new[] { new { productId = mug, qty = 2 }, new { productId = cup, qty = 1 } } });
        var updated = await response.Content.ReadFromJsonAsync<OrderDto>();

        Assert.Equal([12m, 5m], updated!.Items.Select(i => i.Rate));
        Assert.False(updated.Paid); // not sent, so unchanged
    }

    [Fact]
    public async Task Update_without_enough_stock_changes_nothing()
    {
        var mug = await AddProduct("Mug", 12m, 10);
        var order = await Create(new { items = new[] { new { productId = mug, qty = 4 } } });

        var response = await Client.PutAsJsonAsync($"/api/orders/{order.Id}", new { paid = true, items = new[] { new { productId = mug, qty = 11 } } });

        Assert.Equal(HttpStatusCode.Conflict, response.StatusCode);
        Assert.Equal("6", await Stock(mug));
        Assert.Equal("2|4", await Factory.Raw($"SELECT CONCAT_WS('|', o.paid_status, i.qty) FROM orders o JOIN orders_item i ON i.order_id = o.id WHERE o.id = {order.Id}"));
    }

    [Fact]
    public async Task Edits_at_the_same_moment_give_the_old_lines_back_once()
    {
        var mug = await AddProduct("Mug", 12m, 10);
        var order = await Create(new { items = new[] { new { productId = mug, qty = 5 } } });

        var responses = await Task.WhenAll(Enumerable.Range(0, 6).Select(_ =>
            Client.PutAsJsonAsync($"/api/orders/{order.Id}", new { items = new[] { new { productId = mug, qty = 2 } } })));

        Assert.All(responses, r => Assert.Equal(HttpStatusCode.OK, r.StatusCode));
        Assert.Equal("8", await Stock(mug));
        Assert.Equal("1", await Factory.Raw($"SELECT COUNT(*) FROM orders_item WHERE order_id = {order.Id}"));
    }

    [Fact]
    public async Task An_unknown_order_is_a_404()
    {
        Assert.Equal(HttpStatusCode.NotFound, (await Client.GetAsync("/api/orders/999")).StatusCode);
        Assert.Equal(HttpStatusCode.NotFound, (await Client.PutAsJsonAsync("/api/orders/999", new { items = new[] { new { productId = 1, qty = 1 } } })).StatusCode);
    }

    [Fact]
    public async Task List_is_newest_first_with_filters()
    {
        var mug = await AddProduct("Mug", 12m, 10);
        var line = new[] { new { productId = mug, qty = 1 } };
        var ana = await Create(new { customerName = "Ana", items = line });
        var ben = await Create(new { customerName = "Ben", items = line });
        await Client.PutAsJsonAsync($"/api/orders/{ana.Id}", new { customerName = "Ana", paid = true, items = line });

        async Task<int[]> Ids(string query) =>
            [.. (await Client.GetFromJsonAsync<PagedResult<OrderSummaryDto>>($"/api/orders?{query}"))!.Items.Select(o => o.Id)];

        Assert.Equal([ben.Id, ana.Id], await Ids(""));
        Assert.Equal([ana.Id], await Ids("paid=true"));
        Assert.Equal([ben.Id], await Ids("paid=false"));
        Assert.Equal([ben.Id], await Ids("search=ben"));
        Assert.Equal([ana.Id], await Ids($"search={ana.BillNo}&paid=true"));
        Assert.Equal([ana.Id], await Ids("page=2&pageSize=1"));
    }
}
