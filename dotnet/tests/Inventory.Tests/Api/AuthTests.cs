using System.Net;
using System.Net.Http.Headers;
using System.Net.Http.Json;
using System.Text;
using Inventory.Api.Auth;
using Microsoft.AspNetCore.Hosting;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.Testing;
using Microsoft.IdentityModel.JsonWebTokens;
using Microsoft.IdentityModel.Tokens;

namespace Inventory.Tests.Api;

public class AuthTests(ApiFactory factory) : ApiTest(factory)
{
    private readonly HttpClient anonymous = factory.CreateClient();

    private Task<HttpResponseMessage> Login(string email, string password) =>
        anonymous.PostAsJsonAsync("/api/auth/login", new { email, password });

    private async Task<HttpStatusCode> StatusWith(string token)
    {
        using var request = new HttpRequestMessage(HttpMethod.Get, "/api/brands");
        request.Headers.Authorization = new AuthenticationHeaderValue("Bearer", token);
        return (await anonymous.SendAsync(request)).StatusCode;
    }

    [Fact]
    public async Task A_password_hashed_by_PHP_signs_in_and_the_token_works()
    {
        var response = await Login(" admin@admin.com ", "password");

        Assert.Equal(HttpStatusCode.OK, response.StatusCode);
        var login = await response.Content.ReadFromJsonAsync<LoginResponse>();
        Assert.Equal(HttpStatusCode.OK, await StatusWith(login!.AccessToken));
        var token = new JsonWebToken(login.AccessToken);
        Assert.Equal(("1", "admin"), (token.Subject, token.GetClaim("name").Value));
        Assert.InRange(login.ExpiresAt - DateTimeOffset.UtcNow, TimeSpan.FromMinutes(59), TimeSpan.FromMinutes(61));
    }

    [Fact]
    public async Task An_unknown_email_and_a_wrong_password_get_the_same_answer()
    {
        var unknown = await Login("nobody@example.com", "password");
        var wrong = await Login("admin@admin.com", "wrong");
        var tooLong = await Login("admin@admin.com", new string('é', 200));

        Assert.All([unknown, wrong, tooLong], r => Assert.Equal(HttpStatusCode.Unauthorized, r.StatusCode));
        Assert.Equal((await unknown.Content.ReadFromJsonAsync<ProblemDetails>())!.Detail, (await wrong.Content.ReadFromJsonAsync<ProblemDetails>())!.Detail);
    }

    [Fact]
    public async Task Missing_fields_are_a_400() =>
        Assert.Equal(HttpStatusCode.BadRequest, (await anonymous.PostAsJsonAsync("/api/auth/login", new { email = "" })).StatusCode);

    [Fact]
    public async Task Without_a_token_only_health_and_login_answer()
    {
        Assert.Equal(HttpStatusCode.OK, (await anonymous.GetAsync("/health")).StatusCode);

        foreach (var path in new[] { "/api/brands", "/api/products", "/api/orders", "/api/orders/1", "/no/such/page" })
        {
            var response = await anonymous.GetAsync(path);
            Assert.Equal(HttpStatusCode.Unauthorized, response.StatusCode);
            Assert.Equal("application/problem+json", response.Content.Headers.ContentType?.MediaType);
        }
    }

    [Theory]
    [InlineData("another-key-another-key-another-key-another", "inventory-api", 10)] // signed by someone else
    [InlineData(ApiFactory.JwtKey, "another-api", 10)]                                // meant for another service
    [InlineData(ApiFactory.JwtKey, "inventory-api", -5)]                              // expired
    public async Task A_token_that_is_forged_misdirected_or_expired_is_refused(string key, string audience, int minutes)
    {
        var token = new JsonWebTokenHandler().CreateToken(new SecurityTokenDescriptor
        {
            Issuer = "inventory-api",
            Audience = audience,
            NotBefore = DateTime.UtcNow.AddHours(-1),
            Expires = DateTime.UtcNow.AddMinutes(minutes),
            Claims = new Dictionary<string, object> { ["sub"] = "1" },
            SigningCredentials = new SigningCredentials(new SymmetricSecurityKey(Encoding.UTF8.GetBytes(key)), SecurityAlgorithms.HmacSha256),
        });

        Assert.Equal(HttpStatusCode.Unauthorized, await StatusWith(token));
    }

    [Fact]
    public async Task Too_many_attempts_are_a_429()
    {
        using var strict = Factory.WithWebHostBuilder(b => b.UseSetting("Auth:LoginAttemptsPerMinute", "2"));
        var client = strict.CreateClient();

        var codes = new List<HttpStatusCode>();
        for (var i = 0; i < 3; i++)
        {
            codes.Add((await client.PostAsJsonAsync("/api/auth/login", new { email = "admin@admin.com", password = "wrong" })).StatusCode);
        }

        Assert.Equal([HttpStatusCode.Unauthorized, HttpStatusCode.Unauthorized, HttpStatusCode.TooManyRequests], codes);
    }

    [Fact]
    public void The_app_refuses_to_start_without_a_real_key()
    {
        using var broken = Factory.WithWebHostBuilder(b => b.UseSetting("Jwt:Key", "short"));

        Assert.ThrowsAny<Exception>(() => broken.CreateClient());
    }

    [Fact]
    public async Task An_order_belongs_to_the_user_in_the_token()
    {
        var mug = await AddProduct("Mug", 12m, 10);

        await Client.PostAsJsonAsync("/api/orders", new { userId = 99, items = new[] { new { productId = mug, qty = 1 } } });

        Assert.Equal("1", await Factory.Raw("SELECT user_id FROM orders"));
    }
}
