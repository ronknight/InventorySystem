<?php

namespace App\Models;

/**
 * Port of CI3 application/models/Model_auth.php.
 * A plain class (not CodeIgniter\Model), keeping the CI3 method names: see design.md, decision 4.
 */
class Model_auth
{
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * TRUE when exactly one user has this email.
     */
    public function check_email($email): bool
    {
        if (! $email) {
            return false;
        }

        $query = $this->db->query('SELECT id FROM `users` WHERE email = ?', [$email]);

        return $query->getNumRows() === 1;
    }

    /**
     * Returns the user row when the email and password match, otherwise FALSE.
     * Passwords are only ever checked with password_verify().
     */
    public function login($email, $password)
    {
        if (! $email || ! $password) {
            return false;
        }

        $query = $this->db->query('SELECT * FROM `users` WHERE email = ?', [$email]);

        if ($query->getNumRows() !== 1) {
            return false;
        }

        $user = $query->getRowArray();

        return password_verify($password, $user['password']) ? $user : false;
    }
}
