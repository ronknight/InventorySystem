<?php

namespace App\Models;

/**
 * Port of CI3 application/models/Model_groups.php.
 *
 * `groups` is a reserved word in MySQL 8: quote it everywhere in raw SQL, including
 * as a table qualifier (`groups`.id). MariaDB accepts it unquoted, so test on MySQL 8.
 * The query builder quotes it for you.
 */
class Model_groups
{
    /**
     * Every permission key the app knows, laid out as the group form shows them:
     * row label => [Create, Update, View, Delete] (null = no checkbox in that column).
     * Also the allow-list: a posted key that isn't here is never saved.
     */
    public const PERMISSION_TABLE = [
        'Users'      => ['createUser', 'updateUser', 'viewUser', 'deleteUser'],
        'Groups'     => ['createGroup', 'updateGroup', 'viewGroup', 'deleteGroup'],
        'Brands'     => ['createBrand', 'updateBrand', 'viewBrand', 'deleteBrand'],
        'Category'   => ['createCategory', 'updateCategory', 'viewCategory', 'deleteCategory'],
        'Stores'     => ['createStore', 'updateStore', 'viewStore', 'deleteStore'],
        'Attributes' => ['createAttribute', 'updateAttribute', 'viewAttribute', 'deleteAttribute'],
        'Products'   => ['createProduct', 'updateProduct', 'viewProduct', 'deleteProduct'],
        'Orders'     => ['createOrder', 'updateOrder', 'viewOrder', 'deleteOrder'],
        'Reports'    => [null, null, 'viewReports', null],
        'Company'    => [null, 'updateCompany', null, null],
        'Profile'    => [null, null, 'viewProfile', null],
        'Setting'    => [null, 'updateSetting', null, null],
    ];

    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * All known permission keys (flat list).
     */
    public static function allPermissionKeys(): array
    {
        return array_values(array_filter(array_merge(...array_values(self::PERMISSION_TABLE))));
    }

    /**
     * Keeps only known permission keys, without duplicates, in the table's order.
     */
    public static function cleanPermissions($posted): array
    {
        $posted = is_array($posted) ? $posted : [];

        return array_values(array_intersect(self::allPermissionKeys(), $posted));
    }

    /**
     * Unserializes a `groups`.permission value safely (no objects, strings only).
     */
    public static function decodePermissions(?string $serialized): array
    {
        if ($serialized === null || $serialized === '') {
            return [];
        }

        $permission = @unserialize($serialized, ['allowed_classes' => false]);

        return is_array($permission) ? array_values(array_filter($permission, 'is_string')) : [];
    }

    /**
     * With an id: one group row (or NULL). Without: every group except the built-in
     * administrator group (id 1), as in CI3.
     */
    public function getGroupData($groupId = null)
    {
        if ($groupId) {
            return $this->db->table('groups')->where('id', $groupId)->get()->getRowArray();
        }

        return $this->db->table('groups')->where('id !=', 1)->get()->getResultArray();
    }

    public function create(array $data): bool
    {
        return (bool) $this->db->table('groups')->insert($data);
    }

    public function edit(array $data, $id): bool
    {
        return (bool) $this->db->table('groups')->where('id', $id)->update($data);
    }

    public function delete($id): bool
    {
        return (bool) $this->db->table('groups')->where('id', $id)->delete();
    }

    /**
     * TRUE when at least one user is in this group.
     * (CI3 checked "exactly one", so a group with two users could be deleted.)
     */
    public function existInUserGroup($id): bool
    {
        return $this->db->table('user_group')->where('group_id', $id)->countAllResults() > 0;
    }

    /**
     * The user's group row (user_id, group_id, group_name, permission), or NULL if the user has no group.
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
     */
    public function getUserPermissions($user_id): array
    {
        $group = $this->getUserGroupByUserId($user_id);

        return self::decodePermissions($group['permission'] ?? null);
    }
}
