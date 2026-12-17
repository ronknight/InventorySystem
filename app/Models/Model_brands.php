<?php

namespace App\Models;

/**
 * Port of CI3 application/models/Model_brands.php.
 * A plain class (not CodeIgniter\Model), keeping the CI3 method names: see design.md, decision 4.
 * This is the pattern for Model_category, Model_stores and Model_attributes.
 */
class Model_brands
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Active brands, for the product form's dropdown (used on day 2).
     */
    public function getActiveBrands(): array
    {
        return $this->db->table('brands')->where('active', 1)->get()->getResultArray();
    }

    /**
     * With an id: one brand row (or NULL). Without: all brands.
     */
    public function getBrandData($id = null)
    {
        if ($id) {
            return $this->db->table('brands')->where('id', $id)->get()->getRowArray();
        }

        return $this->db->table('brands')->get()->getResultArray();
    }

    public function create(array $data): bool
    {
        if (! $data) {
            return false;
        }

        return (bool) $this->db->table('brands')->insert($data);
    }

    public function update(array $data, $id): bool
    {
        if (! $data || ! $id) {
            return false;
        }

        return (bool) $this->db->table('brands')->where('id', $id)->update($data);
    }

    public function remove($id): bool
    {
        if (! $id) {
            return false;
        }

        return (bool) $this->db->table('brands')->where('id', $id)->delete();
    }
}
