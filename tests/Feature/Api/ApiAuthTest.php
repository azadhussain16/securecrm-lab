<?php

namespace Tests\Feature\Api;

use App\Models\Client;
use App\Models\Organization;
use App\Models\User;
use App\Support\Roles;
use App\Support\Tenant;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Secure baseline API: authentication, tenant isolation and record-level access.
 */
class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    protected Organization $acme;

    protected Organization $globex;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->acme = Organization::forceCreate(['name' => 'Acme', 'slug' => 'acme', 'status' => 'active']);
        $this->globex = Organization::forceCreate(['name' => 'Globex', 'slug' => 'globex', 'status' => 'active']);
    }

    protected function makeUser(string $email, string $role, ?Organization $org, bool $active = true): User
    {
        $user = new User(['name' => ucfirst(strtok($email, '@')), 'email' => $email, 'password' => 'Demo@12345', 'is_active' => $active]);
        $user->organization_id = $org?->id;
        $user->save();
        $user->assignRole($role);

        return $user;
    }

    protected function makeClient(Organization $org, ?User $manager, string $name): Client
    {
        return Tenant::as($org->id, function () use ($org, $manager, $name) {
            $client = new Client(['company_name' => $name, 'status' => 'active']);
            $client->organization_id = $org->id;
            $client->account_manager_id = $manager?->id;
            $client->client_code = 'CL-'.str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT);
            $client->save();

            return $client;
        });
    }

    protected function token(string $email): string
    {
        return $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'Demo@12345'])
            ->assertOk()
            ->json('token');
    }

    public function test_login_issues_token_and_rejects_bad_credentials_generically(): void
    {
        $this->makeUser('admin@acme.test', Roles::ORG_ADMIN, $this->acme);

        $this->postJson('/api/v1/auth/login', ['email' => 'admin@acme.test', 'password' => 'wrong'])
            ->assertStatus(401)->assertJson(['message' => 'These credentials do not match our records.']);
        $this->postJson('/api/v1/auth/login', ['email' => 'ghost@acme.test', 'password' => 'wrong'])
            ->assertStatus(401)->assertJson(['message' => 'These credentials do not match our records.']);

        $response = $this->postJson('/api/v1/auth/login', ['email' => 'admin@acme.test', 'password' => 'Demo@12345', 'device_name' => 'phpunit'])
            ->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'expires_at', 'user' => ['id', 'email', 'role']]);

        $this->assertArrayNotHasKey('password', $response->json('user'));
    }

    public function test_inactive_users_cannot_obtain_tokens(): void
    {
        $this->makeUser('old@acme.test', Roles::SALES, $this->acme, active: false);

        $this->postJson('/api/v1/auth/login', ['email' => 'old@acme.test', 'password' => 'Demo@12345'])->assertStatus(403);
    }

    public function test_endpoints_require_authentication_and_logout_revokes_token(): void
    {
        $this->makeUser('admin@acme.test', Roles::ORG_ADMIN, $this->acme);

        $this->getJson('/api/v1/clients')->assertStatus(401);

        $token = $this->token('admin@acme.test');
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.email', 'admin@acme.test');
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertStatus(401);
    }

    public function test_clients_are_isolated_between_tenants(): void
    {
        $admin = $this->makeUser('admin@acme.test', Roles::ORG_ADMIN, $this->acme);
        $globexAdmin = $this->makeUser('admin@globex.test', Roles::ORG_ADMIN, $this->globex);
        $this->makeClient($this->acme, $admin, 'Acme Customer');
        $foreign = $this->makeClient($this->globex, $globexAdmin, 'Globex Customer');

        $token = $this->token('admin@acme.test');

        $this->withToken($token)->getJson('/api/v1/clients')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.company_name', 'Acme Customer');
        $this->withToken($token)->getJson("/api/v1/clients/{$foreign->id}")->assertStatus(404);
        $this->withToken($token)->getJson("/api/v1/users/{$globexAdmin->id}")->assertStatus(404);
        $this->withToken($token)->getJson("/api/v1/organizations/{$this->globex->id}")->assertStatus(404);
        $this->withToken($token)->getJson('/api/v1/organizations')->assertStatus(403);
    }

    public function test_sales_users_only_see_assigned_clients_and_no_sensitive_fields(): void
    {
        $sales = $this->makeUser('sales@acme.test', Roles::SALES, $this->acme);
        $other = $this->makeUser('sales2@acme.test', Roles::SALES, $this->acme);
        $this->makeClient($this->acme, $sales, 'Mine');
        $notMine = $this->makeClient($this->acme, $other, 'Not mine');

        $token = $this->token('sales@acme.test');

        $list = $this->withToken($token)->getJson('/api/v1/clients')->assertOk()->assertJsonCount(1, 'data');
        $this->assertArrayNotHasKey('tax_id', $list->json('data.0'));
        $this->withToken($token)->getJson("/api/v1/clients/{$notMine->id}")->assertStatus(403);
        $this->withToken($token)->getJson('/api/v1/users')->assertStatus(403);
    }

    public function test_client_creation_ignores_tenant_and_ownership_mass_assignment(): void
    {
        $this->makeUser('sales@acme.test', Roles::SALES, $this->acme);
        $token = $this->token('sales@acme.test');

        $response = $this->withToken($token)->postJson('/api/v1/clients', [
            'company_name' => 'New Co',
            'organization_id' => $this->globex->id,
            'is_demo' => true,
            'tax_id' => '123',
        ])->assertCreated();

        $client = Client::acrossTenants()->findOrFail($response->json('data.id'));
        $this->assertSame($this->acme->id, $client->organization_id);
        $this->assertFalse((bool) $client->is_demo);
        $this->assertNull($client->tax_id);
    }

    public function test_opportunity_discount_ceiling_and_approval_gate(): void
    {
        $this->makeUser('sales@acme.test', Roles::SALES, $this->acme);
        $token = $this->token('sales@acme.test');

        $this->withToken($token)->postJson('/api/v1/opportunities', ['name' => 'Big deal', 'amount' => 1000, 'discount_percent' => 60])
            ->assertStatus(422);

        $id = $this->withToken($token)->postJson('/api/v1/opportunities', ['name' => 'Deal', 'amount' => 1000, 'discount_percent' => 25])
            ->assertCreated()->assertJsonPath('data.approval_status', 'pending')->json('data.id');

        $this->withToken($token)->putJson("/api/v1/opportunities/{$id}", ['stage' => 'closed_won'])->assertStatus(422);
    }
}
