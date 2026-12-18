<?php

use Tests\Support\AppTestCase;

/**
 * Group management, and the rule that stops privilege escalation:
 * you can only grant, or change a group holding, permissions you have yourself.
 *
 * @internal
 */
final class GroupsTest extends AppTestCase
{
    private const OWNERS = 4; // from stock.sql

    private const MANAGER = ['viewGroup', 'createGroup', 'updateGroup', 'deleteGroup', 'viewProfile'];

    private int $managerGroup;

    private int $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->managerGroup = $this->makeGroup('Group managers', self::MANAGER);
        $this->manager      = $this->makeUser('groupmgr', $this->managerGroup);
    }

    private function groupCount(string $name): int
    {
        return (int) $this->value('SELECT COUNT(*) FROM `groups` WHERE group_name = ?', [$name]);
    }

    // ---------------------------------------------------------------- admin

    public function testAdminCreatesAGroupAndUnknownKeysAreDropped(): void
    {
        $this->asAdmin()->post('groups/create', ['group_name' => 'Sales', 'permission' => ['viewBrand', 'bogusKey', 'viewProfile']])
            ->assertRedirectTo('groups');

        $id = (int) $this->value('SELECT id FROM `groups` WHERE group_name = ?', ['Sales']);
        $this->assertSame(['viewBrand', 'viewProfile'], $this->groupPermissions($id));
    }

    public function testAdminEditsAGroup(): void
    {
        $id = $this->makeGroup('Sales', ['viewBrand']);

        $this->asAdmin()->post("groups/edit/{$id}", ['group_name' => 'Sales 2', 'permission' => ['viewBrand', 'viewOrder']]);

        $this->assertSame('Sales 2', $this->value('SELECT group_name FROM `groups` WHERE id = ?', [$id]));
        $this->assertSame(['viewBrand', 'viewOrder'], $this->groupPermissions($id));
    }

    public function testAGroupWithUsersIsNotDeleted(): void
    {
        $this->asAdmin()->post("groups/delete/{$this->managerGroup}", ['confirm' => '1']);

        $this->assertSame(1, $this->groupCount('Group managers'));
    }

    public function testAnEmptyGroupIsDeleted(): void
    {
        $id = $this->makeGroup('Empty', ['viewBrand']);

        $this->asAdmin()->post("groups/delete/{$id}", ['confirm' => '1']);

        $this->assertSame(0, $this->groupCount('Empty'));
    }

    public function testDeleteNeedsTheConfirmField(): void
    {
        $id = $this->makeGroup('Empty', ['viewBrand']);

        $this->asAdmin()->post("groups/delete/{$id}", []);

        $this->assertSame(1, $this->groupCount('Empty'));
    }

    // ---------------------------------------------------------------- escalation

    public function testCantEditYourOwnGroup(): void
    {
        $this->asUser($this->manager)->get("groups/edit/{$this->managerGroup}")->assertRedirect();

        $this->asUser($this->manager)->post("groups/edit/{$this->managerGroup}", [
            'group_name' => 'Group managers',
            'permission' => [...self::MANAGER, 'createUser', 'updateUser', 'viewUser'],
        ]);

        $this->assertSame(self::MANAGER, $this->groupPermissions($this->managerGroup));
    }

    public function testCantCreateAGroupWithAPermissionYouLack(): void
    {
        $this->asUser($this->manager)->post('groups/create', ['group_name' => 'Sneaky', 'permission' => ['viewGroup', 'viewUser']]);

        $this->assertSame(0, $this->groupCount('Sneaky'));
    }

    public function testCanCreateAGroupWithinYourOwnRights(): void
    {
        $this->asUser($this->manager)->post('groups/create', ['group_name' => 'Smaller', 'permission' => ['viewGroup']]);

        $this->assertSame(1, $this->groupCount('Smaller'));
    }

    public function testCantAddAPermissionYouLackToAnotherGroup(): void
    {
        $id = $this->makeGroup('Smaller', ['viewGroup']);

        $this->asUser($this->manager)->post("groups/edit/{$id}", ['group_name' => 'Smaller', 'permission' => ['viewGroup', 'deleteUser']]);

        $this->assertSame(['viewGroup'], $this->groupPermissions($id));
    }

    public function testCantOpenOrChangeAMorePowerfulGroup(): void
    {
        $before = $this->groupPermissions(self::OWNERS);

        $this->asUser($this->manager)->get('groups/edit/' . self::OWNERS)->assertRedirect();
        $this->asUser($this->manager)->post('groups/edit/' . self::OWNERS, ['group_name' => 'Owners', 'permission' => ['viewGroup']]);
        $this->asUser($this->manager)->post('groups/delete/' . self::OWNERS, ['confirm' => '1']);

        $this->assertSame($before, $this->groupPermissions(self::OWNERS));
    }

    public function testCanDeleteAGroupWithinYourOwnRights(): void
    {
        $id = $this->makeGroup('Smaller', ['viewGroup']);

        $this->asUser($this->manager)->post("groups/delete/{$id}", ['confirm' => '1']);

        $this->assertSame(0, $this->groupCount('Smaller'));
    }
}
