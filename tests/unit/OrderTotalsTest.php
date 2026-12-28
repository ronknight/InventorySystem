<?php

use App\Models\Model_orders;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Model_orders::calculateTotals is pure arithmetic, so it needs no database.
 *
 * @internal
 */
final class OrderTotalsTest extends CIUnitTestCase
{
    private const COMPANY = ['service_charge_value' => '13', 'vat_charge_value' => '10'];

    private function items(string ...$amounts): array
    {
        return array_map(static fn ($a) => ['amount' => $a], $amounts);
    }

    public function testAddsServiceChargeAndVatToTheLines(): void
    {
        $totals = (new Model_orders())->calculateTotals($this->items('36.00'), '', self::COMPANY);

        $this->assertSame('36.00', $totals['gross_amount']);
        $this->assertSame('4.68', $totals['service_charge']); // 13% of 36
        $this->assertSame('3.60', $totals['vat_charge']);     // 10% of 36
        $this->assertSame('44.28', $totals['net_amount']);
    }

    public function testSubtractsTheDiscount(): void
    {
        $totals = (new Model_orders())->calculateTotals($this->items('20.00', '16.00'), '1', self::COMPANY);

        $this->assertSame('36.00', $totals['gross_amount']);
        $this->assertSame('43.28', $totals['net_amount']);
    }

    public function testCapsADiscountLargerThanTheTotal(): void
    {
        $totals = (new Model_orders())->calculateTotals($this->items('10.00'), '500', self::COMPANY);

        $this->assertSame('0.00', $totals['net_amount']);
        $this->assertEqualsWithDelta(12.30, $totals['discount'], 0.001);
    }

    public function testRefusesANegativeDiscount(): void
    {
        $this->assertNull((new Model_orders())->calculateTotals($this->items('10.00'), '-5', self::COMPANY));
    }

    public function testRefusesADiscountThatIsNotANumber(): void
    {
        $this->assertNull((new Model_orders())->calculateTotals($this->items('10.00'), '5abc', self::COMPANY));
    }

    public function testNoChargesWhenTheCompanyHasNone(): void
    {
        $totals = (new Model_orders())->calculateTotals($this->items('10.00'), '', ['service_charge_value' => '', 'vat_charge_value' => '0']);

        $this->assertSame(0, $totals['service_charge']);
        $this->assertSame(0, $totals['vat_charge']);
        $this->assertSame('10.00', $totals['net_amount']);
    }

    /**
     * Exact half cents. As floats some of these land just below the half (147.15 / 100 * 10 is
     * 14.714999...), so round() gave a cent less on PHP 8.4 than on 8.2.
     */
    public function testHalfCentsRoundUpOnEveryPhpVersion(): void
    {
        $orders = new Model_orders();

        foreach (['147.15' => '14.72', '287.45' => '28.75', '145.25' => '14.53', '78.75' => '7.88', '179.05' => '17.91'] as $gross => $vat) {
            $this->assertSame($vat, $orders->calculateTotals($this->items((string) $gross), '', self::COMPANY)['vat_charge'], "VAT on {$gross}");
        }
    }

    public function testChargesAreExactForEveryAmountUpTo200(): void
    {
        $orders = new Model_orders();
        $wrong  = [];

        for ($cents = 1; $cents <= 20000; $cents++) {
            $totals = $orders->calculateTotals($this->items(sprintf('%d.%02d', intdiv($cents, 100), $cents % 100)), '', self::COMPANY);
            // Whole numbers only, so there is nothing to drift.
            $service = intdiv($cents * 13 + 50, 100);
            $vat     = intdiv($cents * 10 + 50, 100);

            if ((int) round($totals['service_charge'] * 100) !== $service
                || (int) round($totals['vat_charge'] * 100) !== $vat
                || (int) round($totals['net_amount'] * 100) !== $cents + $service + $vat) {
                $wrong[] = $cents;
            }
        }

        $this->assertSame([], $wrong);
    }

    public function testARateCanHaveDecimals(): void
    {
        $totals = (new Model_orders())->calculateTotals($this->items('10.20'), '', ['service_charge_value' => '12.5', 'vat_charge_value' => '']);

        $this->assertSame('1.28', $totals['service_charge']); // 1.275
    }
}
