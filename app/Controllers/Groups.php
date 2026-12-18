<?php

namespace App\Controllers;

use App\Models\Model_groups;

/**
 * Port of CI3 application/controllers/Groups.php: classic forms (no AJAX), flash messages.
 * Permission checks live on the routes ('permission:<key>').
 *
 * Fixed from CI3:
 * - Only known permission keys are saved (Model_groups::PERMISSION_TABLE is the allow-list).
 * - A group with two or more users can no longer be deleted (CI3 only checked for exactly one).
 * - The edit form unserializes with allowed_classes => false (CI3 did it in the view, unsafely).
 */
class Groups extends BaseController
{
    protected Model_groups $groups;

    public function __construct()
    {
        $this->groups = new Model_groups();
    }

    /**
     * GET /groups
     */
    public function index()
    {
        return $this->render('groups/index', [
            'page_title'  => 'Groups',
            'groups_data' => $this->groups->getGroupData(),
        ]);
    }

    /**
     * GET|POST /groups/create
     */
    public function create()
    {
        $data = ['page_title' => 'Groups', 'checked' => []];

        if (! $this->request->is('post')) {
            return $this->render('groups/create', $data);
        }

        if (! $this->validate(['group_name' => ['label' => 'Group name', 'rules' => 'required|max_length[255]']])) {
            // Keep the boxes the user ticked.
            $data['checked'] = Model_groups::cleanPermissions($this->request->getPost('permission'));

            return $this->render('groups/create', $data);
        }

        $permissions = Model_groups::cleanPermissions($this->request->getPost('permission'));
        if (! $this->canGrant($permissions)) {
            session()->setFlashdata('error', "You can't give a group permissions you don't have yourself.");
            $data['checked'] = $permissions;

            return $this->render('groups/create', $data);
        }

        $created = $this->groups->create([
            'group_name' => trim((string) $this->request->getPost('group_name')),
            'permission' => serialize($permissions),
        ]);

        if (! $created) {
            session()->setFlashdata('error', 'Error occurred!!');

            return redirect()->to('groups/create');
        }

        session()->setFlashdata('success', 'Successfully created');

        return redirect()->to('groups');
    }

    /**
     * GET|POST /groups/edit/(:num)
     */
    public function edit($id)
    {
        $id = (int) $id;

        // The built-in administrator group can only be changed by an administrator.
        if ($id === 1 && ! $this->isSuperAdmin()) {
            return redirect()->to('groups');
        }

        $group = $this->groups->getGroupData($id);
        if (! $group) {
            return redirect()->to('groups');
        }

        if ($blocked = $this->guardGroup($id, Model_groups::decodePermissions($group['permission']))) {
            return $blocked;
        }

        $data = [
            'page_title' => 'Groups',
            'group_data' => $group,
            'checked'    => Model_groups::decodePermissions($group['permission']),
        ];

        if (! $this->request->is('post')) {
            return $this->render('groups/edit', $data);
        }

        if (! $this->validate(['group_name' => ['label' => 'Group name', 'rules' => 'required|max_length[255]']])) {
            $data['checked'] = Model_groups::cleanPermissions($this->request->getPost('permission'));

            return $this->render('groups/edit', $data);
        }

        $permissions = Model_groups::cleanPermissions($this->request->getPost('permission'));
        if (! $this->canGrant($permissions)) {
            session()->setFlashdata('error', "You can't give a group permissions you don't have yourself.");
            $data['checked'] = $permissions;

            return $this->render('groups/edit', $data);
        }

        $updated = $this->groups->edit([
            'group_name' => trim((string) $this->request->getPost('group_name')),
            'permission' => serialize($permissions),
        ], $id);

        if (! $updated) {
            session()->setFlashdata('error', 'Error occurred!!');

            return redirect()->to('groups/edit/' . $id);
        }

        session()->setFlashdata('success', 'Successfully updated');

        return redirect()->to('groups');
    }

    /**
     * GET /groups/delete/(:num) asks; POST with "confirm" deletes.
     */
    public function delete($id)
    {
        $id = (int) $id;

        if ($id === 1 && ! $this->isSuperAdmin()) {
            return redirect()->to('groups');
        }

        if ($blocked = $this->guardGroup($id, $this->groupPermissions($id))) {
            return $blocked;
        }

        if (! $this->request->is('post') || ! $this->request->getPost('confirm')) {
            return $this->render('groups/delete', ['page_title' => 'Groups', 'id' => $id]);
        }

        if ($this->groups->existInUserGroup($id)) {
            session()->setFlashdata('error', 'Group exists in the users');

            return redirect()->to('groups');
        }

        if (! $this->groups->delete($id)) {
            session()->setFlashdata('error', 'Error occurred!!');

            return redirect()->to('groups/delete/' . $id);
        }

        session()->setFlashdata('success', 'Successfully removed');

        return redirect()->to('groups');
    }

    /**
     * Non-administrators can't change their own group, or a group that holds
     * permissions they don't have (both would let them raise their own rights).
     */
    private function guardGroup(int $id, array $currentPermissions)
    {
        if ($this->isSuperAdmin()) {
            return null;
        }

        if ($id === $this->ownGroupId()) {
            session()->setFlashdata('error', "You can't change your own group. Ask an administrator.");

            return redirect()->to('groups');
        }

        if (! $this->canGrant($currentPermissions)) {
            session()->setFlashdata('error', "This group has permissions you don't have, so you can't change it.");

            return redirect()->to('groups');
        }

        return null;
    }
}
