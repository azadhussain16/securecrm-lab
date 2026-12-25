<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Contact;
use App\Models\Document;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\Organization;
use App\Models\Setting;
use App\Models\SupportTicket;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\DemoAccounts;
use App\Support\Roles;
use App\Support\Tenant;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * Populates the lab with realistic, synthetic, multi-tenant demo data.
 *
 * - Deterministic: Faker is seeded with a fixed value.
 * - Repeatable: organizations and users are upserted by slug / email (IDs stay
 *   stable); demo business records (is_demo = true) are purged and recreated.
 *   Records created by testers (is_demo = false) are left untouched, except
 *   child rows that cascade with a purged demo parent (e.g. a contact added to
 *   a demo client).
 */
class DemoDataSeeder extends Seeder
{
    public const SEED = 2026;

    protected const DOCUMENT_DIR = 'documents';

    /** Organization profiles and per-tenant record volumes. */
    protected const ORGANIZATIONS = [
        'acme' => [
            'name' => 'Acme Corporation', 'industry' => 'Technology', 'city' => 'Sydney', 'state' => 'NSW', 'phone' => '(02) 9000 1000',
            'plan' => 'enterprise', 'status' => 'active', 'max_users' => 25,
            'counts' => ['clients' => 25, 'leads' => 13, 'opportunities' => 8, 'tickets' => 8, 'tasks' => 25, 'documents' => 8],
        ],
        'globex' => [
            'name' => 'Globex Industries', 'industry' => 'Manufacturing', 'city' => 'Melbourne', 'state' => 'VIC', 'phone' => '(03) 9000 2000',
            'plan' => 'professional', 'status' => 'active', 'max_users' => 15,
            'counts' => ['clients' => 22, 'leads' => 12, 'opportunities' => 7, 'tickets' => 7, 'tasks' => 23, 'documents' => 7],
        ],
        'initech' => [
            'name' => 'Initech Solutions', 'industry' => 'Professional Services', 'city' => 'Brisbane', 'state' => 'QLD', 'phone' => '(07) 3000 3000',
            'plan' => 'professional', 'status' => 'active', 'max_users' => 15,
            'counts' => ['clients' => 20, 'leads' => 11, 'opportunities' => 7, 'tickets' => 6, 'tasks' => 21, 'documents' => 6],
        ],
        'northwind' => [
            'name' => 'Northwind Traders', 'industry' => 'Wholesale & Distribution', 'city' => 'Perth', 'state' => 'WA', 'phone' => '(08) 9000 4000',
            'plan' => 'starter', 'status' => 'trial', 'max_users' => 10,
            'counts' => ['clients' => 18, 'leads' => 10, 'opportunities' => 6, 'tickets' => 6, 'tasks' => 19, 'documents' => 5],
        ],
        'contoso' => [
            'name' => 'Contoso Health', 'industry' => 'Healthcare', 'city' => 'Adelaide', 'state' => 'SA', 'phone' => '(08) 8000 5000',
            'plan' => 'professional', 'status' => 'active', 'max_users' => 10,
            'counts' => ['clients' => 17, 'leads' => 9, 'opportunities' => 6, 'tickets' => 5, 'tasks' => 17, 'documents' => 5],
        ],
    ];

