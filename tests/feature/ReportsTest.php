<?php

use Tests\Support\AppTestCase;

/**
 * The paid-sales report and its CSV export.
 *
 * @internal
 */
final class ReportsTest extends AppTestCase
{
    /** A paid order for $net in the given month (orders.date_time is a Unix timestamp). */
    private function paidOrder(string $net, int $year, int $month, int $paid = 1): void
    {
        $this->db->table('orders')->insert([
            'bill_no' => 'BILPR-' . bin2hex(random_bytes(2)), 'customer_name' => 'Ann', 'customer_address' => '', 'customer_phone' => '',
            'date_time' => (string) mktime(12, 0, 0, $month, 15, $year),
            'gross_amount' => $net, 'service_charge_rate' => '0', 'service_charge' => '0', 'vat_charge_rate' => '0', 'vat_charge' => '0',
            'net_amount' => $net, 'discount' => '0', 'paid_status' => $paid, 'user_id' => 1,
        ]);
    }

    public function testTheReportCountsOnlyPaidOrders(): void
    {
        $this->paidOrder('60.00', 2025, 3);
        $this->paidOrder('999.00', 2025, 3, 2); // unpaid

        $result = $this->asAdmin()->post('reports', ['select_year' => '2025']);

        $result->assertOK();
        $result->assertSee('March 2025');
        $result->assertSee('60.00');
        $result->assertDontSee('999.00');
    }

    public function testCsvExportHasEveryMonthAndATotal(): void
    {
        $this->paidOrder('60.00', 2025, 3);
        $this->paidOrder('40.50', 2025, 11);

        $result = $this->asAdmin()->get('reports/export?year=2025');

        $result->assertOK();
        $result->assertHeader('Content-Type', 'text/csv; charset=utf-8');
        $this->assertStringContainsString('paid-sales-2025.csv', $result->response()->getHeaderLine('Content-Disposition'));

        $lines = array_map(static fn ($line) => str_getcsv($line, ',', '"', ''), explode("\n", trim((string) $result->response()->getBody())));
        $this->assertSame(['Month', 'Gross amount (USD)'], $lines[0]);
        $this->assertCount(14, $lines); // header, 12 months, total
        $this->assertSame(['March 2025', '60.00'], $lines[3]);
        $this->assertSame(['Total', '100.50'], $lines[13]);
    }

    public function testAnUnknownYearFallsBackToThisYear(): void
    {
        $result = $this->asAdmin()->get('reports/export?year=1999');

        $this->assertStringContainsString('paid-sales-' . date('Y') . '.csv', $result->response()->getHeaderLine('Content-Disposition'));
    }

    public function testNeedsTheViewReportsPermission(): void
    {
        $user = $this->makeUser('noreport', $this->makeGroup('No reports', ['viewProfile']));

        $this->asUser($user)->get('reports/export')->assertRedirectTo('dashboard');
    }
}
