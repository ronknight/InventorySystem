<?php

namespace App\Controllers;

use App\Models\Model_company;
use App\Models\Model_reports;

/**
 * Ported from CI3 Reports: paid order totals per month for one year.
 * The route filter checks viewReports.
 */
class Reports extends BaseController
{
    public function index()
    {
        $model = new Model_reports();
        $years = $model->getOrderYear();
        $year  = $this->pickYear((string) $this->request->getPost('select_year'), $years);

        return $this->render('reports/index', [
            'page_title'       => 'Reports',
            'report_years'     => $years,
            'selected_year'    => $year,
            'company_currency' => (new Model_company())->companyCurrency(),
            'results'          => $model->getOrderData($year),
        ]);
    }

    /**
     * GET /reports/export?year=2011: the same monthly totals as a CSV file
     * (opens in Excel; issue #6).
     */
    public function export()
    {
        $model = new Model_reports();
        $year  = $this->pickYear((string) $this->request->getGet('year'), $model->getOrderYear());
        $rows  = $model->getOrderData($year);

        $currency = (new Model_company())->getCompanyData(1)['currency'] ?? '';

        $out = fopen('php://temp', 'r+b');
        fputcsv($out, ['Month', 'Gross amount' . ($currency !== '' ? " ({$currency})" : '')], ',', '"', '');
        foreach ($rows as $month => $total) {
            fputcsv($out, [date('F Y', strtotime($month . '-01')), number_format($total, 2, '.', '')], ',', '"', '');
        }
        fputcsv($out, ['Total', number_format(array_sum($rows), 2, '.', '')], ',', '"', '');
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="paid-sales-' . $year . '.csv"')
            ->setBody($csv);
    }

    /**
     * The requested year must be one the dropdown offers; anything else
     * falls back to the current year (CI3 used the raw POST value).
     */
    private function pickYear(string $requested, array $years): int
    {
        return ($requested !== '' && in_array($requested, $years, true)) ? (int) $requested : (int) date('Y');
    }
}
