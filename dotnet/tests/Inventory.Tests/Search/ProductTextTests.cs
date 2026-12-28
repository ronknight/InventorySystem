using Inventory.Core.Search;

namespace Inventory.Tests.Search;

public class ProductTextTests
{
    private static readonly Dictionary<int, string> Categories = new() { [4] = "Kitchen", [14] = "Gifts" };

    [Theory]
    [InlineData("Mug", "", "[]", "Mug")]
    [InlineData("Mug", "", "[\"4\",\"14\"]", "Mug. Category: Kitchen, Gifts")]
    [InlineData("Mug", "<p>Blue &amp;\n<b>white</b></p>", "[\"4\"]", "Mug. Category: Kitchen. Blue & white")]
    [InlineData("Mug", "<p><br></p>", "[\"99\"]", "Mug")] // empty editor, deleted category
    [InlineData("Mug", "", "", "Mug")]
    [InlineData("Mug", "", "null", "Mug")]
    [InlineData("Mug", "", "[\"x\"]", "Mug")]
    public void Joins_name_categories_and_plain_description(string name, string description, string categoryIds, string expected) =>
        Assert.Equal(expected, ProductText.For(name, description, categoryIds, Categories));

    [Fact]
    public void Long_descriptions_are_cut() =>
        Assert.Equal("Mug. ".Length + 1000, ProductText.For("Mug", new string('a', 5000), "[]", Categories).Length);
}
