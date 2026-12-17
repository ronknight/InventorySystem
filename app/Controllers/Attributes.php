<?php

namespace App\Controllers;

use App\Models\Model_attributes;

/**
 * Port of CI3 application/controllers/Attributes.php, following the Brands pattern,
 * plus the values sub-page (addvalue/(:num)).
 *
 * Permission checks live on the routes ('permission:<key>'), not in here.
 * Fixed from CI3: the add value, edit and delete buttons were shown to everyone; they now
 * follow viewAttribute / updateAttribute / deleteAttribute.
 */
class Attributes extends BaseController
{
    protected Model_attributes $attributes;

    public function __construct()
    {
        $this->attributes = new Model_attributes();
    }

    /* ---------------------------------------------------------------------
     * Attributes
     * ------------------------------------------------------------------- */

    /**
     * GET /attributes — the page; the table fills itself from fetchAttributeData.
     */
    public function index()
    {
        return $this->render('attributes/index', ['page_title' => 'Attributes']);
    }

    /**
     * GET /attributes/fetchAttributeData — rows: [name, value count, status, buttons].
     * The Action column is always there: "Add Value" only needs viewAttribute, which the route requires.
     */
    public function fetchAttributeData()
    {
        $result = ['data' => []];

        foreach ($this->attributes->getAttributeData() as $row) {
            $id = (int) $row['id'];

            $buttons = '<a href="' . base_url('attributes/addvalue/' . $id) . '" class="btn btn-default"><i class="fa fa-plus"></i> Add Value</a>';

            if ($this->can('updateAttribute')) {
                $buttons .= ' <button type="button" class="btn btn-default" onclick="editFunc(' . $id . ')" data-toggle="modal" data-target="#editModal"><i class="fa fa-pencil"></i></button>';
            }

            if ($this->can('deleteAttribute')) {
                $buttons .= ' <button type="button" class="btn btn-default" onclick="removeFunc(' . $id . ')" data-toggle="modal" data-target="#removeModal"><i class="fa fa-trash"></i></button>';
            }

            $status = ((int) $row['active'] === 1)
                ? '<span class="label label-success">Active</span>'
                : '<span class="label label-warning">Inactive</span>';

            $result['data'][] = [
                esc($row['name']),
                $this->attributes->countAttributeValue($id),
                $status,
                $buttons,
            ];
        }

        return $this->response->setJSON($result);
    }

    /**
     * POST /attributes/fetchAttributeDataById/(:num) — one attribute for the edit modal.
     */
    public function fetchAttributeDataById($id)
    {
        return $this->response->setJSON($this->attributes->getAttributeData((int) $id) ?? []);
    }

    /**
     * POST /attributes/create
     */
    public function create()
    {
        $rules = [
            'attribute_name' => ['label' => 'Attribute name', 'rules' => 'required|max_length[255]'],
            'active'         => ['label' => 'Active', 'rules' => 'required|in_list[1,2]'],
        ];

        if (! $this->validate($rules)) {
            return $this->response->setJSON(['success' => false, 'messages' => $this->fieldErrors($rules)]);
        }

        $created = $this->attributes->create([
            'name'   => trim((string) $this->request->getPost('attribute_name')),
            'active' => (int) $this->request->getPost('active'),
        ]);

        return $this->response->setJSON($created
            ? ['success' => true, 'messages' => 'Succesfully created']
            : ['success' => false, 'messages' => 'Error in the database while creating the attribute information']);
    }

    /**
     * POST /attributes/update/(:num)
     */
    public function update($id)
    {
        $rules = [
            'edit_attribute_name' => ['label' => 'Attribute name', 'rules' => 'required|max_length[255]'],
            'edit_active'         => ['label' => 'Active', 'rules' => 'required|in_list[1,2]'],
        ];

        if (! $this->validate($rules)) {
            return $this->response->setJSON(['success' => false, 'messages' => $this->fieldErrors($rules)]);
        }

        $updated = $this->attributes->update([
            'name'   => trim((string) $this->request->getPost('edit_attribute_name')),
            'active' => (int) $this->request->getPost('edit_active'),
        ], (int) $id);

        return $this->response->setJSON($updated
            ? ['success' => true, 'messages' => 'Succesfully updated']
            : ['success' => false, 'messages' => 'Error in the database while updated the attribute information']);
    }

    /**
     * POST /attributes/remove  (attribute_id in the body)
     */
    public function remove()
    {
        $attributeId = (int) $this->request->getPost('attribute_id');

        if (! $attributeId) {
            return $this->response->setJSON(['success' => false, 'messages' => 'Refersh the page again!!']);
        }

        return $this->response->setJSON($this->attributes->remove($attributeId)
            ? ['success' => true, 'messages' => 'Successfully removed']
            : ['success' => false, 'messages' => 'Error in the database while removing the attribute information']);
    }

