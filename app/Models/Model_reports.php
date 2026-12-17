<?php

namespace App\Models;

/**
 * Ported from CI3 Model_reports. Only paid orders count.
 *
 * CI3 returned every paid order grouped by month and let the controller add
 * them up. Here the model returns the monthly totals directly. Dates are
 * worked out in PHP (orders.date_time is a Unix timestamp string) so they
 * use the same timezone as the rest of the app.
 */
class Model_reports
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /** Paid orders: only the two columns the report needs. */
    private function paidOrders(): array
    {
        return $this->db->table('orders')
            ->select('date_time, gross_amount')
            ->where('paid_status', 1)
            ->get()->getResultArray();
    }

    /** Years that have at least one paid order, newest first. */
    public function getOrderYear(): array
    {
        $years = [];
        foreach ($this->paidOrders() as $order) {
            $years[] = date('Y', (int) $order['date_time']);
        }
        $years = array_values(array_unique($years));
        rsort($years);

        return $years;
    }

    /**
     * Gross amount per month of $year, keyed 'YYYY-MM' for all 12 months
     * (months without paid orders are 0).
     */
    public function getOrderData(int $year): array
    {
        $totals = [];
        for ($m = 1; $m <= 12; $m++) {
            $totals[sprintf('%04d-%02d', $year, $m)] = 0.0;
        }

        foreach ($this->paidOrders() as $order) {
            $key = date('Y-m', (int) $order['date_time']);
            if (isset($totals[$key])) {
                $totals[$key] += (float) $order['gross_amount'];
            }
        }

        // Round so the chart data has no float noise (60143.039999999964).
        return array_map(static fn (float $t) => round($t, 2), $totals);
    }
}
