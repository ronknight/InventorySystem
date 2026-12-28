using Inventory.Core.Data;
using Inventory.Core.Entities;
using Microsoft.EntityFrameworkCore;

namespace Inventory.Core.Users;

/// <summary>Checks an email and password against the `users` table, like Model_auth in the PHP app.</summary>
public class SignInService(StockDbContext db)
{
    // A hash of a random throwaway string, the one the PHP app uses. Checking it for unknown emails
    // makes them take as long as a wrong password, so timing doesn't reveal which emails exist.
    private const string DummyHash = "$2y$12$hQWaFyOh5jrUvUuO2.yE4.Nn33MQAHurdHgzsLS133BxeYoUaxl7i";

    /// <returns>The user, or null when the email is unknown, shared by several users, or the password is wrong.</returns>
    public async Task<User?> CheckAsync(string email, string password, CancellationToken ct = default)
    {
        var matches = await db.Users.AsNoTracking().Where(u => u.Email == email).OrderBy(u => u.Id).Take(2).ToListAsync(ct);
        var user = matches.Count == 1 ? matches[0] : null;

        return Verify(password, user?.PasswordHash ?? DummyHash) ? user : null;
    }

    private static bool Verify(string password, string hash)
    {
        try
        {
            return BCrypt.Net.BCrypt.Verify(password, hash);
        }
        catch (BCrypt.Net.SaltParseException)
        {
            return false; // not a bcrypt hash
        }
    }
}
