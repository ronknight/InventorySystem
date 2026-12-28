using System.Globalization;
using Inventory.Core.Users;
using Microsoft.AspNetCore.Authorization;
using Microsoft.IdentityModel.JsonWebTokens;

namespace Inventory.Api.Auth;

public record PermissionRequirement(string Key) : IAuthorizationRequirement;

/// <summary>Allows the request when the user's group has the permission key. Doing nothing here means 403.</summary>
public class PermissionHandler(PermissionReader permissions) : AuthorizationHandler<PermissionRequirement>
{
    protected override async Task HandleRequirementAsync(AuthorizationHandlerContext context, PermissionRequirement requirement)
    {
        var sub = context.User.FindFirst(JwtRegisteredClaimNames.Sub)?.Value;

        if (int.TryParse(sub, NumberStyles.None, CultureInfo.InvariantCulture, out var userId)
            && (await permissions.ForUserAsync(userId)).Contains(requirement.Key))
        {
            context.Succeed(requirement);
        }
    }
}
