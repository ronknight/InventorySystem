<?php

use Tests\Support\AppTestCase;

/**
 * User management, and the escalation rules: no one but an administrator can put a
 * user into a group with more rights than their own, or touch such a user.
 *
 * @internal
 */
final class UsersTest extends AppTestCase
{
    private const OWNERS = 4; // from stock.sql

    private int $managerGroup;

    private int $lowGroup;

    private int $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->managerGroup = $this->makeGroup('User managers', ['viewUser', 'createUser', 'updateUser', 'deleteUser', 'viewProfile']);
        $this->lowGroup     = $this->makeGroup('Low', ['viewUser', 'viewProfile']);
        $this->manager      = $this->makeUser('usermgr', $this->managerGroup);
    }

    private function form(string $username, int $groupId, array $extra = []): array
    {
        return $extra + [
            'username'  => $username,
            'email'     => $username . '@example.invalid',
            'password'  => self::PASSWORD,
            'cpassword' => self::PASSWORD,
            'fname'     => 'Test',
            'lname'     => '',
            'gender'    => '1',
            'groups'    => (string) $groupId,
        ];
    }

    private function userId(string $username): ?int
    {
        $id = $this->value('SELECT id FROM users WHERE username = ?', [$username]);

        return $id === null ? null : (int) $id;
    }

    private function groupOf(int $userId): int
    {
        return (int) $this->value('SELECT group_id FROM user_group WHERE user_id = ?', [$userId]);
    }

    // ---------------------------------------------------------------- admin

    public function testAdminCreatesAUserWithAHashedPassword(): void
    {
        $this->asAdmin()->post('users/create', $this->form('newuser', $this->lowGroup))->assertRedirectTo('users');

        $id = $this->userId('newuser');
        $this->assertNotNull($id);
        $this->assertSame($this->lowGroup, $this->groupOf($id));
        $this->assertTrue(password_verify(self::PASSWORD, $this->value('SELECT password FROM users WHERE id = ?', [$id])));
    }

    public function testDuplicateUsernameIsRefused(): void
    {
        $this->asAdmin()->post('users/create', $this->form('usermgr', $this->lowGroup, ['email' => 'other@example.invalid']));

        $this->assertSame(0, (int) $this->value('SELECT COUNT(*) FROM users WHERE email = ?', ['other@example.invalid']));
    }

    public function testMismatchedConfirmPasswordIsRefused(): void
    {
        $this->asAdmin()->post('users/create', $this->form('newuser', $this->lowGroup, ['cpassword' => 'Different1']));

        $this->assertNull($this->userId('newuser'));
    }

    public function testABlankPasswordOnEditKeepsTheOldOne(): void
    {
        $id = $this->makeUser('someone', $this->lowGroup);

        $this->asAdmin()->post("users/edit/{$id}", $this->form('someone', $this->lowGroup, ['lname' => 'Edited', 'password' => '', 'cpassword' => '']));

        $this->assertSame('Edited', $this->value('SELECT lastname FROM users WHERE id = ?', [$id]));
        $this->assertTrue(password_verify(self::PASSWORD, $this->value('SELECT password FROM users WHERE id = ?', [$id])));
    }

    public function testDeletingAUserRemovesTheirGroupLink(): void
    {
        $id = $this->makeUser('someone', $this->lowGroup);

        $this->asAdmin()->post("users/delete/{$id}", ['confirm' => '1']);

        $this->assertNull($this->userId('someone'));
        $this->assertSame(0, (int) $this->value('SELECT COUNT(*) FROM user_group WHERE user_id = ?', [$id]));
    }

    public function testTheAdminAccountCantBeDeleted(): void
    {
        $this->asAdmin()->get('users/delete/1')->assertRedirect();
        $this->asAdmin()->post('users/delete/1', ['confirm' => '1']);

        $this->assertSame(1, $this->userId('admin'));
    }

    public function testAdminsGroupDropdownListsTheAdministratorGroup(): void
    {
        $this->asAdmin()->get('users/edit/1')->assertSee('<option value="1"', null);
    }

    // ---------------------------------------------------------------- escalation

    public function testCantMoveYourselfIntoAMorePowerfulGroup(): void
    {
        $this->asUser($this->manager)->post("users/edit/{$this->manager}", $this->form('usermgr', self::OWNERS));

        $this->assertSame($this->managerGroup, $this->groupOf($this->manager));
    }

    public function testGroupDropdownListsOnlyGroupsWithinYourRights(): void
    {
        $html = $this->asUser($this->manager)->get('users/create')->getBody();

        preg_match_all('/<option value="(\d+)"/', $html, $m);
        $this->assertContains((string) $this->lowGroup, $m[1]);
        $this->assertNotContains((string) self::OWNERS, $m[1]);
        $this->assertNotContains('1', $m[1]);
    }

    public function testCantCreateAUserInAMorePowerfulGroup(): void
    {
        $this->asUser($this->manager)->post('users/create', $this->form('sneaky', self::OWNERS));
        $this->asUser($this->manager)->post('users/create', $this->form('sneaky2', 1));

        $this->assertNull($this->userId('sneaky'));
        $this->assertNull($this->userId('sneaky2'));
    }

    public function testCanCreateEditButNotPromoteAUserInALowerGroup(): void
    {
        $this->asUser($this->manager)->post('users/create', $this->form('lower', $this->lowGroup));
        $id = $this->userId('lower');
        $this->assertNotNull($id);

        $this->asUser($this->manager)->post("users/edit/{$id}", $this->form('lower', $this->lowGroup, ['lname' => 'Ok', 'password' => '', 'cpassword' => '']));
        $this->assertSame('Ok', $this->value('SELECT lastname FROM users WHERE id = ?', [$id]));

        $this->asUser($this->manager)->post("users/edit/{$id}", $this->form('lower', self::OWNERS, ['password' => '', 'cpassword' => '']));
        $this->assertSame($this->lowGroup, $this->groupOf($id));
    }

    public function testCantEditOrDeleteAUserWithRightsYouLack(): void
    {
        $owner = $this->makeUser('anowner', self::OWNERS);

        $this->asUser($this->manager)->get("users/edit/{$owner}")->assertRedirect();
        $this->asUser($this->manager)->post("users/delete/{$owner}", ['confirm' => '1']);

        $this->assertSame($owner, $this->userId('anowner'));
    }
}
