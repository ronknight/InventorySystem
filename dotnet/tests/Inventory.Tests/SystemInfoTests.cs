using Inventory.Core;

namespace Inventory.Tests;

public class SystemInfoTests
{
    [Fact]
    public void Version_is_not_empty()
    {
        ISystemInfo info = new SystemInfo();

        var version = info.Version;

        Assert.False(string.IsNullOrWhiteSpace(version));
    }
}
