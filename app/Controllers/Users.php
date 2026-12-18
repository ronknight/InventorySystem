<?php

namespace App\Controllers;

use App\Models\Model_groups;
use App\Models\Model_users;

/**
 * Port of CI3 application/controllers/Users.php: manage users, plus each user's own
 * Profile (read-only) and Setting (edit yourself) pages.
 * Permission checks live on the routes ('permission:<key>').
 *
 * Fixed from CI3:
 * - Username and email must stay unique on edit and on the Setting page too.
 * - The chosen group must exist.
 * - Empty last name / phone are saved as '' and gender as 0 (the columns are NOT NULL).
 * - You can't delete your own account.
 * - Passwords are not trimmed (login doesn't trim them either).
 */
class Users extends BaseController
{
    protected Model_users $users;
    protected Model_groups $groups;

    public function __construct()
    {
        $this->users  = new Model_users();
        $this->groups = new Model_groups();
    }

    /**
     * GET /users — every user except the main admin, with their group.
     */
    public function index()
    {
        $rows = [];
        foreach ($this->users->getUserData() as $user) {
            $rows[] = ['user_info' => $user, 'user_group' => $this->users->getUserGroup($user['id'])];
        }

        return $this->render('users/index', ['page_title' => 'Users', 'user_data' => $rows]);
    }

    /**
     * GET|POST /users/create
     */
    public function create()
    {
        $data = ['page_title' => 'Users', 'group_data' => $this->assignableGroups()];

        if (! $this->request->is('post')) {
            return $this->render('users/create', $data);
        }

        $rules = $this->profileRules() + $this->passwordRules() + [
            'groups' => ['label' => 'Group', 'rules' => 'required|is_natural_no_zero|is_not_unique[groups.id]'],
        ];
        $rules['username']['rules'] .= '|is_unique[users.username]';
        $rules['email']['rules']    .= '|is_unique[users.email]';

        if (! $this->validate($rules)) {
            return $this->render('users/create', $data);
        }

        $groupId = (int) $this->request->getPost('groups');
        if ($blocked = $this->guardUserChange(null, $groupId)) {
            return $blocked;
        }

        $userId = $this->users->create(
            $this->profileData() + ['password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT)],
            $groupId
        );

        if (! $userId) {
            session()->setFlashdata('error', 'Error occurred!!');

            return redirect()->to('users/create');
        }

        session()->setFlashdata('success', 'Successfully created');

        return redirect()->to('users');
    }

    /**
     * GET|POST /users/edit/(:num)
     */
    public function edit($id)
    {
        $id   = (int) $id;
        $user = $this->users->getUserData($id);
        if (! $user) {
            return redirect()->to('users');
        }

        // Your own account is changed on the Setting page, where you can't change your group.
        if ($id === (int) session()->get('id') && ! $this->isSuperAdmin()) {
            session()->setFlashdata('error', 'Use the Setting page to change your own account.');

            return redirect()->to('users');
        }

        $groupId = $this->request->is('post') ? (int) $this->request->getPost('groups') : null;
        if ($blocked = $this->guardUserChange($id, $groupId)) {
            return $blocked;
        }

        $data = [
            'page_title' => 'Users',
            'user_data'  => $user,
            'user_group' => $this->users->getUserGroup($id),
            'group_data' => $this->assignableGroups(),
        ];

        if (! $this->request->is('post')) {
            return $this->render('users/edit', $data);
        }

        $changePassword = $this->passwordGiven();
        $rules          = $this->profileRules() + [
            'groups' => ['label' => 'Group', 'rules' => 'required|is_natural_no_zero|is_not_unique[groups.id]'],
        ] + ($changePassword ? $this->passwordRules() : []);
        $rules['username']['rules'] .= "|is_unique[users.username,id,{$id}]";
        $rules['email']['rules']    .= "|is_unique[users.email,id,{$id}]";

        if (! $this->validate($rules)) {
            return $this->render('users/edit', $data);
        }

        $fields = $this->profileData();
        if ($changePassword) {
            $fields['password'] = password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT);
        }

        if (! $this->users->edit($fields, $id, $groupId)) {
            session()->setFlashdata('error', 'Error occurred!!');

            return redirect()->to('users/edit/' . $id);
        }

        session()->setFlashdata('success', 'Successfully updated');

        return redirect()->to('users');
    }

    /**
     * GET /users/delete/(:num) asks; POST with "confirm" deletes.
     */
    public function delete($id)
    {
        $id = (int) $id;

        if ($blocked = $this->guardUserChange($id)) {
            return $blocked;
        }

        if ($id === (int) session()->get('id')) {
            session()->setFlashdata('error', "You can't delete your own account.");

            return redirect()->to('users');
        }

        if (! $this->request->is('post') || ! $this->request->getPost('confirm')) {
            return $this->render('users/delete', ['page_title' => 'Users', 'id' => $id]);
        }

        if (! $this->users->delete($id)) {
            session()->setFlashdata('error', 'Error occurred!!');

            return redirect()->to('users/delete/' . $id);
        }

        session()->setFlashdata('success', 'Successfully removed');

        return redirect()->to('users');
    }

