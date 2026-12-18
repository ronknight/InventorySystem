<?php

use Tests\Support\AppTestCase;

/**
 * Every sidebar page opens for the administrator, and the permission filter
 * keeps out users without the right key.
 *
 * @internal
 */
final class PagesTest extends AppTestCase
{
    public static function pages(): array
    {
        return [
            'dashboard'       => ['dashboard', 'Dashboard'],
            'brands'          => ['brands', 'Manage Brands'],
            'category'        => ['category', 'Manage Categories'],
            'stores'          => ['stores', 'Manage Stores'],
            'attributes'      => ['attributes', 'Manage Attributes'],
            'products'        => ['products', 'Manage Products'],
            'add product'     => ['products/create', 'Add Product'],
            'orders'          => ['orders', 'Manage Orders'],
            'add order'       => ['orders/create', 'Add Order'],
            'reports'         => ['reports', 'Paid sales by month'],
            'users'           => ['users', 'Manage Users'],
            'add user'        => ['users/create', 'Add User'],
            'groups'          => ['groups', 'Manage Groups'],
            'add group'       => ['groups/create', 'Add Group'],
            'company'         => ['company', 'Company'],
            'profile'         => ['users/profile', 'Profile'],
            'setting'         => ['users/setting', 'Setting'],
        ];
    }

    /**
     * @dataProvider pages
     */
    public function testAdminCanOpenThePage(string $path, string $text): void
    {
        $result = $this->asAdmin()->get($path);

        $result->assertOK();
        $result->assertSee($text);
    }

    public function testAUserWithoutThePermissionIsRedirected(): void
    {
        $user = $this->makeUser('brandonly', $this->makeGroup('Brands only', ['viewBrand']));

        $this->asUser($user)->get('brands')->assertOK();
        $this->asUser($user)->get('users')->assertRedirectTo('dashboard');
    }

    public function testAjaxWithoutThePermissionGetsA403(): void
    {
        $user = $this->makeUser('brandonly', $this->makeGroup('Brands only', ['viewBrand']));

        $result = $this->asUser($user)->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('brands/create', ['brand_name' => 'Nope', 'active' => '1']);

        $result->assertStatus(403);
        $result->assertJSONFragment(['success' => false]);
        $this->assertSame(0, (int) $this->value('SELECT COUNT(*) FROM brands WHERE name = ?', ['Nope']));
    }

    public function testResponsesCarryTheSecurityHeaders(): void
    {
        $this->asAdmin()->get('dashboard')->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
