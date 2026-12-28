using System.Globalization;
using System.Security.Claims;
using System.Threading.RateLimiting;
using Inventory.Core.Users;
using Microsoft.AspNetCore.Authentication.JwtBearer;
using Microsoft.AspNetCore.Authorization;
using Microsoft.Extensions.Options;
using Microsoft.IdentityModel.JsonWebTokens;
using Microsoft.IdentityModel.Tokens;

namespace Inventory.Api.Auth;

public static class AuthSetup
{
    public const string LoginLimit = "login";

    public static void AddInventoryAuth(this WebApplicationBuilder builder)
    {
        builder.Services.AddOptions<JwtOptions>().BindConfiguration("Jwt").ValidateDataAnnotations().ValidateOnStart();
        builder.Services.AddSingleton<TokenService>();
        builder.Services.AddScoped<SignInService>();

        builder.Services.AddAuthentication(JwtBearerDefaults.AuthenticationScheme).AddJwtBearer();
        builder.Services.AddOptions<JwtBearerOptions>(JwtBearerDefaults.AuthenticationScheme)
            .Configure<IOptions<JwtOptions>>((bearer, jwt) =>
            {
                bearer.MapInboundClaims = false; // keep the short claim names: sub, name
                bearer.TokenValidationParameters = new TokenValidationParameters
                {
                    ValidIssuer = jwt.Value.Issuer,
                    ValidAudience = jwt.Value.Issuer,
                    IssuerSigningKey = jwt.Value.SigningKey,
                    ValidAlgorithms = [SecurityAlgorithms.HmacSha256],
                    ClockSkew = TimeSpan.FromSeconds(30),
                    NameClaimType = JwtRegisteredClaimNames.Name,
                };
            });

        // Fail closed: an endpoint that says nothing about access needs a signed-in user.
        var authorization = builder.Services.AddAuthorizationBuilder()
            .SetFallbackPolicy(new AuthorizationPolicyBuilder().RequireAuthenticatedUser().Build());

        // One policy per permission key, named after it: .RequireAuthorization(Permissions.ViewBrand).
        builder.Services.AddScoped<PermissionReader>();
        builder.Services.AddScoped<IAuthorizationHandler, PermissionHandler>();
        foreach (var key in Permissions.All)
        {
            authorization.AddPolicy(key, policy => policy.RequireAuthenticatedUser().AddRequirements(new PermissionRequirement(key)));
        }

        // As in the PHP app: at most 10 sign-in attempts a minute from one IP address.
        builder.Services.AddRateLimiter(limiter =>
        {
            limiter.RejectionStatusCode = StatusCodes.Status429TooManyRequests;
            limiter.AddPolicy(LoginLimit, context => RateLimitPartition.GetFixedWindowLimiter(
                context.Connection.RemoteIpAddress?.ToString() ?? "unknown",
                _ => new FixedWindowRateLimiterOptions
                {
                    PermitLimit = context.RequestServices.GetRequiredService<IConfiguration>().GetValue("Auth:LoginAttemptsPerMinute", 10),
                    Window = TimeSpan.FromMinutes(1),
                }));
        });
    }

    /// <summary>The signed-in user's id, from the token.</summary>
    public static int Id(this ClaimsPrincipal user) =>
        int.Parse(user.FindFirstValue(JwtRegisteredClaimNames.Sub)
            ?? throw new InvalidOperationException("The token has no sub claim."), CultureInfo.InvariantCulture);
}
