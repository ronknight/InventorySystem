namespace Inventory.Core.Orders;

/// <summary>The company's charge rates, in percent.</summary>
public record ChargeRates(decimal Service, decimal Vat);

public record OrderTotals(
    decimal Gross,
    decimal ServiceRate,
    decimal ServiceCharge,
    decimal VatRate,
    decimal VatCharge,
    decimal Discount,
    decimal Net);

/// <summary>
/// The money rules for an order, the same as Model_orders::calculateTotals in the PHP app.
/// Every step is rounded to cents, halves away from zero (PHP's round(); .NET's default is to even).
/// </summary>
public static class OrderCalculator
{
    public static decimal LineAmount(decimal rate, int qty) => Cents(rate * qty);

    /// <summary>Service charge and VAT are both worked out on the gross. A discount above the total is capped at it.</summary>
    /// <exception cref="ArgumentOutOfRangeException">The discount is negative.</exception>
    public static OrderTotals Totals(IEnumerable<decimal> lineAmounts, ChargeRates rates, decimal discount)
    {
        ArgumentOutOfRangeException.ThrowIfNegative(discount);

        var serviceRate = Math.Max(rates.Service, 0m);
        var vatRate = Math.Max(rates.Vat, 0m);

        var gross = Cents(lineAmounts.Sum());
        var service = Cents(gross * serviceRate / 100m);
        var vat = Cents(gross * vatRate / 100m);
        var total = gross + service + vat;
        var capped = Math.Min(Cents(discount), total);

        return new OrderTotals(gross, serviceRate, service, vatRate, vat, capped, total - capped);
    }

    public static decimal Cents(decimal value) => Math.Round(value, 2, MidpointRounding.AwayFromZero);
}
