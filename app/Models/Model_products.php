<?php

namespace App\Models;

/**
 * Port of CI3 application/models/Model_products.php.
 * brand_id, category_id and attribute_value_id hold JSON arrays of ids (schema unchanged in Part A).
 */
class Model_products
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * With an id: one product row (or NULL). Without: all products, newest first.
     */
    public function getProductData($id = null)
    {
        if ($id) {
            return $this->db->table('products')->where('id', $id)->get()->getRowArray();
        }

        return $this->db->table('products')->orderBy('id', 'DESC')->get()->getResultArray();
    }

    /**
     * Available products, newest first (for the order form).
     */
    public function getActiveProductData(): array
    {
        return $this->db->table('products')->where('availability', 1)->orderBy('id', 'DESC')->get()->getResultArray();
    }

    public function create(array $data): bool
    {
        if (! $data) {
            return false;
        }

        return (bool) $this->db->table('products')->insert($data);
    }

    public function update(array $data, $id): bool
    {
        if (! $data || ! $id) {
            return false;
        }

        return (bool) $this->db->table('products')->where('id', $id)->update($data);
    }

    public function remove($id): bool
    {
        if (! $id) {
            return false;
        }

        return (bool) $this->db->table('products')->where('id', $id)->delete();
    }

    public function countTotalProducts(): int
    {
        return $this->db->table('products')->countAllResults();
    }
}
