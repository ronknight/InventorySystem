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
}
