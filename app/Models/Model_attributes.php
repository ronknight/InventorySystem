<?php

namespace App\Models;

/**
 * Port of CI3 application/models/Model_attributes.php, following the Model_brands pattern.
 * Two tables: `attributes` (e.g. Color) and `attribute_value` (e.g. Red, Blue) via attribute_parent_id.
 */
class Model_attributes
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Active attributes, for the product form (day 2).
     */
    public function getActiveAttributeData(): array
    {
        return $this->db->table('attributes')->where('active', 1)->get()->getResultArray();
    }

    /**
     * With an id: one attribute row (or NULL). Without: all attributes.
     */
    public function getAttributeData($id = null)
    {
        if ($id) {
            return $this->db->table('attributes')->where('id', $id)->get()->getRowArray();
        }

        return $this->db->table('attributes')->get()->getResultArray();
    }

    /**
     * Number of values under one attribute.
     */
    public function countAttributeValue($id = null): int
    {
        if (! $id) {
            return 0;
        }

        return $this->db->table('attribute_value')->where('attribute_parent_id', $id)->countAllResults();
    }

    /**
     * All values of one attribute ($id = attribute_parent_id).
     */
    public function getAttributeValueData($id = null): array
    {
        return $this->db->table('attribute_value')->where('attribute_parent_id', $id)->get()->getResultArray();
    }

    /**
     * One value row by its own id (or NULL).
     */
    public function getAttributeValueById($id = null)
    {
        return $this->db->table('attribute_value')->where('id', $id)->get()->getRowArray();
    }

    public function create(array $data): bool
    {
        if (! $data) {
            return false;
        }

        return (bool) $this->db->table('attributes')->insert($data);
    }

    public function update(array $data, $id): bool
    {
        if (! $data || ! $id) {
            return false;
        }

        return (bool) $this->db->table('attributes')->where('id', $id)->update($data);
    }

    /**
     * Removes the attribute only, as CI3 did: its values stay in attribute_value.
     */
    public function remove($id): bool
    {
        if (! $id) {
            return false;
        }

        return (bool) $this->db->table('attributes')->where('id', $id)->delete();
    }

    public function createValue(array $data): bool
    {
        if (! $data) {
            return false;
        }

        return (bool) $this->db->table('attribute_value')->insert($data);
    }

    public function updateValue(array $data, $id): bool
    {
        if (! $data || ! $id) {
            return false;
        }

        return (bool) $this->db->table('attribute_value')->where('id', $id)->update($data);
    }

    public function removeValue($id): bool
    {
        if (! $id) {
            return false;
        }

        return (bool) $this->db->table('attribute_value')->where('id', $id)->delete();
    }
}
