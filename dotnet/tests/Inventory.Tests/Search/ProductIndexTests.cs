using Inventory.Core.Search;

namespace Inventory.Tests.Search;

public class ProductIndexTests
{
    private readonly FakeEmbeddings _model = new();
    private readonly ProductIndex _index;

    public ProductIndexTests() => _index = new ProductIndex(_model, new EmbeddingPrefixes("doc: ", "query: "));

    private async Task<int[]> Rank(string query, Dictionary<int, string> texts, int limit = 10) =>
        [.. (await _index.RankAsync(query, texts, limit)).Select(m => m.Id)];

    [Fact]
    public async Task Closest_in_meaning_comes_first_and_the_limit_holds()
    {
        var texts = new Dictionary<int, string> { [1] = "Tea mug", [2] = "Baby gift", [3] = "Gift bag" };

        var ids = await Rank("present", texts, limit: 2);

        Assert.Equal([2, 3], ids);
    }

    [Fact]
    public async Task Texts_and_queries_get_their_own_prefix()
    {
        await Rank("present", new() { [1] = "Gift" });

        Assert.Equal(["query: present", "doc: Gift"], _model.Asked);
    }

    [Fact]
    public async Task Only_new_and_changed_texts_go_to_the_model()
    {
        await Rank("tea", new() { [1] = "Mug", [2] = "Lamp", [3] = "Bag" });
        _model.Asked.Clear();

        var ids = await Rank("tea", new() { [1] = "Mug", [2] = "Teapot", [4] = "Gift" });

        Assert.Equal(["query: tea", "doc: Teapot", "doc: Gift"], _model.Asked);
        Assert.Equal([1, 2, 4], ids); // 3 is gone
    }

    [Fact]
    public async Task Simultaneous_first_searches_embed_the_catalog_once()
    {
        var texts = Enumerable.Range(1, 250).ToDictionary(i => i, i => $"Mug {i}");

        await Task.WhenAll(Enumerable.Range(0, 8).Select(_ => Task.Run(() => Rank("tea", texts))));

        Assert.Equal(250, _model.Asked.Count(t => t.StartsWith("doc: ", StringComparison.Ordinal)));
    }

    [Fact]
    public async Task An_empty_catalog_has_no_matches_and_needs_no_model()
    {
        Assert.Empty(await Rank("tea", []));
        Assert.Empty(_model.Asked);
    }

    [Fact]
    public async Task A_model_that_fails_is_reported_as_unavailable_and_can_recover()
    {
        _model.Failure = new HttpRequestException("connection refused");
        var error = await Assert.ThrowsAsync<AiUnavailableException>(() => Rank("tea", new() { [1] = "Mug" }));
        Assert.Same(_model.Failure, error.InnerException);

        _model.Failure = null;
        Assert.Single(await Rank("tea", new() { [1] = "Mug" }));
    }

    [Fact]
    public async Task A_caller_that_gives_up_is_not_reported_as_a_broken_model() =>
        await Assert.ThrowsAnyAsync<OperationCanceledException>(() =>
            _index.RankAsync("tea", new Dictionary<int, string> { [1] = "Mug" }, 10, new CancellationToken(canceled: true)));
}
