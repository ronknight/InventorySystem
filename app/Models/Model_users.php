<?php

namespace App\Models;

/**
 * Port of CI3 application/models/Model_users.php.
 *
 * Fixed from CI3:
 * - create() writes the user and their group link in one transaction.
 * - edit() adds the user_group row when the user had none (CI3 updated nothing and said "ok").
 * - delete() also removes the user's user_group row (CI3 left it behind).
 * - getUserGroup() returns NULL for a user without a group instead of failing.
 */
class Model_users
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * With an id: one user row (or NULL). Without: every user except the main admin (id 1), as in CI3.
     */
    public function getUserData($userId = null)
    {
        if ($userId) {
            return $this->db->table('users')->where('id', $userId)->get()->getRowArray();
        }

        return $this->db->table('users')->where('id !=', 1)->get()->getResultArray();
    }

    /**
     * The user's group row from `groups` (id, group_name, permission), or NULL.
     */
    public function getUserGroup($userId = null): ?array
    {
        if (! $userId) {
            return null;
        }

        $sql = 'SELECT g.* FROM `user_group` ug INNER JOIN `groups` g ON g.id = ug.group_id WHERE ug.user_id = ?';

        return $this->db->query($sql, [$userId])->getRowArray();
    }

    /**
     * Inserts the user and their user_group row together. Returns the new user id, or 0.
     */
    public function create(array $data, $groupId): int
    {
        if (! $data || ! $groupId) {
            return 0;
        }

        $this->db->transStart();
        $this->db->table('users')->insert($data);
        $userId = (int) $this->db->insertID();
        $this->db->table('user_group')->insert(['user_id' => $userId, 'group_id' => (int) $groupId]);
        $this->db->transComplete();

        return $this->db->transStatus() ? $userId : 0;
    }

    /**
     * Updates the user; with $groupId also sets their group (adding the link if missing).
     */
    public function edit(array $data, $id, $groupId = null): bool
    {
        if (! $id) {
            return false;
        }

        $this->db->transStart();

        if ($data) {
            $this->db->table('users')->where('id', $id)->update($data);
        }

        if ($groupId) {
            $link = $this->db->table('user_group');
            if ($link->where('user_id', $id)->countAllResults() > 0) {
                $this->db->table('user_group')->where('user_id', $id)->update(['group_id' => (int) $groupId]);
            } else {
                $this->db->table('user_group')->insert(['user_id' => (int) $id, 'group_id' => (int) $groupId]);
            }
        }

        $this->db->transComplete();

        return $this->db->transStatus();
    }

    /**
     * Deletes the user and their user_group row.
     */
    public function delete($id): bool
    {
        if (! $id) {
            return false;
        }

        $this->db->transStart();
        $this->db->table('user_group')->where('user_id', $id)->delete();
        $this->db->table('users')->where('id', $id)->delete();
        $this->db->transComplete();

        return $this->db->transStatus();
    }

    public function countTotalUsers(): int
    {
        return $this->db->table('users')->countAllResults();
    }
}
