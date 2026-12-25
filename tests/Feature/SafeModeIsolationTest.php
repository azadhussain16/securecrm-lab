<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\LoginController;
use App\Lab\Lab;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\BuildsCrmWorld;
use Tests\TestCase;

/**
 * Safe mode (the default) must expose none of the Security Lab and must send
 * the secure baseline headers.
 */
class SafeModeIsolationTest extends TestCase
{
    use BuildsCrmWorld, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildWorld();
    }

    public function test_safe_mode_is_the_default(): void
    {
        $this->assertSame('safe', config('securecrm.lab_mode'));
        $this->assertFalse(Lab::enabled());
        $this->assertFalse(Lab::active('auth_user_enumeration'));
    }

    public function test_lab_routes_are_not_registered(): void
    {
        foreach (['/api/v0/stats', '/api/v0/users/check?email=a@b.test', '/backup/securecrm-db-2026-11-30.sql.bak', '/.env.bak', '/uploads/', '/out?url=https://example.com'] as $url) {
            $this->get($url)->assertNotFound();
        }

        $this->actingAs($this->u('superadmin@securecrm.test'));
        foreach (['/clients/lookup?q=a', '/clients/export', '/help', '/_lab/registry', '/admin/users/export', '/admin/system-info', '/files/1/x'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_login_and_profile_routes_map_to_secure_controllers(): void
    {
        $login = Route::getRoutes()->match(Request::create('/login', 'POST'));
        $this->assertSame(LoginController::class.'@login', $login->getActionName());

        foreach ([['PUT', '/profile'], ['PUT', '/profile/password'], ['POST', '/logout']] as [$method, $uri]) {
            $action = Route::getRoutes()->match(Request::create($uri, $method))->getActionName();
            $this->assertStringStartsWith('App\\Http\\Controllers\\', $action, "$method $uri");
        }

        $labRoutes = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->getActionName(), 'App\\Lab\\'));
        $this->assertCount(0, $labRoutes);
    }

    public function test_secure_headers_are_sent(): void
    {
        $response = $this->get('/login')->assertOk();

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9+\/=_-]+'/", $csp);
        $this->assertStringNotContainsString('unsafe-inline\' \'unsafe-eval', $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertSame('DENY', $response->headers->get('X-Frame-Options'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('strict-origin-when-cross-origin', $response->headers->get('Referrer-Policy'));
        $this->assertNotNull($response->headers->get('Permissions-Policy'));
        $this->assertFalse($response->headers->has('X-Powered-By'));
    }

    public function test_session_cookie_is_http_only_and_same_site(): void
    {
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
        $this->assertLessThanOrEqual(120, (int) config('session.lifetime'));
    }

    public function test_login_redirect_parameter_is_ignored(): void
    {
        $this->post('/login', ['email' => 'admin@acme.test', 'password' => 'Demo@12345', 'redirect' => 'https://evil.example/'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_csrf_protection_is_active_on_web_routes(): void
    {
        $middleware = Route::getRoutes()->match(Request::create('/profile', 'PUT'))->gatherMiddleware();
        $this->assertContains('web', $middleware);
        $this->assertNotContains(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class, Route::getRoutes()->match(Request::create('/profile', 'PUT'))->excludedMiddleware());
    }
}
