<?php

namespace Tests\Support;

use App\Models\Model_groups;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;
use Config\Filters;
use RuntimeException;

/**
 * Base class for tests that need the database.
 *
 * Before every test it empties the test database and loads stock.sql into it, so each test
 * starts from the same clean install (company 1, groups 1 Administrator and 4 Owners,
 * user 1 admin) and can't be affected by the one before it.
 *
 * Safety: it refuses to run unless the database name ends in "_test", so a wrong .env
 * can never wipe the real data. Set the connection in the `tests` group of
 * app/Config/Database.php (or database.tests.* in .env).
 *
 * Feature tests sign in by putting a user id in the session (withSession), the same
 * values Auth::login sets. CSRF is switched off here so tests can post forms directly;
 * CsrfTest switches it back on to check it.
 */
abstract class AppTestCase extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected const PASSWORD = 'TestPass123';

    /** @var BaseConnection */
    protected $db;

    protected function setUp(): void
    {
        parent::setUp();

        $this->db = Database::connect('tests');
        $name     = $this->db->getDatabase();
        if (! str_ends_with($name, '_test')) {
            throw new RuntimeException("Refusing to run: the test database \"{$name}\" doesn't end in \"_test\".");
        }

        $this->loadSchema();
        $this->withoutCsrf();
    }

    /** stock.sql split into statements, read once per run. */
    private static ?array $statements = null;

    /** True once this run has built the tables. */
    private static bool $schemaBuilt = false;

    /**
     * The first test of the run drops every table and runs all of stock.sql.
     * Later tests only empty the tables, reset their ids and rerun
     * its INSERTs, which is much faster than rebuilding the tables.
     */
    private function loadSchema(): void
    {
        if (self::$statements === null) {
            self::$statements = [];
            $sql              = file_get_contents(ROOTPATH . 'stock.sql');
            // Statements end with ";" at the end of a line. Comments and the
            // SET/START TRANSACTION/COMMIT dump wrappers are skipped.
            foreach (preg_split('/;\s*$/m', $sql) as $statement) {
                $statement = trim(preg_replace('/^(--.*|\/\*!.*\*\/)$/m', '', $statement));
                if ($statement !== '' && ! preg_match('/^(SET|START TRANSACTION|COMMIT)\b/i', $statement)) {
                    self::$statements[] = $statement;
                }
            }
        }

        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        $tables = $this->db->listTables(true);

        if (! self::$schemaBuilt) {
            foreach ($tables as $table) {
                $this->db->query('DROP TABLE `' . $table . '`');
            }
            $this->db->resetDataCache();
            foreach (self::$statements as $statement) {
                $this->db->query($statement);
            }
            self::$schemaBuilt = true;
        } else {
            // DELETE + resetting the id counter is much faster than TRUNCATE on InnoDB.
            foreach ($tables as $table) {
                $this->db->query('DELETE FROM `' . $table . '`');
                $this->db->query('ALTER TABLE `' . $table . '` AUTO_INCREMENT = 1');
            }
            foreach (self::$statements as $statement) {
                if (str_starts_with($statement, 'INSERT')) {
                    $this->db->query($statement);
                }
            }
        }
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }

    protected function withoutCsrf(): void
    {
        $filters = config(Filters::class);
        $filters->globals['before'] = array_values(array_diff($filters->globals['before'], ['csrf']));
    }

    // ---------------------------------------------------------------- fixtures

    /** A group with these permission keys. Returns its id. */
    protected function makeGroup(string $name, array $permissions): int
    {
        $this->db->table('groups')->insert(['group_name' => $name, 'permission' => serialize($permissions)]);

        return (int) $this->db->insertID();
    }

    /** A user in a group, with the password PASSWORD. Returns the user id. */
    protected function makeUser(string $username, int $groupId): int
    {
        $this->db->table('users')->insert([
            'username'  => $username,
            'password'  => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
            'email'     => $username . '@example.invalid',
            'firstname' => 'Test',
            'lastname'  => '',
            'phone'     => '',
            'gender'    => 1,
        ]);
        $userId = (int) $this->db->insertID();
        $this->db->table('user_group')->insert(['user_id' => $userId, 'group_id' => $groupId]);

        return $userId;
    }

    protected function makeStore(string $name = 'Test store'): int
    {
        $this->db->table('stores')->insert(['name' => $name, 'active' => 1]);

        return (int) $this->db->insertID();
    }

    /** A product with a price and stock. availability: 1 active, 2 inactive. */
    protected function makeProduct(string $name, string $price, int $qty, int $availability = 1): int
    {
        $this->db->table('products')->insert([
            'name'               => $name,
            'sku'                => strtoupper($name),
            'price'              => $price,
            'qty'                => (string) $qty,
            'image'              => '',
            'description'        => '',
            'attribute_value_id' => serialize([]),
            'brand_id'           => serialize([]),
            'category_id'        => serialize([]),
            'store_id'           => $this->makeStore(),
            'availability'       => $availability,
        ]);

        return (int) $this->db->insertID();
    }

    /** Session values for a signed-in user, as Auth::login sets them. */
    protected function signedInAs(int $userId): array
    {
        $user = $this->db->table('users')->where('id', $userId)->get()->getRowArray();

        return ['id' => $userId, 'username' => $user['username'], 'email' => $user['email'], 'logged_in' => true];
    }

    /** Signs in as the built-in admin (user 1, Administrator group). */
    protected function asAdmin(): static
    {
        return $this->withSession($this->signedInAs(1));
    }

    protected function asUser(int $userId): static
    {
        return $this->withSession($this->signedInAs($userId));
    }

    // ---------------------------------------------------------------- lookups

    protected function value(string $sql, array $binds = [])
    {
        $row = $this->db->query($sql, $binds)->getRowArray();

        return $row === null ? null : reset($row);
    }

    protected function groupPermissions(int $groupId): array
    {
        return Model_groups::decodePermissions($this->value('SELECT permission FROM `groups` WHERE id = ?', [$groupId]));
    }
}
