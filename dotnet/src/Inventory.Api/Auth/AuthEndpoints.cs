using System.ComponentModel.DataAnnotations;
using Inventory.Core.Users;
using Microsoft.AspNetCore.Http.HttpResults;

namespace Inventory.Api.Auth;

public record LoginRequest([Required, StringLength(255)] string Email, [Required, StringLength(255)] string Password);

public record LoginResponse(string AccessToken, string TokenType, DateTimeOffset ExpiresAt);

public static class AuthEndpoints
{
    public static void MapAuth(this IEndpointRouteBuilder app) =>
        app.MapPost("/api/auth/login", Login)
            .WithTags("Auth")
            .WithSummary("Sign in; send the token as \"Authorization: Bearer <token>\"")
            .ProducesValidationProblem()
            .ProducesProblem(StatusCodes.Status401Unauthorized)
            .ProducesProblem(StatusCodes.Status429TooManyRequests)
            .AllowAnonymous()
            .RequireRateLimiting(AuthSetup.LoginLimit);

    private static async Task<Results<Ok<LoginResponse>, ProblemHttpResult>> Login(
        LoginRequest request, SignInService signIn, TokenService tokens, CancellationToken ct)
    {
        var user = await signIn.CheckAsync(request.Email.Trim(), request.Password, ct);
        if (user is null)
        {
            // One message for an unknown email and a wrong password.
            return TypedResults.Problem("Incorrect username/password combination", statusCode: StatusCodes.Status401Unauthorized);
        }

        var token = tokens.Create(user);
        return TypedResults.Ok(new LoginResponse(token.Value, "Bearer", token.ExpiresAt));
    }
}
