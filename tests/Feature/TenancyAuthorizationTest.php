<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsCrmWorld;
use Tests\TestCase;

/**
 * Tenant isolation, record-level visibility and role permissions (secure baseline).
 */
class TenancyAuthorizationTest extends TestCase
{
    use BuildsCrmWorld, RefreshDatabase;

    protected Client $salesClient;

    protected Client $sales2Client;

    protected Client $globexClient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildWorld();

        $this->salesClient = $this->makeClient($this->acme, $this->u('sales@acme.test'), 'Assigned To Sales');
        $this->sales2Client = $this->makeClient($this->acme, $this->u('sales2@acme.test'), 'Assigned To Sales2');
        $this->globexClient = $this->makeClient($this->globex, $this->u('sales@globex.test'), 'Globex Customer');
    }

    public function test_org_admin_cannot_view_another_tenants_client(): void
    {
        $this->actingAs($this->u('admin@acme.test'));

        $this->get("/clients/{$this->salesClient->id}")->assertOk();
        $this->get("/clients/{$this->globexClient->id}")->assertNotFound();
        $this->putJson("/clients/{$this->globexClient->id}", ['company_name' => 'Hijacked', 'status' => 'active', 'tier' => 'gold'])->assertNotFound();
    }

    public function test_client_list_only_contains_own_tenant(): void
    {
        $this->actingAs($this->u('admin@acme.test'))->get('/clients')
            ->assertOk()->assertSee('Assigned To Sales')->assertDontSee('Globex Customer');
    }

    public function test_sales_cannot_view_unassigned_client(): void
    {
        $this->actingAs($this->u('sales@acme.test'));

        $this->get("/clients/{$this->salesClient->id}")->assertOk();
        $this->get("/clients/{$this->sales2Client->id}")->assertForbidden();
        $this->get('/clients')->assertSee('Assigned To Sales')->assertDontSee('Assigned To Sales2');
    }

    public function test_manager_sees_team_members_clients_only(): void
    {
        $this->actingAs($this->u('manager@acme.test'));

        $this->get("/clients/{$this->salesClient->id}")->assertOk();      // sales is on the manager's team
        $this->get("/clients/{$this->sales2Client->id}")->assertForbidden(); // sales2 is not
    }

    public function test_auditor_can_read_but_not_create_clients(): void
    {
        $this->actingAs($this->u('auditor@acme.test'));

        $this->get("/clients/{$this->sales2Client->id}")->assertOk();
        $this->postJson('/clients', ['company_name' => 'Nope', 'status' => 'active', 'tier' => 'bronze'])->assertForbidden();
        $this->get('/audit-logs')->assertOk();
    }

    public function test_support_cannot_access_leads_or_opportunities(): void
    {
        $this->actingAs($this->u('support@acme.test'));

        $this->get('/leads')->assertForbidden();
        $this->get('/opportunities')->assertForbidden();
        $this->get('/tickets')->assertOk();
    }

    public function test_sales_cannot_reach_administration(): void
    {
        $this->actingAs($this->u('sales@acme.test'));

        foreach (['/users', '/teams', '/audit-logs', '/organizations', '/settings'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_sales_cannot_transfer_client_ownership(): void
    {
        $this->actingAs($this->u('sales@acme.test'))
            ->postJson("/clients/{$this->salesClient->id}/transfer", ['account_manager_id' => $this->u('sales2@acme.test')->id])
            ->assertForbidden();

        $this->assertSame($this->u('sales@acme.test')->id, $this->salesClient->fresh()->account_manager_id);
    }

    public function test_org_admin_cannot_transfer_client_to_another_tenants_user(): void
    {
        $this->actingAs($this->u('admin@acme.test'))
            ->postJson("/clients/{$this->salesClient->id}/transfer", ['account_manager_id' => $this->u('sales@globex.test')->id])
            ->assertStatus(422);
    }

    public function test_users_index_shows_only_own_organization(): void
    {
        $this->actingAs($this->u('admin@acme.test'))->get('/users')
            ->assertOk()->assertSee('sales@acme.test')->assertDontSee('sales@globex.test')->assertDontSee('superadmin@securecrm.test');

        $this->get("/users/{$this->u('sales@globex.test')->id}")->assertForbidden();
    }

    public function test_org_admin_cannot_assign_super_admin_role(): void
    {
        $this->actingAs($this->u('admin@acme.test'));

        $this->postJson('/users', [
            'name' => 'Escalated', 'email' => 'esc@acme.test', 'role' => 'super-admin',
            'password' => 'Str0ng!Passw0rd', 'password_confirmation' => 'Str0ng!Passw0rd',
        ])->assertForbidden();

        $this->putJson("/users/{$this->u('sales@acme.test')->id}", [
            'name' => 'Sales User', 'email' => 'sales@acme.test', 'role' => 'super-admin',
        ])->assertForbidden();

        $this->assertFalse(User::where('email', 'esc@acme.test')->exists());
    }

    public function test_org_admin_creates_users_only_in_own_organization(): void
    {
        $this->actingAs($this->u('admin@acme.test'))->postJson('/users', [
            'name' => 'New Hire', 'email' => 'newhire@acme.test', 'role' => 'sales', 'organization_id' => $this->globex->id,
            'password' => 'Str0ng!Passw0rd', 'password_confirmation' => 'Str0ng!Passw0rd',
        ])->assertOk();

        $this->assertSame($this->acme->id, User::where('email', 'newhire@acme.test')->value('organization_id'));
    }

    public function test_user_creation_enforces_password_policy(): void
    {
        $this->actingAs($this->u('admin@acme.test'))->postJson('/users', [
            'name' => 'Weak', 'email' => 'weak@acme.test', 'role' => 'sales', 'password' => 'abc', 'password_confirmation' => 'abc',
        ])->assertStatus(422)->assertJsonValidationErrors('password');
    }

    public function test_deactivating_user_requires_management_permission(): void
    {
        $target = $this->u('sales2@acme.test');

        $this->actingAs($this->u('manager@acme.test'))->postJson("/users/{$target->id}/toggle")->assertForbidden();
        $this->actingAs($this->u('admin@globex.test'))->postJson("/users/{$target->id}/toggle")->assertForbidden();
        $this->actingAs($this->u('admin@acme.test'))->postJson("/users/{$target->id}/toggle")->assertOk();

        $this->assertFalse($target->fresh()->is_active);
    }

    public function test_super_admin_can_see_all_organizations(): void
    {
        $this->actingAs($this->u('superadmin@securecrm.test'))->get('/organizations')
            ->assertOk()->assertSee('Acme Corporation')->assertSee('Globex Industries');
    }

    public function test_audit_logs_are_scoped_to_tenant(): void
    {
        \App\Services\AuditLogger::event('exported', 'Globex-only audit marker', $this->u('admin@globex.test'));
        \App\Services\AuditLogger::event('exported', 'Acme-only audit marker', $this->u('admin@acme.test'));

        $this->actingAs($this->u('auditor@acme.test'))->get('/audit-logs')
            ->assertOk()->assertSee('Acme-only audit marker')->assertDontSee('Globex-only audit marker');

        $globexLog = \App\Models\AuditLog::where('description', 'Globex-only audit marker')->firstOrFail();
        $this->get("/audit-logs/{$globexLog->id}")->assertNotFound();
    }
}
