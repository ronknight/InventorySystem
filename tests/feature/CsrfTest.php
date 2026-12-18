<?php

use CodeIgniter\Security\Exceptions\SecurityException;
use Config\Filters;
use Tests\Support\AppTestCase;

/**
 * The other feature tests switch CSRF off so they can post forms directly.
 * This one switches it back on and checks a POST without the token is refused.
 *
 * @internal
 */
final class CsrfTest extends AppTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(Filters::class)->globals['before'][] = 'csrf';
    }

    public function testAPostWithoutTheTokenIsRefused(): void
    {
        $this->expectException(SecurityException::class);

        $this->asAdmin()->post('groups/create', ['group_name' => 'No token', 'permission' => ['viewBrand']]);
    }
}
