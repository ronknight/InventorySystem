using System.Net;
using System.Net.Http.Json;
using Inventory.Core.Users;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Routing;
using Microsoft.EntityFrameworkCore;
using Microsoft.Extensions.DependencyInjection;

namespace Inventory.Tests.Api;

public class PermissionTests(ApiFactory factory) : ApiTest(factory)
{
    /// <summary>Adds user 50 in group 50, whose permission column holds these keys as PHP writes them.</summary>
    private async Task<HttpClient> UserWith(params string[] keys)
    {
        var serialized = $"a:{keys.Length}:{{{string.Concat(keys.Select((k, i) => $"i:{i};s:{k.Length}:\"{k}\";"))}}}";
        await Factory.Db(db => db.Database.ExecuteSqlAsync($"INSERT INTO `groups` (id, group_name, permission) VALUES (50, 'Test', {serialized})"));
        await Factory.Db(db => db.Database.ExecuteSqlAsync($"INSERT INTO users (id, username, password, email, firstname, lastname, phone, gender) VALUES (50, 'tess', '', 't@example.com', '', '', '', 1)"));
        await Factory.Db(db => db.Database.ExecuteSqlAsync($"INSERT INTO user_group (user_id, group_id) VALUES (50, 50)"));
        return Factory.ClientFor(50);
    }

    [Fact]
    public async Task The_administrator_group_from_stock_sql_has_every_key_the_API_uses()
    {
        var keys = await Factory.Db(db => new PermissionReader(db).ForUserAsync(1));

        Assert.Equal(36, keys.Count);
        Assert.Subset(keys.ToHashSet(), Permissions.All.ToHashSet());
    }

    [Fact]
    public async Task A_key_opens_its_own_action_and_no_other()
    {
        var viewer = await UserWith("viewBrand");

        Assert.Equal(HttpStatusCode.OK, (await viewer.GetAsync("/api/brands")).StatusCode);

        HttpResponseMessage[] refused =
        [
            await viewer.PostAsJsonAsync("/api/brands", new { name = "X", active = true }),
            await viewer.PutAsJsonAsync("/api/brands/4", new { name = "X", active = true }),
            await viewer.DeleteAsync("/api/brands/4"),
            await viewer.GetAsync("/api/products"),
            await viewer.GetAsync("/api/orders"),
        ];
        Assert.All(refused, r => Assert.Equal(HttpStatusCode.Forbidden, r.StatusCode));
        Assert.All(refused, r => Assert.Equal("application/problem+json", r.Content.Headers.ContentType?.MediaType));
        Assert.Equal("ABC Inc.", await Factory.Raw("SELECT name FROM brands WHERE id = 4"));
    }

    [Fact]
    public async Task Taking_a_permission_away_works_on_the_next_request_with_the_same_token()
    {
        var user = await UserWith("viewBrand");
        Assert.Equal(HttpStatusCode.OK, (await user.GetAsync("/api/brands")).StatusCode);

        await Factory.Db(db => db.Database.ExecuteSqlAsync($"UPDATE `groups` SET permission = 'a:0:{{}}' WHERE id = 50"));

        Assert.Equal(HttpStatusCode.Forbidden, (await user.GetAsync("/api/brands")).StatusCode);
    }

    [Fact]
    public async Task A_deleted_user_with_a_valid_token_may_do_nothing()
    {
        var user = await UserWith("viewBrand");
        await Factory.Db(db => db.Database.ExecuteSqlAsync($"DELETE FROM users WHERE id = 50"));

        Assert.Equal(HttpStatusCode.Forbidden, (await user.GetAsync("/api/brands")).StatusCode);
    }

    [Fact]
    public void Every_endpoint_except_health_and_login_names_a_permission()
    {
        var open = Factory.Services.GetRequiredService<EndpointDataSource>().Endpoints.OfType<RouteEndpoint>()
            .Where(e => !e.Metadata.GetOrderedMetadata<IAuthorizeData>().Any(a => a.Policy is not null && Permissions.All.Contains(a.Policy)))
            .Select(e => e.RoutePattern.RawText);

        Assert.Equal(["/api/auth/login", "/health"], open.Order());
    }
}
