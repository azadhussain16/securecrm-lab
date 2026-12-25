<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Document;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\Organization;
use App\Models\Task;
use App\Models\User;
use App\Services\DemoAccounts;
use App\Support\Tenant;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Demo environment seeding (slow: runs the full DemoDataSeeder).
 */
#[Group('seeders')]
class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    protected function counts(): array
    {
        return Tenant::bypass(fn () => [
            'organizations' => Organization::count(),
            'users' => User::count(),
            'clients' => Client::acrossTenants()->count(),
            'leads' => Lead::acrossTenants()->count(),
            'opportunities' => Opportunity::acrossTenants()->count(),
            'tasks' => Task::acrossTenants()->count(),
            'documents' => Document::acrossTenants()->count(),
        ]);
    }

    public function test_demo_data_is_complete_repeatable_and_preserves_tester_records(): void
    {
        $this->seed(DatabaseSeeder::class);
        $first = $this->counts();

        $this->assertSame(5, $first['organizations']);
        $this->assertGreaterThanOrEqual(25, $first['users']);
        $this->assertLessThanOrEqual(30, $first['users']);
        $this->assertGreaterThanOrEqual(100, $first['clients']);
        $this->assertGreaterThanOrEqual(50, $first['leads']);
        $this->assertGreaterThanOrEqual(30, $first['opportunities']);
        $this->assertGreaterThanOrEqual(100, $first['tasks']);
        $this->assertGreaterThanOrEqual(30, $first['documents']);

        // Every documented demo account exists, works with the demo password and has its role.
        foreach (DemoAccounts::all() as $account) {
            $user = User::where('email', $account['email'])->first();
            $this->assertNotNull($user, $account['email']);
            $this->assertTrue(Hash::check(DemoAccounts::password(), $user->password), $account['email']);
            $this->assertTrue($user->hasRole($account['role']), $account['email']);
            $this->assertTrue($user->is_demo);
        }

        // Seeded document files exist on disk.
        $doc = Document::acrossTenants()->first();
        Storage::disk('local')->assertExists($doc->path);

        // A tester-created record survives a reseed.
        $acme = Organization::where('slug', 'acme')->firstOrFail();
        $tester = User::where('email', 'tester@acme.test')->firstOrFail();
        $mine = Tenant::as($acme->id, function () use ($acme, $tester) {
            $client = new Client(['company_name' => 'Tester Created Pty Ltd', 'status' => 'prospect', 'tier' => 'bronze']);
            $client->organization_id = $acme->id;
            $client->account_manager_id = $tester->id;
            $client->client_code = 'CL-99999';
            $client->save();

            return $client;
        });

        $this->seed(DemoDataSeeder::class);
        $second = $this->counts();

        $first['clients']++; // the tester client
        $this->assertSame($first, $second, 'Reseeding must not duplicate demo records');
        $this->assertNotNull(Client::acrossTenants()->find($mine->id));
        $this->assertSame($acme->id, Organization::where('slug', 'acme')->value('id'), 'Organization IDs are stable');
    }

    public function test_demo_reset_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('demo:reset', ['--force' => true])->assertFailed();

        $this->app['env'] = 'testing';
    }

    public function test_demo_reset_can_be_cancelled(): void
    {
        $this->artisan('demo:reset')
            ->expectsConfirmation('Do you want to continue?', 'no')
            ->expectsOutput('Reset cancelled.')
            ->assertSuccessful();
    }
}
