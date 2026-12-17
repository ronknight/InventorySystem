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

        // The posted year must be one the dropdown offers; anything else
        // falls back to the current year (CI3 used the raw POST value).
        $year   = (int) date('Y');
        $posted = (string) $this->request->getPost('select_year');
        if ($posted !== '' && in_array($posted, $years, true)) {
            $year = (int) $posted;
        }

        return $this->render('reports/index', [
            'page_title'       => 'Reports',
            'report_years'     => $years,
            'selected_year'    => $year,
            'company_currency' => (new Model_company())->companyCurrency(),
            'results'          => $model->getOrderData($year),
        ]);
    }
}
