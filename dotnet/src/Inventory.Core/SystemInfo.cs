using System.Reflection;

namespace Inventory.Core;

/// <summary>Reads the version of the program that was started (the entry assembly).</summary>
public sealed class SystemInfo : ISystemInfo
{
    public string Version { get; } =
        (Assembly.GetEntryAssembly() ?? typeof(SystemInfo).Assembly).GetName().Version?.ToString(3) ?? "unknown";
}