    /** Fictional staff per organization: email prefix => [name, job title, role]. */
    protected const STAFF = [
        'acme' => [
            'admin' => ['Olivia Bennett', 'Head of Operations', Roles::ORG_ADMIN],
            'manager' => ['Liam Carter', 'Sales Manager', Roles::MANAGER],
            'sales' => ['Chloe Nguyen', 'Senior Account Executive', Roles::SALES],
            'sales2' => ['Noah Patel', 'Account Executive', Roles::SALES],
            'support' => ['Ethan Walsh', 'Customer Support Specialist', Roles::SUPPORT],
            'auditor' => ['Grace Mitchell', 'Compliance Auditor', Roles::AUDITOR],
            'tester' => ['Taylor Reid', 'Security Consultant', Roles::PENTESTER],
        ],
        'globex' => [
            'admin' => ['Ava Thompson', 'Operations Director', Roles::ORG_ADMIN],
            'manager' => ['Jack Robinson', 'Regional Sales Manager', Roles::MANAGER],
            'sales' => ['Mia Kelly', 'Account Executive', Roles::SALES],
            'support' => ['Lucas Harris', 'Support Engineer', Roles::SUPPORT],
            'auditor' => ['Isla Morgan', 'Internal Auditor', Roles::AUDITOR],
            'tester' => ['Riley Brooks', 'Security Consultant', Roles::PENTESTER],
        ],
        'initech' => [
            'admin' => ['Hannah Cooper', 'Practice Manager', Roles::ORG_ADMIN],
            'manager' => ['Oscar Lee', 'Business Development Manager', Roles::MANAGER],
            'sales' => ['Zoe Clarke', 'Sales Consultant', Roles::SALES],
            'support' => ['Henry Watson', 'Client Support Analyst', Roles::SUPPORT],
            'auditor' => ['Ruby Evans', 'Risk & Compliance Analyst', Roles::AUDITOR],
            'tester' => ['Morgan Price', 'Security Consultant', Roles::PENTESTER],
        ],
        'northwind' => [
            'admin' => ['Charlotte Hughes', 'General Manager', Roles::ORG_ADMIN],
            'manager' => ['William Scott', 'Sales Team Leader', Roles::MANAGER],
            'sales' => ['Amelia King', 'Territory Sales Representative', Roles::SALES],
            'support' => ['James Wright', 'Customer Service Officer', Roles::SUPPORT],
        ],
        'contoso' => [
            'admin' => ['Emily Davies', 'Practice Administrator', Roles::ORG_ADMIN],
            'sales' => ['Thomas Green', 'Partnerships Executive', Roles::SALES],
            'support' => ['Lily Adams', 'Patient Services Coordinator', Roles::SUPPORT],
            'auditor' => ['Samuel Baker', 'Clinical Governance Auditor', Roles::AUDITOR],
        ],
    ];

    /** Document fixtures by category: [file, title, extension, mime]. */
    protected const FIXTURES = [
        'contract' => [
            ['master-services-agreement.pdf', 'Master Services Agreement', 'pdf', 'application/pdf'],
            ['statement-of-work.pdf', 'Statement of Work', 'pdf', 'application/pdf'],
        ],
        'proposal' => [['commercial-proposal.pdf', 'Commercial Proposal', 'pdf', 'application/pdf']],
        'invoice' => [['tax-invoice.pdf', 'Tax Invoice', 'pdf', 'application/pdf']],
        'report' => [
            ['quarterly-report.pdf', 'Quarterly Account Report', 'pdf', 'application/pdf'],
            ['client-contacts.csv', 'Contact Export', 'csv', 'text/csv'],
        ],
        'identity' => [['identity-verification-sample.pdf', 'Identity Verification', 'pdf', 'application/pdf']],
        'other' => [
            ['meeting-notes.txt', 'Meeting Notes', 'txt', 'text/plain'],
            ['company-logo.png', 'Company Logo', 'png', 'image/png'],
        ],
    ];

    protected Generator $faker;

    protected string $passwordHash;

    /** @var array<string, Organization> */
    protected array $orgs = [];

    /** Spreads closed-won deals across the last six months for the sales chart. */
    protected int $wonCounter = 0;

    /** @var array<string, array<string, User>> */
    protected array $staff = [];

    public function run(): void
    {
        config(['app.faker_locale' => 'en_AU']);
        $this->faker = app(Generator::class);
        $this->faker->seed(self::SEED);
        mt_srand(self::SEED);

        if (! Role::where('name', Roles::SUPER_ADMIN)->exists()) {
            $this->call(RolesAndPermissionsSeeder::class);
        }

        $this->passwordHash = Hash::make(DemoAccounts::password());

        Tenant::bypass(fn () => AuditLogger::muted(function () {
            $this->purgeDemoData();
            $this->seedOrganizations();
            $this->seedUsers();
            $this->seedTeams();

            foreach ($this->orgs as $slug => $org) {
                $this->seedTenant($slug, $org);
            }

            $this->seedNotifications();
            $this->seedAuditLogs();
            $this->seedSettings();
        }));

        $this->printSummary();
    }

