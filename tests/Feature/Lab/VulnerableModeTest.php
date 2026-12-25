<?php

namespace Tests\Feature\Lab;

use App\Lab\Http\Controllers\Auth\LoginController as LabLoginController;
use App\Lab\Lab;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Group;
use Tests\Concerns\BuildsCrmWorld;
use Tests\LabTestCase;

/**
 * Verifies that the intentional weaknesses are reachable when (and only when)
 * LAB_MODE=vulnerable. These tests intentionally assert insecure behaviour.
 */
#[Group('lab')]
class VulnerableModeTest extends LabTestCase
{
    use BuildsCrmWorld, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildWorld();
    }

    public function test_lab_mode_is_enabled_and_routes_override_secure_ones(): void
    {
        $this->assertTrue(Lab::enabled());

        $login = Route::getRoutes()->match(Request::create('/login', 'POST'));
        $this->assertSame(LabLoginController::class.'@login', $login->getActionName());
    }

    public function test_internal_registry_is_only_visible_to_super_admin(): void
    {
        $this->actingAs($this->u('sales@acme.test'))->get('/_lab/registry')->assertNotFound();
        $this->actingAs($this->u('admin@acme.test'))->get('/_lab/registry')->assertNotFound();
        $this->actingAs($this->u('superadmin@securecrm.test'))->get('/_lab/registry')->assertOk()->assertSee('SCL-INJ-01');
    }

    public function test_user_enumeration_messages_differ(): void
    {
        // SCL-AUTH-02: distinct messages reveal whether the account exists.
        $this->post('/login', ['email' => 'ghost@acme.test', 'password' => 'x'])
            ->assertSessionHasErrors(['email' => 'No account found with that email address.']);
        $this->post('/login', ['email' => 'admin@acme.test', 'password' => 'x'])
            ->assertSessionHasErrors(['password' => 'Incorrect password.']);
    }

    public function test_legacy_api_is_reachable_without_authentication(): void
    {
        $this->getJson('/api/v0/stats')->assertOk();                                   // SCL-API-01
        $this->getJson('/api/v0/users/check?email=admin@acme.test')->assertOk();        // SCL-AUTH-02
    }

    public function test_bola_in_legacy_api(): void
    {
        $foreign = $this->makeClient($this->globex, $this->u('sales@globex.test'), 'Globex Secret Customer');
        $this->actingAs($this->u('sales@acme.test'), 'sanctum');

        $this->getJson("/api/v0/clients/{$foreign->id}")->assertOk()->assertSee('Globex Secret Customer'); // SCL-AUTHZ-02
    }

    public function test_idor_in_printable_client_profile(): void
    {
        $foreign = $this->makeClient($this->globex, $this->u('sales@globex.test'), 'Globex Printable Customer');

        $this->actingAs($this->u('sales@acme.test'))->get("/clients/{$foreign->id}/print")
            ->assertOk()->assertSee('Globex Printable Customer'); // SCL-AUTHZ-01
    }

    public function test_approval_workflow_bypass(): void
    {
        $client = $this->makeClient($this->acme, $this->u('sales@acme.test'));
        $opp = $this->makeOpportunity($client, $this->u('sales@acme.test'), ['discount_percent' => 30, 'approval_status' => 'pending']);

        $this->actingAs($this->u('sales@acme.test'))->postJson("/opportunities/{$opp->id}/stage", ['stage' => 'closed_won']);

        $this->assertSame('closed_won', $opp->fresh()->stage); // SCL-BL-02
    }

    public function test_security_headers_are_weakened(): void
    {
        $response = $this->get('/login');

        $this->assertStringContainsString("'unsafe-inline'", (string) $response->headers->get('Content-Security-Policy')); // SCL-CFG-02
        $this->assertFalse($response->headers->has('X-Frame-Options'));                                                   // SCL-CFG-01
    }

    public function test_exposed_backup_artifact_contains_only_synthetic_data(): void
    {
        $body = $this->get('/.env.bak')->assertOk()->getContent(); // SCL-CFG-04

        $this->assertStringNotContainsString(config('app.key'), $body);
        $this->assertStringNotContainsString((string) config('database.connections.mysql.password') ?: '__no_password__', $body);
    }

    public function test_lab_routes_refuse_public_clients(): void
    {
        // Safety control: vulnerable mode only answers loopback / private networks.
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->get('/login')->assertForbidden();
        $this->withServerVariables(['REMOTE_ADDR' => '192.168.1.20'])->get('/login')->assertOk();
    }
}
