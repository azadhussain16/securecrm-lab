<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\SupportTicket;
use App\Models\Task;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsCrmWorld;
use Tests\TestCase;

/**
 * Every main page renders for the roles that may access it.
 */
class PageSmokeTest extends TestCase
{
    use BuildsCrmWorld, RefreshDatabase;

    protected array $ids = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildWorld();

        $sales = $this->u('sales@acme.test');
        $client = $this->makeClient($this->acme, $sales, 'Smoke Client');
        $lead = $this->makeLead($this->acme, $sales, 'contacted');
        $opp = $this->makeOpportunity($client, $sales, ['discount_percent' => 20, 'approval_status' => 'pending']);
        $doc = $this->makeDocument($sales, 'organization');

        [$task, $ticket] = Tenant::as($this->acme->id, function () use ($client, $sales) {
            $task = new Task(['title' => 'Call back', 'priority' => 'high', 'status' => 'pending', 'due_date' => now()->addDay(),
                'taskable_type' => $client->getMorphClass(), 'taskable_id' => $client->id, 'assigned_to' => $sales->id]);
            $task->organization_id = $this->acme->id;
            $task->created_by = $sales->id;
            $task->save();

            $ticket = new SupportTicket(['client_id' => $client->id, 'assigned_to' => $this->u('support@acme.test')->id,
                'subject' => 'Login issue', 'description' => 'Cannot log in', 'priority' => 'medium', 'status' => 'open', 'category' => 'technical']);
            $ticket->organization_id = $this->acme->id;
            $ticket->reference = 'TCK-000001';
            $ticket->save();

            $this->actingAs($sales);
            Activity::record($client, 'note', 'Discussed renewal <b>terms</b>');

            return [$task, $ticket];
        });

        $this->ids = compact('client', 'lead', 'opp', 'doc', 'task', 'ticket');
    }

    protected function assertPagesOk(string $email, array $urls): void
    {
        $this->actingAs($this->u($email));
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_org_admin_pages_render(): void
    {
        $i = $this->ids;
        $this->assertPagesOk('admin@acme.test', [
            '/dashboard', '/search?q=Smoke', '/profile', '/notifications',
            '/clients', "/clients/{$i['client']->id}", '/leads', "/leads/{$i['lead']->id}",
            '/opportunities', '/opportunities?view=board', "/opportunities/{$i['opp']->id}",
            '/tickets', "/tickets/{$i['ticket']->id}", '/tasks', "/tasks/{$i['task']->id}", '/activities',
            '/documents', "/documents/{$i['doc']->id}", '/reports', '/reports/clients', '/reports/leads', '/reports/sales',
            '/reports/activity', '/audit-logs', '/users', "/users/{$this->u('sales@acme.test')->id}", '/teams', '/organization',
        ]);
    }

    public function test_super_admin_pages_render(): void
    {
        $this->assertPagesOk('superadmin@securecrm.test', [
            '/dashboard', '/organizations', "/organizations/{$this->acme->id}", '/users', '/settings', '/reports/organizations', '/audit-logs',
        ]);
    }

    public function test_role_dashboards_render(): void
    {
        foreach (['manager@acme.test', 'sales@acme.test', 'support@acme.test', 'auditor@acme.test', 'tester@acme.test'] as $email) {
            $this->assertPagesOk($email, ['/dashboard', '/profile', '/tasks']);
        }
    }

    public function test_ajax_table_partials_render(): void
    {
        $this->actingAs($this->u('admin@acme.test'));
        foreach (['/clients', '/leads', '/opportunities', '/tickets', '/tasks', '/documents', '/users', '/audit-logs', '/activities'] as $url) {
            $this->get($url, ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html'])->assertOk()->assertDontSee('<html', false);
        }
    }

    public function test_activity_notes_are_escaped_in_safe_mode(): void
    {
        $this->actingAs($this->u('admin@acme.test'))->get("/clients/{$this->ids['client']->id}")
            ->assertSee('Discussed renewal &lt;b&gt;terms&lt;/b&gt;', false);
    }

    public function test_csv_export_neutralises_formula_injection(): void
    {
        // The clients report groups by account manager, so plant the payload in the manager's name.
        $this->u('sales@acme.test')->forceFill(['name' => '=HYPERLINK("http://evil.example")'])->save();

        $csv = $this->actingAs($this->u('admin@acme.test'))->get('/reports/clients/export')->assertOk()->streamedContent();

        $this->assertDoesNotMatchRegularExpression('/(^|[,\n"])=HYPERLINK/', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }
}