    /* ---------------------------------------------------------------------
     * Attribute values (sub-page)
     * ------------------------------------------------------------------- */

    /**
     * GET /attributes/addvalue/(:num) — the values page for one attribute.
     */
    public function addvalue($attributeId)
    {
        $attribute = $this->attributes->getAttributeData((int) $attributeId);

        if (! $attribute) {
            return redirect()->to('attributes');
        }

        return $this->render('attributes/addvalue', [
            'page_title'     => 'Attributes',
            'attribute_data' => $attribute,
        ]);
    }

    /**
     * GET /attributes/fetchAttributeValueData/(:num) — rows: [value, buttons?] for one attribute.
     */
    public function fetchAttributeValueData($attributeParentId)
    {
        $result = ['data' => []];
        // Same rule as the <th>Action</th> in addvalue.php, so the column counts always match.
        $showActions = $this->can('updateAttribute') || $this->can('deleteAttribute');

        foreach ($this->attributes->getAttributeValueData((int) $attributeParentId) as $row) {
            $id      = (int) $row['id'];
            $buttons = '';

            if ($this->can('updateAttribute')) {
                $buttons .= '<button type="button" class="btn btn-default" onclick="editFunc(' . $id . ')" data-toggle="modal" data-target="#editModal"><i class="fa fa-pencil"></i></button>';
            }

            if ($this->can('deleteAttribute')) {
                $buttons .= ' <button type="button" class="btn btn-default" onclick="removeFunc(' . $id . ')" data-toggle="modal" data-target="#removeModal"><i class="fa fa-trash"></i></button>';
            }

            $cells = [esc($row['value'])];
            if ($showActions) {
                $cells[] = $buttons;
            }
            $result['data'][] = $cells;
        }

        return $this->response->setJSON($result);
    }

    /**
     * POST /attributes/fetchAttributeValueById/(:num) — one value for the edit modal.
     */
    public function fetchAttributeValueById($id)
    {
        return $this->response->setJSON($this->attributes->getAttributeValueById((int) $id) ?? []);
    }

    /**
     * POST /attributes/createValue  (attribute_parent_id in the body)
     */
    public function createValue()
    {
        $rules = [
            'attribute_value_name' => ['label' => 'Attribute value', 'rules' => 'required|max_length[255]'],
            // New in CI4: the parent must be a real attribute.
            'attribute_parent_id'  => ['label' => 'Attribute', 'rules' => 'required|is_natural_no_zero|is_not_unique[attributes.id]'],
        ];

        if (! $this->validate($rules)) {
            return $this->response->setJSON(['success' => false, 'messages' => $this->fieldErrors($rules)]);
        }

        $created = $this->attributes->createValue([
            'value'               => trim((string) $this->request->getPost('attribute_value_name')),
            'attribute_parent_id' => (int) $this->request->getPost('attribute_parent_id'),
        ]);

        return $this->response->setJSON($created
            ? ['success' => true, 'messages' => 'Succesfully created']
            : ['success' => false, 'messages' => 'Error in the database while creating the attribute value']);
    }

    /**
     * POST /attributes/updateValue/(:num)
     */
    public function updateValue($id)
    {
        $rules = [
            'edit_attribute_value_name' => ['label' => 'Attribute value', 'rules' => 'required|max_length[255]'],
            'attribute_parent_id'       => ['label' => 'Attribute', 'rules' => 'required|is_natural_no_zero|is_not_unique[attributes.id]'],
        ];

        if (! $this->validate($rules)) {
            return $this->response->setJSON(['success' => false, 'messages' => $this->fieldErrors($rules)]);
        }

        $updated = $this->attributes->updateValue([
            'value'               => trim((string) $this->request->getPost('edit_attribute_value_name')),
            'attribute_parent_id' => (int) $this->request->getPost('attribute_parent_id'),
        ], (int) $id);

        return $this->response->setJSON($updated
            ? ['success' => true, 'messages' => 'Succesfully updated']
            : ['success' => false, 'messages' => 'Error in the database while updated the attribute value']);
    }

    /**
     * POST /attributes/removeValue  (attribute_value_id in the body)
     */
    public function removeValue()
    {
        $valueId = (int) $this->request->getPost('attribute_value_id');

        if (! $valueId) {
            return $this->response->setJSON(['success' => false, 'messages' => 'Refersh the page again!!']);
        }

        return $this->response->setJSON($this->attributes->removeValue($valueId)
            ? ['success' => true, 'messages' => 'Successfully removed']
            : ['success' => false, 'messages' => 'Error in the database while removing the attribute value']);
    }
}
