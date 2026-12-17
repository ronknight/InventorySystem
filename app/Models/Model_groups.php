<?php

namespace App\Models;

/**
 * Port of CI3 application/models/Model_groups.php (day 1: only what the filters need).
 * Day 2 adds getGroupData, create, edit, delete, existInUserGroup for the Groups screens.
 *
 * `groups` is a reserved word in MySQL 8: quote it everywhere in raw SQL, including
 * as a table qualifier (`groups`.id). MariaDB accepts it unquoted, so test on MySQL 8.
 */
class Model_groups
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * The user's group row (group_id, group_name, permission), or NULL if the user has no group.
     */
    public function getUserGroupByUserId($user_id): ?array
    {
        $sql = 'SELECT ug.user_id, ug.group_id, g.group_name, g.permission
                FROM `user_group` ug
                INNER JOIN `groups` g ON g.id = ug.group_id
                WHERE ug.user_id = ?';

        return $this->db->query($sql, [$user_id])->getRowArray();
    }

    /**
     * The user's permission keys, e.g. ['createBrand', 'viewBrand', ...]. Empty when none.
     *
     * `groups.permission` is a PHP-serialized array. allowed_classes => false stops a
     * tampered value from creating PHP objects; anything that isn't a list of strings is dropped.
     */
    public function getUserPermissions($user_id): array
    {
        $group = $this->getUserGroupByUserId($user_id);

        if (! isset($group['permission'])) {
            return [];
        }

        $permission = @unserialize($group['permission'], ['allowed_classes' => false]);

        if (! is_array($permission)) {
            return [];
        }

        return array_values(array_filter($permission, 'is_string'));
    }
}
