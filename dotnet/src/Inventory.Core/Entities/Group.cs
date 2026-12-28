namespace Inventory.Core.Entities;

public class Group
{
    public int Id { get; set; }
    public required string Name { get; set; }

    /// <summary>A PHP-serialized list of permission keys; read it with PhpStringArray.</summary>
    public required string Permission { get; set; }
}

public class UserGroup
{
    public int Id { get; set; }
    public int UserId { get; set; }
    public int GroupId { get; set; }
}
