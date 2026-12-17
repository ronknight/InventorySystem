<?php

namespace App\Controllers;

use App\Models\Model_category;

/**
 * Port of CI3 application/controllers/Category.php, following the Brands pattern.
 * Permission checks live on the routes ('permission:<key>'), not in here.
 */
class Category extends BaseController
{
    protected Model_category $category;

    public function __construct()
    {
        $this->category = new Model_category();
    }

    /**
     * GET /category — the page; the table fills itself from fetchCategoryData.
     */
    public function index()
    {
        return $this->render('category/index', ['page_title' => 'Category']);
    }

    /**
     * GET /category/fetchCategoryData — rows for DataTables: [name, status label, buttons].
     */
    public function fetchCategoryData()
    {
        $result = ['data' => []];
        // Same rule as the <th>Action</th> in the view, so the column counts always match.
        $showActions = $this->can('updateCategory') || $this->can('deleteCategory');

        foreach ($this->category->getCategoryData() as $row) {
            $id      = (int) $row['id'];
            $buttons = '';

            if ($this->can('updateCategory')) {
                $buttons .= '<button type="button" class="btn btn-default" onclick="editFunc(' . $id . ')" data-toggle="modal" data-target="#editModal"><i class="fa fa-pencil"></i></button>';
            }

            if ($this->can('deleteCategory')) {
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
     * POST /category/fetchCategoryDataById/(:num) — one category for the edit modal.
     */
    public function fetchCategoryDataById($id)
    {
        return $this->response->setJSON($this->category->getCategoryData((int) $id) ?? []);
    }

    /**
     * POST /category/create
     */
    public function create()
    {
        $rules = [
            'category_name' => ['label' => 'Category name', 'rules' => 'required|max_length[255]'],
            'active'     => ['label' => 'Active', 'rules' => 'required|in_list[1,2]'],
        ];

        if (! $this->validate($rules)) {
            return $this->response->setJSON(['success' => false, 'messages' => $this->fieldErrors($rules)]);
        }

        $created = $this->category->create([
            'name'   => trim((string) $this->request->getPost('category_name')),
            'active' => (int) $this->request->getPost('active'),
        ]);

        return $this->response->setJSON($created
            ? ['success' => true, 'messages' => 'Succesfully created']
            : ['success' => false, 'messages' => 'Error in the database while creating the category information']);
    }

    /**
     * POST /category/update/(:num)
     */
    public function update($id)
    {
        $rules = [
            'edit_category_name' => ['label' => 'Category name', 'rules' => 'required|max_length[255]'],
            'edit_active'     => ['label' => 'Active', 'rules' => 'required|in_list[1,2]'],
        ];

        if (! $this->validate($rules)) {
            return $this->response->setJSON(['success' => false, 'messages' => $this->fieldErrors($rules)]);
        }

        $updated = $this->category->update([
            'name'   => trim((string) $this->request->getPost('edit_category_name')),
            'active' => (int) $this->request->getPost('edit_active'),
        ], (int) $id);

        return $this->response->setJSON($updated
            ? ['success' => true, 'messages' => 'Succesfully updated']
            : ['success' => false, 'messages' => 'Error in the database while updated the category information']);
    }

    /**
     * POST /category/remove  (category_id in the body)
     */
    public function remove()
    {
        $categoryId = (int) $this->request->getPost('category_id');

        if (! $categoryId) {
            return $this->response->setJSON(['success' => false, 'messages' => 'Refersh the page again!!']);
        }

        return $this->response->setJSON($this->category->remove($categoryId)
            ? ['success' => true, 'messages' => 'Successfully removed']
            : ['success' => false, 'messages' => 'Error in the database while removing the category information']);
    }
}
