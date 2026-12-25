<?php

namespace Tests\Concerns;

use App\Models\Client;
use App\Models\Document;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\Organization;
use App\Models\Team;
use App\Models\User;
use App\Support\Roles;
use App\Support\Tenant;
use Database\Seeders\RolesAndPermissionsSeeder;

/**
 * Lightweight two-tenant fixture (much faster than DemoDataSeeder):
 *
 *   Acme   : admin, manager (manages "Sales" team with sales), sales, sales2,
 *            support, auditor, tester
 *   Globex : admin, sales
 *   System : superadmin
 */
trait BuildsCrmWorld
{
    protected Organization $acme;

    protected Organization $globex;

    /** @var array<string, User> keyed by email */
    protected array $users = [];

    protected function buildWorld(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->acme = Organization::forceCreate(['name' => 'Acme Corporation', 'slug' => 'acme', 'status' => 'active', 'max_users' => 50]);
        $this->globex = Organization::forceCreate(['name' => 'Globex Industries', 'slug' => 'globex', 'status' => 'active', 'max_users' => 50]);

        $this->makeUser('superadmin@securecrm.test', Roles::SUPER_ADMIN, null);
        foreach ([
            'admin' => Roles::ORG_ADMIN, 'manager' => Roles::MANAGER, 'sales' => Roles::SALES, 'sales2' => Roles::SALES,
            'support' => Roles::SUPPORT, 'auditor' => Roles::AUDITOR, 'tester' => Roles::PENTESTER,
        ] as $prefix => $role) {
            $this->makeUser("{$prefix}@acme.test", $role, $this->acme);
        }
        $this->makeUser('admin@globex.test', Roles::ORG_ADMIN, $this->globex);
        $this->makeUser('sales@globex.test', Roles::SALES, $this->globex);

        $team = Team::forceCreate(['organization_id' => $this->acme->id, 'name' => 'Sales', 'manager_id' => $this->u('manager@acme.test')->id]);
        $team->members()->attach($this->u('sales@acme.test')->id, ['role' => 'member']);
    }

    protected function u(string $email): User
    {
        return $this->users[$email];
    }

    protected function makeUser(string $email, string $role, ?Organization $org, bool $active = true): User
    {
        $user = new User(['name' => ucfirst(strtok($email, '@')).' User', 'email' => $email, 'password' => 'Demo@12345', 'is_active' => $active]);
        $user->organization_id = $org?->id;
        $user->save();
        $user->assignRole($role);

        return $this->users[$email] = $user;
    }

    protected function makeClient(Organization $org, ?User $manager, string $name = 'Client'): Client
    {
        return Tenant::as($org->id, function () use ($org, $manager, $name) {
            $client = new Client(['company_name' => $name, 'status' => 'active', 'tier' => 'silver']);
            $client->organization_id = $org->id;
            $client->account_manager_id = $manager?->id;
            $client->client_code = 'CL-'.str_pad((string) (Client::acrossTenants()->count() + 1), 5, '0', STR_PAD_LEFT);
            $client->save();

            return $client;
        });
    }

    protected function makeLead(Organization $org, ?User $assignee, string $status = 'new'): Lead
    {
        return Tenant::as($org->id, function () use ($org, $assignee, $status) {
            $lead = new Lead(['first_name' => 'Pat', 'last_name' => 'Example', 'company_name' => 'Prospect Pty Ltd', 'email' => 'pat@prospect.test', 'source' => 'website', 'rating' => 'warm', 'status' => $status]);
            $lead->organization_id = $org->id;
            $lead->assigned_to = $assignee?->id;
            $lead->save();

            return $lead;
        });
    }

    protected function makeOpportunity(Client $client, User $owner, array $attributes = []): Opportunity
    {
        return Tenant::as($client->organization_id, function () use ($client, $owner, $attributes) {
            $opp = new Opportunity(array_merge(['name' => 'Deal', 'amount' => 10000, 'stage' => 'negotiation', 'discount_percent' => 0], $attributes));
            $opp->organization_id = $client->organization_id;
            $opp->client_id = $client->id;
            $opp->owner_id = $owner->id;
            foreach (['approval_status'] as $guarded) {
                if (isset($attributes[$guarded])) {
                    $opp->{$guarded} = $attributes[$guarded];
                }
            }
            $opp->save();

            return $opp;
        });
    }

    protected function makeDocument(User $owner, string $visibility, string $path = 'documents/test/sample.txt'): Document
    {
        return Tenant::as($owner->organization_id, function () use ($owner, $visibility, $path) {
            $doc = new Document([
                'title' => 'Sample', 'original_name' => 'sample.txt', 'stored_name' => basename($path), 'disk' => 'local',
                'path' => $path, 'mime_type' => 'text/plain', 'extension' => 'txt', 'size' => 11,
                'category' => 'other', 'visibility' => $visibility, 'owner_id' => $owner->id,
            ]);
            $doc->organization_id = $owner->organization_id;
            $doc->save();

            return $doc;
        });
    }
}
