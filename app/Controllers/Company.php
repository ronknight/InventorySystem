<?php

namespace App\Controllers;

use App\Models\Model_company;

/**
 * Port of CI3 application/controllers/Company.php: one form for the single company row (id 1).
 * Route: GET|POST /company with 'permission:updateCompany'.
 *
 * Fixed from CI3:
 * - Charges must be whole percentages from 0 to 100 (they feed the order totals).
 * - Currency must be one of the known codes.
 */
class Company extends BaseController
{
    public function index()
    {
        $company = new Model_company();

        $data = [
            'page_title'       => 'Company',
            'company_data'     => $company->getCompanyData(1) ?? [],
            'currency_symbols' => Model_company::CURRENCY_SYMBOLS,
        ];

        if (! $this->request->is('post')) {
            return $this->render('company/index', $data);
        }

        $rules = [
            'company_name'         => ['label' => 'Company name', 'rules' => 'required|max_length[255]'],
            'service_charge_value' => ['label' => 'Charge Amount', 'rules' => 'permit_empty|integer|greater_than_equal_to[0]|less_than_equal_to[100]'],
            'vat_charge_value'     => ['label' => 'Vat Charge', 'rules' => 'permit_empty|integer|greater_than_equal_to[0]|less_than_equal_to[100]'],
            'address'              => ['label' => 'Address', 'rules' => 'required|max_length[255]'],
            'phone'                => ['label' => 'Phone', 'rules' => 'permit_empty|max_length[255]'],
            'country'              => ['label' => 'Country', 'rules' => 'permit_empty|max_length[255]'],
            'message'              => ['label' => 'Message', 'rules' => 'required'],
            'currency'             => ['label' => 'Currency', 'rules' => 'required|in_list[' . implode(',', array_keys(Model_company::CURRENCY_SYMBOLS)) . ']'],
        ];

        if (! $this->validate($rules)) {
            return $this->render('company/index', $data);
        }

        $post = fn (string $k) => trim((string) $this->request->getPost($k));

        $updated = $company->update([
            'company_name'         => $post('company_name'),
            'service_charge_value' => $post('service_charge_value'),
            'vat_charge_value'     => $post('vat_charge_value'),
            'address'              => $post('address'),
            'phone'                => $post('phone'),
            'country'              => $post('country'),
            'message'              => $post('message'),
            'currency'             => $post('currency'),
        ], 1);

        session()->setFlashdata($updated ? 'success' : 'error', $updated ? 'Successfully updated' : 'Error occurred!!');

        return redirect()->to('company');
    }
}
