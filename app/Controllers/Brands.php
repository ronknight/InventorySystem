<?php

namespace App\Controllers;

use App\Models\Model_brands;

/**
 * Port of CI3 application/controllers/Brands.php. The pattern for Category, Stores and Attributes.
 *
 * Differences from CI3:
 * - No permission checks in here: each route has 'permission:<key>' (see Routes.php).
 * - JSON goes out with $this->response->setJSON(), not echo json_encode().
 * - The edit button needs updateBrand (CI3 showed it for viewBrand, but the edit modal needs updateBrand).
 */
class Brands extends BaseController
{
    protected Model_brands $brands;

    public function __construct()
    {
        $this->brands = new Model_brands();
    }

    /**
     * GET /brands — the page; the table fills itself from fetchBrandData.
     */
    public function index()
    {
        return $this->render('brands/index', ['page_title' => 'Brands']);
    }

    /**
     * GET /brands/fetchBrandData — rows for DataTables: [name, status label, buttons].
     */
    public function fetchBrandData()
    {
        $result = ['data' => []];

        foreach ($this->brands->getBrandData() as $brand) {
            $id      = (int) $brand['id'];
            $buttons = '';

            if (in_array('updateBrand', $this->permissions, true)) {
                $buttons .= '<button type="button" class="btn btn-default" onclick="editBrand(' . $id . ')" data-toggle="modal" data-target="#editBrandModal"><i class="fa fa-pencil"></i></button>';
            }

            if (in_array('deleteBrand', $this->permissions, true)) {
                $buttons .= ' <button type="button" class="btn btn-default" onclick="removeBrand(' . $id . ')" data-toggle="modal" data-target="#removeBrandModal"><i class="fa fa-trash"></i></button>';
            }

            $status = ((int) $brand['active'] === 1)
                ? '<span class="label label-success">Active</span>'
                : '<span class="label label-warning">Inactive</span>';

            $result['data'][] = [esc($brand['name']), $status, $buttons];
        }

        return $this->response->setJSON($result);
    }

    /**
     * POST /brands/fetchBrandDataById/(:num) — one brand for the edit modal.
     */
    public function fetchBrandDataById($id)
    {
        return $this->response->setJSON($this->brands->getBrandData((int) $id) ?? []);
    }

    /**
     * POST /brands/create
     */
    public function create()
    {
        $rules = [
            'brand_name' => ['label' => 'Brand name', 'rules' => 'required|max_length[255]'],
            'active'     => ['label' => 'Active', 'rules' => 'required|in_list[1,2]'],
        ];

        if (! $this->validate($rules)) {
            return $this->response->setJSON(['success' => false, 'messages' => $this->fieldErrors($rules)]);
        }

        $created = $this->brands->create([
            'name'   => trim((string) $this->request->getPost('brand_name')),
            'active' => (int) $this->request->getPost('active'),
        ]);

        return $this->response->setJSON($created
            ? ['success' => true, 'messages' => 'Succesfully created']
            : ['success' => false, 'messages' => 'Error in the database while creating the brand information']);
    }

    /**
     * POST /brands/update/(:num)
     */
    public function update($id)
    {
        $rules = [
            'edit_brand_name' => ['label' => 'Brand name', 'rules' => 'required|max_length[255]'],
            'edit_active'     => ['label' => 'Active', 'rules' => 'required|in_list[1,2]'],
        ];

        if (! $this->validate($rules)) {
            return $this->response->setJSON(['success' => false, 'messages' => $this->fieldErrors($rules)]);
        }

        $updated = $this->brands->update([
            'name'   => trim((string) $this->request->getPost('edit_brand_name')),
            'active' => (int) $this->request->getPost('edit_active'),
        ], (int) $id);

        return $this->response->setJSON($updated
            ? ['success' => true, 'messages' => 'Succesfully updated']
            : ['success' => false, 'messages' => 'Error in the database while updated the brand information']);
    }

    /**
     * POST /brands/remove  (brand_id in the body)
     */
    public function remove()
    {
        $brandId = (int) $this->request->getPost('brand_id');

        if (! $brandId) {
            return $this->response->setJSON(['success' => false, 'messages' => 'Refersh the page again!!']);
        }

        return $this->response->setJSON($this->brands->remove($brandId)
            ? ['success' => true, 'messages' => 'Successfully removed']
            : ['success' => false, 'messages' => 'Error in the database while removing the brand information']);
    }

    /**
     * Validation errors in the shape the CI3 page script expects:
     * one entry per field, '<p class="text-danger">…</p>' or '' when the field is fine
     * (CI3: form_error($key) with set_error_delimiters).
     */
    private function fieldErrors(array $rules): array
    {
        $messages = [];

        foreach (array_keys($rules) as $field) {
            $error            = $this->validator->getError($field);
            $messages[$field] = $error === '' ? '' : '<p class="text-danger">' . esc($error) . '</p>';
        }

        return $messages;
    }
}
