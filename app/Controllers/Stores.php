<?php

namespace App\Controllers;

use App\Models\Model_stores;

/**
 * Port of CI3 application/controllers/Stores.php, following the Brands pattern.
 * Permission checks live on the routes ('permission:<key>'), not in here.
 */
class Stores extends BaseController
{
    protected Model_stores $stores;

    public function __construct()
    {
        $this->stores = new Model_stores();
    }

    /**
     * GET /stores — the page; the table fills itself from fetchStoresData.
     */
    public function index()
    {
        return $this->render('stores/index', ['page_title' => 'Stores']);
    }

    /**
     * GET /stores/fetchStoresData — rows for DataTables: [name, status label, buttons].
     */
    public function fetchStoresData()
    {
        $result = ['data' => []];
        // Same rule as the <th>Action</th> in the view, so the column counts always match.
        $showActions = $this->can('updateStore') || $this->can('deleteStore');

        foreach ($this->stores->getStoresData() as $row) {
            $id      = (int) $row['id'];
            $buttons = '';

            if ($this->can('updateStore')) {
                $buttons .= '<button type="button" class="btn btn-default" onclick="editFunc(' . $id . ')" data-toggle="modal" data-target="#editModal"><i class="fa fa-pencil"></i></button>';
            }

            if ($this->can('deleteStore')) {
                $buttons .= ' <button type="button" class="btn btn-default" onclick="removeFunc(' . $id . ')" data-toggle="modal" data-target="#removeModal"><i class="fa fa-trash"></i></button>';
            }

            $status = ((int) $row['active'] === 1)
                ? '<span class="label label-success">Active</span>'
                : '<span class="label label-warning">Inactive</span>';

            $cells = [esc($row['name']), $status];
            if ($showActions) {
                $cells[] = $buttons;
            }
            $result['data'][] = $cells;
        }

        return $this->response->setJSON($result);
    }

    /**
     * POST /stores/fetchStoresDataById/(:num) — one store for the edit modal.
     */
    public function fetchStoresDataById($id)
    {
        return $this->response->setJSON($this->stores->getStoresData((int) $id) ?? []);
    }

    /**
     * POST /stores/create
     */
    public function create()
    {
        $rules = [
            'store_name' => ['label' => 'Store name', 'rules' => 'required|max_length[255]'],
            'active'     => ['label' => 'Active', 'rules' => 'required|in_list[1,2]'],
        ];

        if (! $this->validate($rules)) {
            return $this->response->setJSON(['success' => false, 'messages' => $this->fieldErrors($rules)]);
        }

        $created = $this->stores->create([
            'name'   => trim((string) $this->request->getPost('store_name')),
            'active' => (int) $this->request->getPost('active'),
        ]);

        return $this->response->setJSON($created
            ? ['success' => true, 'messages' => 'Succesfully created']
            : ['success' => false, 'messages' => 'Error in the database while creating the store information']);
    }

    /**
     * POST /stores/update/(:num)
     */
    public function update($id)
    {
        $rules = [
            'edit_store_name' => ['label' => 'Store name', 'rules' => 'required|max_length[255]'],
            'edit_active'     => ['label' => 'Active', 'rules' => 'required|in_list[1,2]'],
        ];

        if (! $this->validate($rules)) {
            return $this->response->setJSON(['success' => false, 'messages' => $this->fieldErrors($rules)]);
        }

        $updated = $this->stores->update([
            'name'   => trim((string) $this->request->getPost('edit_store_name')),
            'active' => (int) $this->request->getPost('edit_active'),
        ], (int) $id);

        return $this->response->setJSON($updated
            ? ['success' => true, 'messages' => 'Succesfully updated']
            : ['success' => false, 'messages' => 'Error in the database while updated the store information']);
    }

    /**
     * POST /stores/remove  (store_id in the body)
     */
    public function remove()
    {
        $storeId = (int) $this->request->getPost('store_id');

        if (! $storeId) {
            return $this->response->setJSON(['success' => false, 'messages' => 'Refersh the page again!!']);
        }

        return $this->response->setJSON($this->stores->remove($storeId)
            ? ['success' => true, 'messages' => 'Successfully removed']
            : ['success' => false, 'messages' => 'Error in the database while removing the store information']);
    }
}