    /**
     * GET /users/profile — the signed-in user's own details.
     */
    public function profile()
    {
        $id = (int) session()->get('id');

        return $this->render('users/profile', [
            'page_title' => 'Profile',
            'user_data'  => $this->users->getUserData($id),
            'user_group' => $this->users->getUserGroup($id),
        ]);
    }

    /**
     * GET|POST /users/setting — the signed-in user edits their own details (never their group).
     */
    public function setting()
    {
        $id   = (int) session()->get('id');
        $data = [
            'page_title' => 'Setting',
            'user_data'  => $this->users->getUserData($id),
            'user_group' => $this->users->getUserGroup($id),
        ];

        if (! $this->request->is('post')) {
            return $this->render('users/setting', $data);
        }

        $changePassword = $this->passwordGiven();
        $rules          = $this->profileRules() + ($changePassword ? $this->passwordRules() : []);
        $rules['username']['rules'] .= "|is_unique[users.username,id,{$id}]";
        $rules['email']['rules']    .= "|is_unique[users.email,id,{$id}]";

        if (! $this->validate($rules)) {
            return $this->render('users/setting', $data);
        }

        $fields = $this->profileData();
        if ($changePassword) {
            $fields['password'] = password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT);
        }

        // No group here: a user can't change their own group from the settings page.
        if ($this->users->edit($fields, $id)) {
            session()->setFlashdata('success', 'Successfully updated');
        } else {
            session()->setFlashdata('error', 'Error occurred!!');
        }

        return redirect()->to('users/setting');
    }

    /* ------------------------------------------------------------------ */

    /**
     * Only members of the built-in administrator group may touch the main admin account (id 1)
     * or put anyone into the administrator group (id 1). Returns a redirect when blocked.
     */
    /**
     * Stops privilege escalation. A non-administrator can't change user 1, can't
     * change a user whose group has permissions they lack, and can't put anyone in
     * a group with permissions they lack (that includes the Administrator group).
     */
    private function guardUserChange(?int $userId = null, ?int $groupId = null)
    {
        if ($this->isSuperAdmin()) {
            return null;
        }

        $error = null;
        if ($userId === 1) {
            $error = 'Only an administrator can change administrator accounts.';
        } elseif ($userId !== null) {
            $current = $this->users->getUserGroup($userId);
            if ($current && ((int) $current['id'] === 1 || ! $this->canGrant(Model_groups::decodePermissions($current['permission'])))) {
                $error = "This user has permissions you don't have, so you can't change them.";
            }
        }
        if ($error === null && $groupId !== null && ($groupId === 1 || ! $this->canGrant($this->groupPermissions($groupId)))) {
            $error = "You can't put a user in a group with permissions you don't have yourself.";
        }

        if ($error === null) {
            return null;
        }
        session()->setFlashdata('error', $error);

        return redirect()->to('users');
    }

    /** Groups the signed-in user may assign: all of them for an administrator, otherwise only groups within their own rights. */
    private function assignableGroups(): array
    {
        if ($this->isSuperAdmin()) {
            return db_connect()->table('groups')->get()->getResultArray();
        }

        return array_values(array_filter(
            $this->groups->getGroupData(),
            fn (array $g) => $this->canGrant(Model_groups::decodePermissions($g['permission']))
        ));
    }

    private function profileRules(): array
    {
        return [
            'username' => ['label' => 'Username', 'rules' => 'required|min_length[5]|max_length[12]'],
            'email'    => ['label' => 'Email', 'rules' => 'required|valid_email|max_length[255]'],
            'fname'    => ['label' => 'First name', 'rules' => 'required|max_length[255]'],
            'lname'    => ['label' => 'Last name', 'rules' => 'permit_empty|max_length[255]'],
            'phone'    => ['label' => 'Phone', 'rules' => 'permit_empty|max_length[255]'],
            'gender'   => ['label' => 'Gender', 'rules' => 'permit_empty|in_list[1,2]'],
        ];
    }

    private function passwordRules(): array
    {
        return [
            'password'  => ['label' => 'Password', 'rules' => 'required|min_length[8]|max_length[72]'],
            'cpassword' => ['label' => 'Confirm password', 'rules' => 'required|matches[password]'],
        ];
    }

    private function passwordGiven(): bool
    {
        return (string) $this->request->getPost('password') !== '' || (string) $this->request->getPost('cpassword') !== '';
    }

    /**
     * The user columns from the form (users table columns are all NOT NULL).
     */
    private function profileData(): array
    {
        $post = fn (string $k) => trim((string) $this->request->getPost($k));

        return [
            'username'  => $post('username'),
            'email'     => $post('email'),
            'firstname' => $post('fname'),
            'lastname'  => $post('lname'),
            'phone'     => $post('phone'),
            'gender'    => (int) $this->request->getPost('gender'),
        ];
    }
}