    // ------------------------------------------------------------------
    // Purge
    // ------------------------------------------------------------------

    protected function purgeDemoData(): void
    {
        $disk = Storage::disk('local');
        DB::table('documents')->where('is_demo', true)->pluck('path')->each(fn ($path) => $disk->delete($path));

        foreach (['activities', 'tasks', 'documents', 'support_tickets', 'opportunities', 'contacts', 'leads', 'clients', 'audit_logs'] as $table) {
            DB::table($table)->where('is_demo', true)->delete();
        }

        DB::table('notifications')->where('data', 'like', '%"is_demo":true%')->delete();
    }

    // ------------------------------------------------------------------
    // Organizations, users, teams
    // ------------------------------------------------------------------

    protected function seedOrganizations(): void
    {
        foreach (self::ORGANIZATIONS as $slug => $profile) {
            $org = Organization::withTrashed()->firstOrNew(['slug' => $slug]);
            $org->forceFill([
                'name' => $profile['name'],
                'domain' => "{$slug}.test",
                'industry' => $profile['industry'],
                'email' => "hello@{$slug}.test",
                'phone' => $profile['phone'],
                'website' => "https://www.{$slug}.test",
                'address' => $this->faker->streetAddress(),
                'city' => $profile['city'],
                'country' => 'Australia',
                'plan' => $profile['plan'],
                'status' => $profile['status'],
                'max_users' => $profile['max_users'],
                'api_key' => substr(hash('sha256', "securecrm-demo-{$slug}"), 0, 40),
                'preferences' => ['currency' => 'AUD', 'timezone' => 'Australia/Sydney', 'state' => $profile['state']],
                'is_demo' => true,
                'deleted_at' => null,
            ]);
            if (! $org->exists) {
                $org->created_at = now()->subMonths(14 - count($this->orgs) * 2);
            }
            $org->save();
            $this->orgs[$slug] = $org;
        }
    }

    protected function seedUsers(): void
    {
        $this->upsertUser(DemoAccounts::SUPER_ADMIN_EMAIL, 'Jordan Ellis', 'Platform Administrator', Roles::SUPER_ADMIN, null);

        foreach (self::STAFF as $slug => $people) {
            foreach ($people as $prefix => [$name, $title, $role]) {
                $this->staff[$slug][$prefix] = $this->upsertUser("{$prefix}@{$slug}.test", $name, $title, $role, $this->orgs[$slug]);
            }
        }
    }

    protected function upsertUser(string $email, string $name, string $title, string $role, ?Organization $org): User
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->forceFill([
            'organization_id' => $org?->id,
            'name' => $name,
            'job_title' => $title,
            'phone' => $this->faker->numerify('04## ### ###'),
            'bio' => "{$title} at ".($org?->name ?? 'SecureCRM').'. (Fictional demo persona.)',
            'is_active' => true,
            'is_demo' => true,
            'email_verified_at' => now(),
            'password' => $this->passwordHash,
            'password_changed_at' => now()->subDays($this->faker->numberBetween(5, 90)),
        ]);
        // Always draw from Faker so the random sequence is identical on re-runs.
        $createdAt = now()->subMonths($this->faker->numberBetween(3, 12));
        if (! $user->exists) {
            $user->created_at = $createdAt;
        }
        $user->save();
        $user->syncRoles([$role]);

