using System.Numerics.Tensors;
using Microsoft.Extensions.AI;

namespace Inventory.Core.Search;

/// <summary>Some models are trained with a label in front of each text, and find less without it.</summary>
public record EmbeddingPrefixes(string Document, string Query);

/// <summary>
/// The product texts as vectors, in memory. One instance for the whole app; it starts empty and
/// only asks the model about texts it hasn't seen, so a change made in the PHP app costs one text.
/// </summary>
public class ProductIndex(IEmbeddingGenerator<string, Embedding<float>> model, EmbeddingPrefixes prefixes)
{
    private const int BatchSize = 100;

    private readonly SemaphoreSlim _updating = new(1, 1);
    private readonly Dictionary<int, (string Text, float[] Vector)> _entries = [];

    /// <summary>The ids of the products closest in meaning to the query, best first.</summary>
    /// <param name="texts">Every product there is now: id and text.</param>
    public async Task<IReadOnlyList<(int Id, float Score)>> RankAsync(
        string query, IReadOnlyDictionary<int, string> texts, int limit, CancellationToken ct = default)
    {
        if (texts.Count == 0)
        {
            return [];
        }

        var target = (await Embed([prefixes.Query + query], ct))[0];

        // One update at a time: two first searches must not both embed the whole catalog.
        await _updating.WaitAsync(ct);
        try
        {
            await Update(texts, ct);

            return [.. _entries
                .Select(e => (Id: e.Key, Score: TensorPrimitives.CosineSimilarity(target, e.Value.Vector)))
                .OrderByDescending(m => m.Score).ThenBy(m => m.Id)
                .Take(limit)];
        }
        finally
        {
            _updating.Release();
        }
    }

    private async Task Update(IReadOnlyDictionary<int, string> texts, CancellationToken ct)
    {
        foreach (var gone in _entries.Keys.Where(id => !texts.ContainsKey(id)).ToList())
        {
            _entries.Remove(gone);
        }

        var changed = texts.Where(t => !_entries.TryGetValue(t.Key, out var entry) || entry.Text != t.Value);
        foreach (var batch in changed.ToList().Chunk(BatchSize))
        {
            // Saved batch by batch, so a search that is cancelled halfway doesn't start over next time.
            var vectors = await Embed([.. batch.Select(t => prefixes.Document + t.Value)], ct);
            for (var i = 0; i < batch.Length; i++)
            {
                _entries[batch[i].Key] = (batch[i].Value, vectors[i]);
            }
        }
    }

    private async Task<float[][]> Embed(string[] texts, CancellationToken ct)
    {
        try
        {
            var embeddings = await model.GenerateAsync(texts, cancellationToken: ct);
            return embeddings.Count == texts.Length
                ? [.. embeddings.Select(e => e.Vector.ToArray())]
                : throw new AiUnavailableException($"The model returned {embeddings.Count} vectors for {texts.Length} texts.");
        }
        catch (Exception e) when (e is not AiUnavailableException && !ct.IsCancellationRequested)
        {
            // Each provider throws its own exception types; callers only need to know there is no answer.
            throw new AiUnavailableException("The embedding model didn't answer.", e);
        }
    }
}
