namespace Inventory.Core.Search;

/// <summary>No AI provider is set up, or it didn't answer.</summary>
public class AiUnavailableException(string message, Exception? inner = null) : Exception(message, inner);
