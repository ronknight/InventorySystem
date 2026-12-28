namespace Inventory.Core;

/// <summary>Facts about the running application.</summary>
public interface ISystemInfo
{
    string Version { get; }
}
