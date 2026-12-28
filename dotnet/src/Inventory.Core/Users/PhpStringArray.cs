using System.Globalization;
using System.Text;

namespace Inventory.Core.Users;

/// <summary>
/// Reads the one shape of PHP serialize() output the app writes: a list of strings, such as
/// a:2:{i:0;s:9:"viewBrand";i:1;s:9:"viewOrder";}. It never creates objects. Anything else,
/// including text that is cut off, gives an empty list, so damaged data grants nothing.
/// </summary>
public static class PhpStringArray
{
    public static IReadOnlyList<string> Read(string? serialized)
    {
        if (string.IsNullOrEmpty(serialized))
        {
            return [];
        }

        // PHP counts string lengths in bytes, not characters.
        var reader = new Reader(Encoding.UTF8.GetBytes(serialized));
        var items = new List<string>();

        if (!reader.Skip("a:") || !reader.Number(':', out var count) || !reader.Skip("{"))
        {
            return [];
        }

        for (var i = 0; i < count; i++)
        {
            if (!reader.Skip("i:") || !reader.Number(';', out _) || !reader.Text(out var item))
            {
                return [];
            }

            items.Add(item);
        }

        return reader.Skip("}") && reader.AtEnd ? items : [];
    }

    private ref struct Reader(ReadOnlySpan<byte> rest)
    {
        private ReadOnlySpan<byte> rest = rest;

        public readonly bool AtEnd => rest.IsEmpty;

        public bool Skip(string expected)
        {
            if (!rest.StartsWith(Encoding.ASCII.GetBytes(expected)))
            {
                return false;
            }

            rest = rest[expected.Length..];
            return true;
        }

        /// <summary>Digits up to and including the end character.</summary>
        public bool Number(char end, out int value)
        {
            value = 0;
            var length = rest.IndexOf((byte)end);
            if (length < 0 || !int.TryParse(rest[..length], NumberStyles.None, CultureInfo.InvariantCulture, out value))
            {
                return false;
            }

            rest = rest[(length + 1)..];
            return true;
        }

        /// <summary>s:LENGTH:"TEXT";</summary>
        public bool Text(out string value)
        {
            value = "";
            if (!Skip("s:") || !Number(':', out var length) || !Skip("\"") || length > rest.Length)
            {
                return false;
            }

            value = Encoding.UTF8.GetString(rest[..length]);
            rest = rest[length..];
            return Skip("\";");
        }
    }
}
