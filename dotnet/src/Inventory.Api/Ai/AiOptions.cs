using System.ComponentModel.DataAnnotations;

namespace Inventory.Api.Ai;

public enum AiProvider
{
    /// <summary>AI endpoints answer 503; the rest of the API is not affected.</summary>
    None,
    Ollama,
}

/// <summary>The "Ai" section. The defaults suit Ollama on this computer.</summary>
public class AiOptions
{
    public AiProvider Provider { get; init; } = AiProvider.None;

    [Required]
    public Uri Endpoint { get; init; } = new("http://localhost:11434");

    [Required]
    public string EmbeddingModel { get; init; } = "nomic-embed-text";

    /// <summary>The labels nomic-embed-text was trained with. Set both to "" for a model without them.</summary>
    public string DocumentPrefix { get; init; } = "search_document: ";
    public string QueryPrefix { get; init; } = "search_query: ";

    /// <summary>AI requests per user per minute.</summary>
    [Range(1, 10_000)]
    public int RequestsPerMinute { get; init; } = 30;
}
