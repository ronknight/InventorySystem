using System.Globalization;
using Microsoft.EntityFrameworkCore.Storage.ValueConversion;

namespace Inventory.Core.Data;

/// <summary>
/// The schema stores many numbers as text. These converters throw on text that isn't a
/// number, so bad data is noticed instead of being read as 0.
/// Careful: in SQL the column is still text, so don't sort or compare (&lt;, &gt;) on it in LINQ.
/// </summary>
public static class Converters
{
    /// <summary>Money, written with two decimals like the PHP app. The PHP app may leave '' for "none".</summary>
    public static readonly ValueConverter<decimal, string> Money = new(
        v => v.ToString("0.00", CultureInfo.InvariantCulture),
        v => ParseDecimal(v));

    /// <summary>Percentages, written without trailing zeros: 13, 12.5.</summary>
    public static readonly ValueConverter<decimal, string> Rate = new(
        v => v.ToString("0.####", CultureInfo.InvariantCulture),
        v => ParseDecimal(v));

    public static readonly ValueConverter<int, string> WholeNumber = new(
        v => v.ToString(CultureInfo.InvariantCulture),
        v => int.Parse(v, NumberStyles.AllowLeadingSign, CultureInfo.InvariantCulture));

    /// <summary>Dates stored as Unix seconds in a text column.</summary>
    public static readonly ValueConverter<DateTimeOffset, string> UnixTime = new(
        v => v.ToUnixTimeSeconds().ToString(CultureInfo.InvariantCulture),
        v => DateTimeOffset.FromUnixTimeSeconds(long.Parse(v, NumberStyles.AllowLeadingSign, CultureInfo.InvariantCulture)));

    /// <summary>The schema's flags: 1 = yes, 2 = no (active, availability, paid_status).</summary>
    public static readonly ValueConverter<bool, int> OneTwo = new(v => v ? 1 : 2, v => v == 1);

    private static decimal ParseDecimal(string text) =>
        string.IsNullOrWhiteSpace(text)
            ? 0m
            : decimal.Parse(text, NumberStyles.AllowLeadingSign | NumberStyles.AllowDecimalPoint, CultureInfo.InvariantCulture);
}
