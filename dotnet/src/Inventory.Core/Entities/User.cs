namespace Inventory.Core.Entities;

/// <summary>Only the columns sign-in needs are mapped. The PHP app manages users.</summary>
public class User
{
    public int Id { get; set; }
    public required string Username { get; set; }
    public required string Email { get; set; }

    /// <summary>A PHP password_hash() value (bcrypt, $2y$).</summary>
    public required string PasswordHash { get; set; }
}
