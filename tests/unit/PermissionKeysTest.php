<?php

use App\Models\Model_groups;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * The permission allow-list and the safe unserialize, without a database.
 *
 * @internal
 */
final class PermissionKeysTest extends CIUnitTestCase
{
    public function testUnknownKeysAreDropped(): void
    {
        $this->assertSame(['viewBrand', 'viewProfile'], Model_groups::cleanPermissions(['viewBrand', 'bogusKey', 'viewProfile']));
    }

    public function testDuplicatesAreDroppedAndTableOrderIsKept(): void
    {
        $this->assertSame(['createUser', 'viewUser'], Model_groups::cleanPermissions(['viewUser', 'createUser', 'viewUser']));
    }

    public function testNothingPostedMeansNoPermissions(): void
    {
        $this->assertSame([], Model_groups::cleanPermissions(null));
        $this->assertSame([], Model_groups::cleanPermissions('viewUser'));
    }

    public function testEveryKeyIsKnown(): void
    {
        $keys = Model_groups::allPermissionKeys();

        $this->assertContains('viewReports', $keys);
        $this->assertContains('updateCompany', $keys);
        $this->assertSame($keys, array_values(array_unique($keys)));
    }

    public function testDecodesAStoredList(): void
    {
        $this->assertSame(['viewUser', 'viewGroup'], Model_groups::decodePermissions(serialize(['viewUser', 'viewGroup'])));
    }

    public function testDecodeNeverBuildsObjects(): void
    {
        $evil = 'O:8:"stdClass":0:{}';

        $this->assertSame([], Model_groups::decodePermissions($evil));
        $this->assertSame(['viewUser'], Model_groups::decodePermissions(serialize(['viewUser', new stdClass(), 5])));
    }

    public function testDecodeOfEmptyOrBrokenDataIsEmpty(): void
    {
        $this->assertSame([], Model_groups::decodePermissions(null));
        $this->assertSame([], Model_groups::decodePermissions(''));
        $this->assertSame([], Model_groups::decodePermissions('not serialized'));
    }
}
