<?php

namespace App\Models;

/**
 * Port of CI3 application/models/Model_stores.php, following the Model_brands pattern.
 */
class Model_stores
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Active stores, for the product and user forms (day 2).
     */
    public function getActiveStore(): array
    {
        return $this->db->table('stores')->where('active', 1)->get()->getResultArray();
    }

    /**
     * With an id: one store row (or NULL). Without: all stores.
     */
    public function getStoresData($id = null)
    {
        if ($id) {
            return $this->db->table('stores')->where('id', $id)->get()->getRowArray();
        }

        return $this->db->table('stores')->get()->getResultArray();
    }

    public function create(array $data): bool
    {
        if (! $data) {
            return false;
        }

        return (bool) $this->db->table('stores')->insert($data);
    }

    public function update(array $data, $id): bool
    {
        if (! $data || ! $id) {
            return false;
        }

        return (bool) $this->db->table('stores')->where('id', $id)->update($data);
    }

    public function remove($id): bool
    {
        if (! $id) {
            return false;
        }

        return (bool) $this->db->table('stores')->where('id', $id)->delete();
    }

    /**
     * Number of active stores, for the dashboard (CI3 countTotalStores()).
     */
    public function countTotalStores(): int
    {
        return $this->db->table('stores')->where('active', 1)->countAllResults();
    }
}
