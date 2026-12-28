using Inventory.Core.Users;

namespace Inventory.Tests.Users;

public class PhpStringArrayTests
{
    [Fact]
    public void Reads_a_list_of_strings() =>
        Assert.Equal(["viewBrand", "viewOrder"], PhpStringArray.Read("""a:2:{i:0;s:9:"viewBrand";i:1;s:9:"viewOrder";}"""));

    [Fact]
    public void Counts_bytes_and_ignores_quotes_inside_the_text() =>
        Assert.Equal(["é\";}", "x"], PhpStringArray.Read("""a:2:{i:0;s:5:"é";}";i:1;s:1:"x";}"""));

    [Theory]
    [InlineData(null)]
    [InlineData("")]
    [InlineData("a:0:{}")]
    [InlineData("N;")]
    [InlineData("viewBrand")]
    [InlineData("""s:9:"viewBrand";""")]
    [InlineData("""a:2:{i:0;s:9:"viewBrand";}""")]                      // fewer items than it says
    [InlineData("""a:1:{i:0;s:9:"viewBrand";""")]                       // cut off
    [InlineData("""a:1:{i:0;s:999:"viewBrand";}""")]                    // length past the end
    [InlineData("""a:1:{i:0;s:4:"viewBrand";}""")]                      // wrong length
    [InlineData("""a:1:{i:0;s:-9:"viewBrand";}""")]
    [InlineData("""a:1:{i:0;s:9:"viewBrand";}trailing""")]
    [InlineData("""a:1:{i:0;O:8:"stdClass":0:{}}""")]                   // an object
    [InlineData("""a:2147483647:{i:0;s:9:"viewBrand";}""")]
    public void Anything_else_grants_nothing(string? serialized) =>
        Assert.Empty(PhpStringArray.Read(serialized));
}
