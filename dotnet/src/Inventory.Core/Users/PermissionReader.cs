using Inventory.Core.Data;
using Microsoft.EntityFrameworkCore;

namespace Inventory.Core.Users;

/// <summary>Reads what a user may do from their group, fresh every time (ADR 20261217-load-permissions-per-request).</summary>
public class PermissionReader(StockDbContext db)
{
    /// <summary>The user's permission keys. Empty for an unknown user or one without a group.</summary>
    public async Task<IReadOnlyList<string>> ForUserAsync(int userId, CancellationToken ct = default)
    {
        // A user has one group. If there are more rows, the oldest counts.
        var serialized = await (
            from member in db.UserGroups
            join user in db.Users on member.UserId equals user.Id
            join grp in db.Groups on member.GroupId equals grp.Id
            where member.UserId == userId
            orderby member.Id
            select grp.Permission).FirstOrDefaultAsync(ct);

        return PhpStringArray.Read(serialized);
    }
}
