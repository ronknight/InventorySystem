using System.Collections.Concurrent;
using Microsoft.Extensions.AI;

namespace Inventory.Tests.Search;

/// <summary>
/// Stands in for the model: each topic is one number in the vector, and words about the same topic
/// raise the same number. So "present" finds "gift" here too, with the same answer every time.
/// </summary>
public sealed class FakeEmbeddings : IEmbeddingGenerator<string, Embedding<float>>
{
    private static readonly string[][] Topics = [["gift", "present"], ["tea", "teapot", "mug"], ["bag", "shopping"], ["lamp", "light"]];

    /// <summary>Every text the model was asked about.</summary>
    public ConcurrentQueue<string> Asked { get; } = new();

    public Exception? Failure { get; set; }

    public Task<GeneratedEmbeddings<Embedding<float>>> GenerateAsync(
        IEnumerable<string> values, EmbeddingGenerationOptions? options = null, CancellationToken cancellationToken = default)
    {
        cancellationToken.ThrowIfCancellationRequested();
        if (Failure is not null)
        {
            throw Failure;
        }

        var result = new GeneratedEmbeddings<Embedding<float>>();
        foreach (var text in values)
        {
            Asked.Enqueue(text);
            var words = text.ToLowerInvariant().Split([' ', '.', ',', ':'], StringSplitOptions.RemoveEmptyEntries);
            // The extra 0.1 keeps a text about nothing from being all zeros, which has no direction.
            result.Add(new Embedding<float>(Topics.Select(t => (float)words.Count(t.Contains)).Append(0.1f).ToArray()));
        }

        return Task.FromResult(result);
    }

    public object? GetService(Type serviceType, object? serviceKey = null) => null;

    public void Dispose()
    {
    }
}
