namespace Inventory.Core.Users;

/// <summary>The permission keys of the PHP app (Model_groups::PERMISSION_TABLE).</summary>
public static class Permissions
{
    public const string ViewBrand = "viewBrand";
    public const string CreateBrand = "createBrand";
    public const string UpdateBrand = "updateBrand";
    public const string DeleteBrand = "deleteBrand";
    public const string ViewProduct = "viewProduct";
    public const string ViewOrder = "viewOrder";
    public const string CreateOrder = "createOrder";
    public const string UpdateOrder = "updateOrder";

    /// <summary>The keys the API uses. Add a key here when an endpoint first needs it.</summary>
    public static readonly IReadOnlyList<string> All =
        [ViewBrand, CreateBrand, UpdateBrand, DeleteBrand, ViewProduct, ViewOrder, CreateOrder, UpdateOrder];
}
