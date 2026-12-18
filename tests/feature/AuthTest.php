<?php

use CodeIgniter\Test\Mock\MockCache;
use Config\Services;
use Tests\Support\AppTestCase;

/**
 * Signing in and out, the home page, and what guests see.
 *
 * @internal
 */
final class AuthTest extends AppTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // A fresh in-memory cache, so the login throttle starts at zero for each test.
        Services::injectMock('cache', new MockCache());
    }

    public function testHomePageRedirectsToTheDashboard(): void
    {
        $result = $this->asAdmin()->get('/');

        $result->assertRedirect();
        $this->assertStringEndsWith('/dashboard', $result->getRedirectUrl());
    }

    public function testGuestsAreSentToTheLoginPage(): void
    {
        $result = $this->get('dashboard');

        $result->assertRedirectTo('auth/login');
    }

    public function testSignInWithTheRightPassword(): void
    {
        $userId = $this->makeUser('tester1', 1);

        $result = $this->post('auth/login', ['email' => 'tester1@example.invalid', 'password' => self::PASSWORD]);

        $result->assertRedirectTo('dashboard');
        $result->assertSessionHas('id', (string) $userId);
        $result->assertSessionHas('logged_in', true);
    }

    public function testWrongPasswordAndUnknownEmailGetTheSameMessage(): void
    {
        $this->makeUser('tester1', 1);

        $wrong   = $this->post('auth/login', ['email' => 'tester1@example.invalid', 'password' => 'WrongPass1']);
        $unknown = $this->post('auth/login', ['email' => 'nobody@example.invalid', 'password' => 'WrongPass1']);

        foreach ([$wrong, $unknown] as $result) {
            $result->assertOK();
            $result->assertSee('Incorrect username/password combination');
            $result->assertSessionMissing('logged_in');
        }
    }

    public function testPasswordsAreStoredHashed(): void
    {
        $userId = $this->makeUser('tester1', 1);

        $hash = $this->value('SELECT password FROM users WHERE id = ?', [$userId]);
        $this->assertTrue(password_verify(self::PASSWORD, $hash));
        $this->assertNotSame(self::PASSWORD, $hash);
    }

    public function testLogoutByGetIsNotARoute(): void
    {
        // A link or an image on another site must not be able to sign you out.
        $this->expectException(CodeIgniter\Exceptions\PageNotFoundException::class);

        $this->asAdmin()->get('auth/logout');
    }

    public function testLogoutByPostGoesToTheLoginPage(): void
    {
        // Session::destroy() does nothing while testing, so only the redirect can be checked here.
        $this->asAdmin()->post('auth/logout')->assertRedirectTo('auth/login');
    }

    public function testTheLoginPageHasNoRememberMeBox(): void
    {
        $this->get('auth/login')->assertDontSee('Remember Me');
    }

    public function testTooManyAttemptsAreThrottled(): void
    {
        $this->makeUser('tester1', 1);

        for ($i = 0; $i < 10; $i++) {
            $this->post('auth/login', ['email' => 'tester1@example.invalid', 'password' => 'WrongPass1']);
        }
        $result = $this->post('auth/login', ['email' => 'tester1@example.invalid', 'password' => self::PASSWORD]);

        $result->assertSee('Too many sign-in attempts');
        $result->assertSessionMissing('logged_in');
    }
}
