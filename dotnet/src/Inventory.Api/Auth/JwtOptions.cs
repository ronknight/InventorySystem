using System.ComponentModel.DataAnnotations;
using System.Text;
using Microsoft.IdentityModel.Tokens;

namespace Inventory.Api.Auth;

/// <summary>The "Jwt" section of the configuration. The key is a secret: user secrets or an environment variable, never appsettings.json.</summary>
public class JwtOptions
{
    [Required, MinLength(32, ErrorMessage = "Jwt:Key must be at least 32 characters (see README, \"Run the .NET API\").")]
    public string Key { get; init; } = "";

    [Required]
    public string Issuer { get; init; } = "inventory-api";

    [Range(1, 1440)]
    public int Minutes { get; init; } = 60;

    public SymmetricSecurityKey SigningKey => new(Encoding.UTF8.GetBytes(Key));
}
