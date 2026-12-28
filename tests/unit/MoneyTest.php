<?php

use App\Libraries\Money;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class MoneyTest extends CIUnitTestCase
{
    public function testLineAmountIsExactInCents(): void
    {
        $this->assertSame(0.30, Money::line('0.10', 3));
        $this->assertSame(255.00, Money::line('2.55', 100));
        $this->assertSame(1.01, Money::line('1.005', 1)); // the price field allows more than two decimals
        $this->assertSame(0.0, Money::line('0', 5));
    }

    public function testPercentRoundsHalfCentsAwayFromZero(): void
    {
        $this->assertSame(14.72, Money::percent(147.15, 10));
        $this->assertSame(-14.72, Money::percent(-147.15, 10));
        $this->assertSame(0.0, Money::percent(147.15, 0));
    }

    /** A quantity can have any number of digits: the order must still get as far as the stock check. */
    public function testAHugeQuantityDoesNotCrash(): void
    {
        $amount = Money::line('12.50', PHP_INT_MAX);

        $this->assertGreaterThan(1e18, $amount);
        $this->assertGreaterThan(1e17, Money::percent($amount, 10));
    }
}
