using Inventory.Core.Orders;

namespace Inventory.Tests.Orders;

/// <summary>The first five cases are the ones in the PHP app's tests/unit/OrderTotalsTest.php.</summary>
public class OrderCalculatorTests
{
    private static readonly ChargeRates Company = new(Service: 13m, Vat: 10m);

    [Fact]
    public void Adds_service_charge_and_VAT_to_the_lines()
    {
        var totals = OrderCalculator.Totals([36.00m], Company, 0m);

        Assert.Equal(new OrderTotals(36.00m, 13m, 4.68m, 10m, 3.60m, 0m, 44.28m), totals);
    }

    [Fact]
    public void Subtracts_the_discount()
    {
        var totals = OrderCalculator.Totals([20.00m, 16.00m], Company, 1m);

        Assert.Equal((36.00m, 43.28m), (totals.Gross, totals.Net));
    }

    [Fact]
    public void Caps_a_discount_larger_than_the_total()
    {
        var totals = OrderCalculator.Totals([10.00m], Company, 500m);

        Assert.Equal((12.30m, 0m), (totals.Discount, totals.Net));
    }

    [Fact]
    public void Refuses_a_negative_discount() =>
        Assert.Throws<ArgumentOutOfRangeException>(() => OrderCalculator.Totals([10.00m], Company, -5m));

    [Theory]
    [InlineData(0)]
    [InlineData(-3)]
    public void No_charges_when_the_company_has_none(int rate)
    {
        var totals = OrderCalculator.Totals([10.00m], new ChargeRates(rate, rate), 0m);

        Assert.Equal((0m, 0m, 10.00m), (totals.ServiceCharge, totals.VatCharge, totals.Net));
    }

    [Fact]
    public void Half_a_cent_rounds_up_not_to_even()
    {
        // 10% of 0.25 is 0.025: 0.03 here, but 0.02 with .NET's default rounding.
        var totals = OrderCalculator.Totals([0.25m], new ChargeRates(0m, 10m), 0m);

        Assert.Equal(0.03m, totals.VatCharge);
    }

    [Theory]
    [InlineData("0.10", 3, "0.30")]
    [InlineData("1.005", 1, "1.01")]
    [InlineData("2.55", 100, "255.00")]
    public void A_line_is_rate_times_quantity_in_cents(string rate, int qty, string expected) =>
        Assert.Equal(Parse(expected), OrderCalculator.LineAmount(Parse(rate), qty));

    private static decimal Parse(string value) => decimal.Parse(value, System.Globalization.CultureInfo.InvariantCulture);
}