        return $user;
    }

    protected function seedTeams(): void
    {
        foreach ($this->staff as $slug => $people) {
            $org = $this->orgs[$slug];
            $lead = $people['manager'] ?? $people['admin'];

            $sales = collect([$people['sales'] ?? null, $people['sales2'] ?? null, $people['tester'] ?? null])->filter();
            $salesTeam = $this->upsertTeam($org, $slug === 'contoso' ? 'Clinical Partnerships' : 'Enterprise Sales', 'New business and key account growth.', $lead);
            $salesTeam->members()->sync($sales->mapWithKeys(fn (User $u, $i) => [$u->id => ['role' => $i === 0 ? 'lead' : 'member']])->all());

            $successTeam = $this->upsertTeam($org, 'Customer Success', 'Onboarding, support and retention.', $lead);
            $successTeam->members()->sync(isset($people['support']) ? [$people['support']->id => ['role' => 'lead']] : []);
        }
    }

    protected function upsertTeam(Organization $org, string $name, string $description, User $manager): Team
    {
        $team = Team::acrossTenants()->firstOrNew(['organization_id' => $org->id, 'name' => $name]);
        $team->forceFill(['description' => $description, 'manager_id' => $manager->id, 'is_demo' => true])->save();

        return $team;
    }

    // ------------------------------------------------------------------
    // Business data per tenant
    // ------------------------------------------------------------------

    protected function seedTenant(string $slug, Organization $org): void
    {
        $counts = self::ORGANIZATIONS[$slug]['counts'];
        $people = $this->staff[$slug];
        $owners = collect([$people['sales'] ?? null, $people['tester'] ?? null, $people['sales2'] ?? null, $people['manager'] ?? null])->filter()->values();
        if ($owners->count() < 2) {
            $owners->push($people['admin']);
        }
        $creator = $people['manager'] ?? $people['admin'];
        $support = $people['support'] ?? $people['admin'];
        $base = ['organization_id' => $org->id, 'is_demo' => true];

        // Clients + contacts ------------------------------------------------
        $usedCodes = Client::acrossTenants()->withTrashed()->where('organization_id', $org->id)->pluck('client_code')->flip();
        $seq = 0;
        $clients = collect();
        for ($i = 0; $i < $counts['clients']; $i++) {
            do {
                $code = 'CL-'.str_pad((string) ++$seq, 5, '0', STR_PAD_LEFT);
            } while ($usedCodes->has($code));

            $manager = $i % 9 === 8 ? null : $owners[$i % $owners->count()];
            $client = Client::factory()->create($base + [
                'client_code' => $code,
                'account_manager_id' => $manager?->id,
                'created_by' => $manager?->id ?? $creator->id,
                'created_at' => $created = now()->subDays($this->faker->numberBetween(20, 420)),
                'updated_at' => $created->copy()->addDays($this->faker->numberBetween(0, 15)),
            ]);

            $contactCount = $this->faker->numberBetween(1, 3);
            for ($c = 0; $c < $contactCount; $c++) {
                Contact::factory()->create($base + [
                    'client_id' => $client->id,
                    'is_primary' => $c === 0,
                    'created_by' => $client->created_by,
                ]);
            }
            $clients->push($client);
        }

        // Leads ------------------------------------------------------------
        $leads = collect();
        for ($i = 0; $i < $counts['leads']; $i++) {
            $attrs = $base + [
                'assigned_to' => $i % 7 === 6 ? null : $owners[$i % $owners->count()]->id,
                'created_by' => $creator->id,
                'created_at' => now()->subDays($this->faker->numberBetween(1, 120)),
            ];
            if ($i < 3) {
                // Converted leads link to an existing client.
                $client = $clients[$i * 3];
                $attrs += [
                    'status' => 'converted',
                    'company_name' => $client->company_name,
                    'converted_client_id' => $client->id,
                    'converted_at' => now()->subDays($this->faker->numberBetween(5, 60)),
                    'assigned_to' => $client->account_manager_id ?? $attrs['assigned_to'],
                ];
            }
            $leads->push(Lead::factory()->create($attrs));
        }

        // Opportunities ----------------------------------------------------
        $stages = ['prospecting', 'qualification', 'proposal', 'negotiation', 'closed_won', 'closed_won', 'closed_lost', 'proposal'];
        $opportunities = collect();
        $approver = $people['manager'] ?? $people['admin'];
        for ($i = 0; $i < $counts['opportunities']; $i++) {
            $owner = $owners[$i % $owners->count()];
            $client = $clients->firstWhere('account_manager_id', $owner->id) && $i % 2 === 0
                ? $clients->where('account_manager_id', $owner->id)->values()[intdiv($i, 2) % max(1, $clients->where('account_manager_id', $owner->id)->count())]
                : $clients[($i * 5) % $clients->count()];
            $stage = $stages[$i % count($stages)];
            $attrs = $base + [
                'client_id' => $client->id,
                'lead_id' => $i < 3 ? $leads[$i]->id : null,
                'owner_id' => $owner->id,
                'name' => $client->company_name.' – '.$this->faker->randomElement(['Annual Licence Renewal', 'Platform Expansion', 'Managed Services', 'Hardware Refresh', 'Consulting Engagement', 'Support Contract']),
                'stage' => $stage,
                'probability' => Opportunity::STAGE_PROBABILITY[$stage],
                'created_by' => $owner->id,
                'created_at' => now()->subDays($this->faker->numberBetween(30, 200)),
            ];
            if ($stage === 'closed_won') {
                $attrs['closed_at'] = now()->subMonths($this->wonCounter++ % 6)->startOfMonth()->addDays($this->faker->numberBetween(1, 25))->min(now());
                $attrs['discount_percent'] = 5;
            } elseif ($stage === 'closed_lost') {
                $attrs['closed_at'] = now()->subDays($this->faker->numberBetween(5, 90));
                $attrs['loss_reason'] = $this->faker->randomElement(['Lost to competitor on price', 'Budget withdrawn', 'Project postponed indefinitely']);
            } elseif ($i % 4 === 3) {
                $attrs['discount_percent'] = 20;
                $attrs['approval_status'] = 'pending';
            } elseif ($stage === 'negotiation') {
                $attrs['discount_percent'] = 18;
                $attrs['approval_status'] = 'approved';
                $attrs['approved_by'] = $approver->id === $owner->id ? $people['admin']->id : $approver->id;
                $attrs['approved_at'] = now()->subDays(3);
            }
            $opportunities->push(Opportunity::factory()->create($attrs));
        }

        // Support tickets --------------------------------------------------
        $tickets = collect();
        for ($i = 0; $i < $counts['tickets']; $i++) {
            $client = $clients[($i * 3 + 1) % $clients->count()];
            $status = ['open', 'in_progress', 'waiting', 'open', 'resolved', 'closed'][$i % 6];
            $tickets->push(SupportTicket::factory()->create($base + [
                'client_id' => $client->id,
                'contact_id' => Contact::acrossTenants()->where('client_id', $client->id)->value('id'),
                'assigned_to' => $i % 5 === 4 ? null : $support->id,
                'reference' => sprintf('TCK-%s-%04d', strtoupper(substr($slug, 0, 3)), $i + 1),
                'status' => $status,
                'resolved_at' => in_array($status, ['resolved', 'closed'], true) ? now()->subDays($this->faker->numberBetween(1, 20)) : null,
                'created_by' => $client->account_manager_id ?? $creator->id,
                'created_at' => now()->subDays($this->faker->numberBetween(1, 45)),
            ]));
        }

        // Tasks ------------------------------------------------------------
        for ($i = 0; $i < $counts['tasks']; $i++) {
            [$taskable, $assignee] = match ($i % 4) {
                0 => [$c = $clients[$i % $clients->count()], $c->account_manager_id],
                1 => [$l = $leads[$i % $leads->count()], $l->assigned_to],
                2 => [$o = $opportunities[$i % $opportunities->count()], $o->owner_id],
                3 => [$tickets[$i % $tickets->count()], $support->id],
            };
            $assignee ??= $owners[$i % $owners->count()]->id;
            $overdue = $i % 5 === 0;
            Task::factory()->create($base + [
                'assigned_to' => $assignee,
                'created_by' => $i % 3 === 0 ? $creator->id : $assignee,
                'taskable_type' => $taskable->getMorphClass(),
                'taskable_id' => $taskable->id,
                ...($overdue ? ['status' => 'pending', 'due_date' => now()->subDays($this->faker->numberBetween(1, 6))->setTime(17, 0), 'completed_at' => null] : []),
            ]);
        }

        // Activities -------------------------------------------------------
        foreach ($clients as $i => $client) {
            foreach (range(1, $i % 3 === 0 ? 2 : 1) as $n) {
                $this->activity($org, $client, $client->account_manager_id ?? $creator->id);
            }
        }
        foreach ($leads as $i => $lead) {
            if ($lead->status === 'converted') {
                $this->activity($org, $lead, $lead->assigned_to ?? $creator->id, 'status_change', "Lead converted to client {$lead->company_name}.");
            } elseif ($i % 2 === 0) {
                $this->activity($org, $lead, $lead->assigned_to ?? $creator->id);
            }
        }
        foreach ($opportunities as $opp) {
            $this->activity($org, $opp, $opp->owner_id, 'status_change', 'Stage changed to '.str_replace('_', ' ', $opp->stage).'.');
        }
        foreach ($tickets as $ticket) {
            $this->activity($org, $ticket, $support->id, 'note', 'Initial triage completed; awaiting further detail from the client.', true);
        }

        // Documents --------------------------------------------------------
        $categories = array_keys(self::FIXTURES);
        $visibilities = ['organization', 'organization', 'team', 'private'];
        for ($i = 0; $i < $counts['documents']; $i++) {
            $category = $categories[$i % count($categories)];
            [$file, $title, $ext, $mime] = self::FIXTURES[$category][intdiv($i, count($categories)) % count(self::FIXTURES[$category])];
            // The first private document of each org is owned by the primary sales user.
            $client = $i === 3 && isset($people['sales'])
                ? ($clients->firstWhere('account_manager_id', $people['sales']->id) ?? $clients[0])
                : $clients[($i * 4) % $clients->count()];
            $owner = $i === 3 && isset($people['sales']) ? $people['sales'] : (User::find($client->account_manager_id) ?? $creator);
            $this->document($org, $client, $owner, $category, $file, "{$title} – {$client->company_name}", $ext, $mime, $visibilities[$i % 4]);
        }
    }

    protected function activity(Organization $org, $subject, ?int $userId, ?string $type = null, ?string $description = null, bool $internal = false): void
    {
        $created = now()->subDays($this->faker->numberBetween(0, 60))->subMinutes($this->faker->numberBetween(0, 600));
        Activity::factory()->create(array_filter([
            'organization_id' => $org->id,
            'user_id' => $userId,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->id,
            'type' => $type,
            'description' => $description,
        ], fn ($v) => $v !== null) + [
            'is_internal' => $internal,
            'is_demo' => true,
            'created_at' => $created,
            'updated_at' => $created,
        ]);
    }

    protected function document(Organization $org, Client $client, User $owner, string $category, string $fixture, string $title, string $ext, string $mime, string $visibility): void
    {
        $contents = file_get_contents(database_path("fixtures/documents/{$fixture}"));
        $stored = Str::uuid()->toString().'.'.$ext;
        $path = self::DOCUMENT_DIR."/{$org->id}/{$stored}";
        Storage::disk('local')->put($path, $contents);

        Document::factory()->create([
            'organization_id' => $org->id,
            'owner_id' => $owner->id,
            'documentable_type' => $client->getMorphClass(),
            'documentable_id' => $client->id,
            'category' => $category,
            'title' => $title,
            'original_name' => $fixture,
            'stored_name' => $stored,
            'disk' => 'local',
            'path' => $path,
            'mime_type' => $mime,
            'extension' => $ext,
            'size' => strlen($contents),
            'checksum' => hash('sha256', $contents),
            'visibility' => $visibility,
            'download_count' => $this->faker->numberBetween(0, 12),
            'is_demo' => true,
            'created_at' => now()->subDays($this->faker->numberBetween(1, 150)),
        ]);
    }

    // ------------------------------------------------------------------
    // Notifications, audit history, settings
    // ------------------------------------------------------------------

    protected function seedNotifications(): void
    {
        $rows = [];
        foreach ($this->staff as $slug => $people) {
            foreach ($people as $user) {
                $tasks = Task::acrossTenants()->where('assigned_to', $user->id)->where('is_demo', true)->limit(2)->get();
                foreach ($tasks as $n => $task) {
                    $rows[] = $this->notificationRow($user, 'Task assigned to you', "You have been assigned \"{$task->title}\".", route('tasks.show', $task->id, false), 'bi-check2-square', 'task', $n === 0);
                }
                $lead = Lead::acrossTenants()->where('assigned_to', $user->id)->where('is_demo', true)->first();
                if ($lead) {
                    $rows[] = $this->notificationRow($user, 'New lead assigned', "{$lead->first_name} {$lead->last_name} from {$lead->company_name} has been assigned to you.", route('leads.show', $lead->id, false), 'bi-funnel', 'lead', false);
                }
                if ($user->hasAnyRole([Roles::MANAGER, Roles::ORG_ADMIN])) {
                    $opp = Opportunity::acrossTenants()->where('organization_id', $user->organization_id)->where('approval_status', 'pending')->first();
                    if ($opp) {
                        $rows[] = $this->notificationRow($user, 'Discount approval requested', "{$opp->name} requires approval for a {$opp->discount_percent}% discount.", route('opportunities.show', $opp->id, false), 'bi-patch-check', 'approval', false);
                    }
                }
                if ($user->hasRole(Roles::SUPPORT)) {
                    $ticket = SupportTicket::acrossTenants()->where('assigned_to', $user->id)->where('status', 'open')->first();
                    if ($ticket) {
                        $rows[] = $this->notificationRow($user, 'Ticket assigned', "{$ticket->reference}: {$ticket->subject}", route('tickets.show', $ticket->id, false), 'bi-life-preserver', 'ticket', false);
                    }
                }
                $rows[] = $this->notificationRow($user, 'Welcome to SecureCRM', 'Your workspace is ready. Explore your dashboard to get started.', route('dashboard', [], false), 'bi-stars', 'system', true);
            }
        }
        DB::table('notifications')->insert($rows);
    }

    protected function notificationRow(User $user, string $title, string $message, string $url, string $icon, string $category, bool $read): array
    {
        $created = now()->subHours($this->faker->numberBetween(1, 240));

        return [
            'id' => Str::uuid()->toString(),
            'type' => \App\Notifications\CrmNotification::class,
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'data' => json_encode(compact('title', 'message', 'url', 'icon', 'category') + ['is_demo' => true]),
            'read_at' => $read ? $created->copy()->addHour() : null,
            'created_at' => $created,
            'updated_at' => $created,
        ];
    }

    protected function seedAuditLogs(): void
    {
        $agents = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_5) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Safari/605.1.15',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:133.0) Gecko/20100101 Firefox/133.0',
        ];
        $base = rtrim((string) config('app.url'), '/');

        $users = User::where('is_demo', true)->get();
        foreach ($users as $user) {
            $orgOctet = $user->organization_id ?? 0;
            $logins = $this->faker->numberBetween(3, 6);
            for ($i = 0; $i < $logins; $i++) {
                $at = now()->subDays($this->faker->numberBetween(0, 30))->setTime($this->faker->numberBetween(7, 19), $this->faker->numberBetween(0, 59));
                $ip = $i % 2 === 0 ? "10.0.{$orgOctet}.".$this->faker->numberBetween(10, 250) : '192.168.1.'.$this->faker->numberBetween(10, 250);
                $this->audit($user, 'login', 'User logged in', $at, $ip, $agents[$i % 3], "{$base}/login", 'POST');
                if ($i === 0) {
                    $last = ['last_login_at' => $at, 'last_login_ip' => $ip];
                }
            }
            $user->forceFill($last ?? [])->saveQuietly();
        }

        foreach ($this->staff as $slug => $people) {
            $admin = $people['admin'];
            $this->audit(null, 'login_failed', "Failed login attempt for {$admin->email}", now()->subDays(4), '10.0.'.$admin->organization_id.'.77', $agents[0], "{$base}/login", 'POST', $admin);

            foreach (Client::acrossTenants()->where('organization_id', $admin->organization_id)->where('is_demo', true)->orderBy('id')->limit(5)->get() as $client) {
                $actor = User::find($client->created_by) ?? $admin;
                $this->audit($actor, 'created', "Created Client #{$client->id}", $client->created_at, '10.0.'.$admin->organization_id.'.20', $agents[1], "{$base}/clients", 'POST', null, $client, null, ['company_name' => $client->company_name, 'status' => $client->status]);
            }
            foreach (Opportunity::acrossTenants()->where('organization_id', $admin->organization_id)->where('is_demo', true)->whereIn('stage', ['closed_won', 'negotiation'])->get() as $opp) {
                $actor = User::find($opp->owner_id) ?? $admin;
                $this->audit($actor, 'updated', "Updated Opportunity #{$opp->id}", $opp->closed_at ?? now()->subDays(2), '192.168.1.40', $agents[2], "{$base}/opportunities/{$opp->id}/stage", 'POST', null, $opp, ['stage' => 'proposal'], ['stage' => $opp->stage]);
            }
            if (isset($people['manager'])) {
                $this->audit($admin, 'role_changed', "Role of {$people['manager']->email} changed from sales to manager", now()->subMonths(2), '10.0.'.$admin->organization_id.'.5', $agents[0], "{$base}/users/{$people['manager']->id}", 'PUT');
            }
        }
    }

    protected function audit(?User $user, string $event, string $description, Carbon $at, string $ip, string $agent, string $url, string $method, ?User $subjectUser = null, $auditable = null, ?array $old = null, ?array $new = null): void
    {
        AuditLog::create([
            'organization_id' => $user?->organization_id ?? $subjectUser?->organization_id,
            'user_id' => $user?->id ?? $subjectUser?->id,
            'event' => $event,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id' => $auditable?->id,
            'old_values' => $old,
            'new_values' => $new,
            'description' => $description,
            'url' => $url,
            'method' => $method,
            'ip_address' => $ip,
            'user_agent' => $agent,
            'is_demo' => true,
            'created_at' => $at,
        ]);
    }

    protected function seedSettings(): void
    {
        $system = [
            'system.name' => ['SecureCRM Lab', 'string'],
            'system.default_currency' => ['AUD', 'string'],
            'system.support_email' => ['support@securecrm.test', 'string'],
            'system.session_timeout_minutes' => ['120', 'int'],
            'system.maintenance_banner' => ['', 'string'],
        ];
        foreach ($system as $key => [$value, $type]) {
            Setting::firstOrCreate(['organization_id' => null, 'key' => $key], ['value' => $value, 'type' => $type]);
        }

        foreach ($this->orgs as $org) {
            foreach (['default_currency' => ['AUD', 'string'], 'fiscal_year_start' => ['07-01', 'string'], 'lead_auto_assign' => ['0', 'bool']] as $key => [$value, $type]) {
                Setting::firstOrCreate(['organization_id' => $org->id, 'key' => $key], ['value' => $value, 'type' => $type]);
            }
        }
    }

    // ------------------------------------------------------------------

    protected function printSummary(): void
    {
        if (! $this->command) {
            return;
        }

        $rows = Tenant::bypass(fn () => collect($this->orgs)->map(fn (Organization $org) => [
            $org->name,
            User::where('organization_id', $org->id)->count(),
            Client::acrossTenants()->where('organization_id', $org->id)->count(),
            Lead::acrossTenants()->where('organization_id', $org->id)->count(),
            Opportunity::acrossTenants()->where('organization_id', $org->id)->count(),
            Task::acrossTenants()->where('organization_id', $org->id)->count(),
            Document::acrossTenants()->where('organization_id', $org->id)->count(),
        ])->values()->all());

        $this->command->info('SecureCRM demo data seeded.');
        $this->command->table(['Organization', 'Users', 'Clients', 'Leads', 'Opportunities', 'Tasks', 'Documents'], $rows);
        $this->command->line('Demo password for all accounts: '.DemoAccounts::password().'  (super admin: '.DemoAccounts::SUPER_ADMIN_EMAIL.')');
    }
}
