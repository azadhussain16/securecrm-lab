<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Tests\Concerns\BuildsCrmWorld;
use Tests\TestCase;

/**
 * Secure baseline authentication (safe mode).
 */
class AuthenticationTest extends TestCase
{
    use BuildsCrmWorld, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildWorld();
    }

    public function test_login_page_lists_demo_accounts(): void
    {
        $this->get('/login')->assertOk()->assertSee('admin@acme.test')->assertSee('Demo@12345');
    }

    public function test_demo_accounts_can_log_in(): void
    {
        foreach (['superadmin@securecrm.test', 'admin@acme.test', 'sales@acme.test', 'auditor@acme.test', 'tester@acme.test'] as $email) {
            $this->post('/login', ['email' => $email, 'password' => 'Demo@12345'])->assertRedirect(route('dashboard'));
            $this->assertAuthenticatedAs($this->u($email));
            $this->get('/dashboard')->assertOk();
            $this->post('/logout');
        }
    }

    public function test_unknown_user_and_wrong_password_return_the_same_generic_error(): void
    {
        $unknown = $this->from('/login')->post('/login', ['email' => 'ghost@acme.test', 'password' => 'Wrong@12345']);
        $wrong = $this->from('/login')->post('/login', ['email' => 'admin@acme.test', 'password' => 'Wrong@12345']);

        $unknown->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        $wrong->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'admin@acme.test', 'password' => 'Wrong@12345']);
        }

        $this->post('/login', ['email' => 'admin@acme.test', 'password' => 'Demo@12345'])
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_session_id_is_regenerated_on_login(): void
    {
        $this->get('/login');
        $before = $this->app['session']->getId();

        $this->post('/login', ['email' => 'admin@acme.test', 'password' => 'Demo@12345']);

        $this->assertNotSame($before, $this->app['session']->getId());
    }

    public function test_logout_invalidates_the_session(): void
    {
        $this->post('/login', ['email' => 'admin@acme.test', 'password' => 'Demo@12345']);
        $session = $this->app['session']->getId();

        $this->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNotSame($session, $this->app['session']->getId());
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_inactive_users_are_rejected(): void
    {
        $this->makeUser('former@acme.test', 'sales', $this->acme, active: false);

        $this->post('/login', ['email' => 'former@acme.test', 'password' => 'Demo@12345'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_user_is_signed_out_on_next_request(): void
    {
        $user = $this->u('sales@acme.test');
        $this->actingAs($user)->get('/dashboard')->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_forgot_password_response_does_not_reveal_accounts(): void
    {
        $known = $this->post('/forgot-password', ['email' => 'admin@acme.test']);
        $unknown = $this->post('/forgot-password', ['email' => 'ghost@acme.test']);

        $this->assertSame($known->getSession()->get('status'), $unknown->getSession()->get('status'));
    }

    public function test_password_reset_requires_a_strong_password(): void
    {
        $user = $this->u('sales@acme.test');
        $token = Password::createToken($user);

        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'weak', 'password_confirmation' => 'weak'])
            ->assertSessionHasErrors('password');

        $this->post('/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'Str0ng!Passw0rd', 'password_confirmation' => 'Str0ng!Passw0rd'])
            ->assertRedirect(route('login'));
    }

    public function test_password_reset_rejects_invalid_tokens(): void
    {
        $this->post('/reset-password', ['token' => 'not-a-token', 'email' => 'sales@acme.test', 'password' => 'Str0ng!Passw0rd', 'password_confirmation' => 'Str0ng!Passw0rd'])
            ->assertSessionHasErrors('email');
    }

    public function test_profile_password_change_enforces_policy_and_current_password(): void
    {
        $this->actingAs($this->u('sales@acme.test'));

        $this->putJson('/profile/password', ['current_password' => 'Demo@12345', 'password' => 'abcd', 'password_confirmation' => 'abcd'])
            ->assertStatus(422)->assertJsonValidationErrors('password');
        $this->putJson('/profile/password', ['current_password' => 'nope', 'password' => 'Str0ng!Passw0rd', 'password_confirmation' => 'Str0ng!Passw0rd'])
            ->assertStatus(422)->assertJsonValidationErrors('current_password');
    }

    public function test_profile_update_cannot_change_role(): void
    {
        $user = $this->u('sales@acme.test');

        $this->actingAs($user)->putJson('/profile', ['name' => 'Renamed', 'role' => 'org-admin', 'email' => 'other@acme.test'])->assertOk();

        $user->refresh();
        $this->assertSame('Renamed', $user->name);
        $this->assertSame('sales@acme.test', $user->email);
        $this->assertTrue($user->hasRole('sales'));
        $this->assertFalse($user->hasRole('org-admin'));
    }
}
