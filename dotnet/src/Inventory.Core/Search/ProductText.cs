using System.Net;
using System.Text.Json;
using System.Text.RegularExpressions;

namespace Inventory.Core.Search;

/// <summary>The words about a product that the model gets to see.</summary>
public static partial class ProductText
{
    private const int MaxDescription = 1000; // models cut off long texts anyway

    public static string For(string name, string description, string categoryIds, IReadOnlyDictionary<int, string> categoryNames)
    {
        var parts = new List<string> { Clean(name) };

        var categories = Ids(categoryIds).Select(id => categoryNames.GetValueOrDefault(id)).OfType<string>().ToList();
        if (categories.Count > 0)
        {
            parts.Add("Category: " + string.Join(", ", categories));
        }

        var about = Clean(description);
        if (about.Length > 0)
        {
            parts.Add(about.Length > MaxDescription ? about[..MaxDescription] : about);
        }

        return string.Join(". ", parts);
    }

    /// <summary>The PHP form's editor saves descriptions as HTML.</summary>
    private static string Clean(string text) =>
        Spaces().Replace(WebUtility.HtmlDecode(Tags().Replace(text, " ")), " ").Trim();

    /// <summary>category_id is a JSON array of text ids, e.g. ["4","12"]. Anything else counts as no category.</summary>
    private static IEnumerable<int> Ids(string json)
    {
        try
        {
            return [.. (JsonSerializer.Deserialize<string[]>(json) ?? []).Select(id => int.TryParse(id, out var number) ? number : 0)];
        }
        catch (JsonException)
        {
            return [];
        }
    }

    [GeneratedRegex("<[^>]*>")]
    private static partial Regex Tags();

    [GeneratedRegex(@"\s+")]
    private static partial Regex Spaces();
}
