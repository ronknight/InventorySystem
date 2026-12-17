<?php

namespace App\Models;

/**
 * Port of CI3 application/models/Model_category.php, following the Model_brands pattern.
 */
class Model_category
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Active categories, for the product form (day 2). Keeps the CI3 name, typo included, so callers port unchanged.
     */
    public function getActiveCategroy(): array
    {
        return $this->db->table('categories')->where('active', 1)->get()->getResultArray();
    }

    /**
     * With an id: one category row (or NULL). Without: all categories.
     */
    public function getCategoryData($id = null)
    {
        if ($id) {
            return $this->db->table('categories')->where('id', $id)->get()->getRowArray();
        }

        return $this->db->table('categories')->get()->getResultArray();
    }

    public function create(array $data): bool
    {
        if (! $data) {
            return false;
        }

        return (bool) $this->db->table('categories')->insert($data);
    }

    public function update(array $data, $id): bool
    {
        if (! $data || ! $id) {
            return false;
        }

        return (bool) $this->db->table('categories')->where('id', $id)->update($data);
    }

    public function remove($id): bool
    {
        if (! $id) {
            return false;
        }

        return (bool) $this->db->table('categories')->where('id', $id)->delete();
    }
}
