<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Lead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsCrmWorld;
use Tests\TestCase;

/**
 * Workflow and business-rule enforcement in the secure baseline.
 */
class BusinessRulesTest extends TestCase
{
    use BuildsCrmWorld, RefreshDatabase;

    protected Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildWorld();
        $this->client = $this->makeClient($this->acme, $this->u('sales@acme.test'), 'Deal Customer');
    }

    public function test_invalid_lead_status_transition_is_rejected(): void
    {
        $lead = $this->makeLead($this->acme, $this->u('sales@acme.test'), 'new');
        $this->actingAs($this->u('sales@acme.test'));

        $this->postJson("/leads/{$lead->id}/status", ['status' => 'qualified'])->assertStatus(422);
        $this->postJson("/leads/{$lead->id}/status", ['status' => 'converted'])->assertStatus(422);
        $this->postJson("/leads/{$lead->id}/status", ['status' => 'contacted'])->assertOk();

        $this->assertSame('contacted', $lead->fresh()->status);
    }

    public function test_sales_cannot_change_status_of_unassigned_lead(): void
    {
        $lead = $this->makeLead($this->acme, $this->u('sales2@acme.test'), 'new');

        $this->actingAs($this->u('sales@acme.test'))->postJson("/leads/{$lead->id}/status", ['status' => 'contacted'])->assertForbidden();
    }

    public function test_only_qualified_leads_can_be_converted(): void
    {
        $this->actingAs($this->u('sales@acme.test'));

        $newLead = $this->makeLead($this->acme, $this->u('sales@acme.test'), 'new');
        $this->postJson("/leads/{$newLead->id}/convert", ['company_name' => 'Too Early Pty Ltd'])->assertForbidden();

        $qualified = $this->makeLead($this->acme, $this->u('sales@acme.test'), 'qualified');
        $this->postJson("/leads/{$qualified->id}/convert", ['company_name' => 'Converted Pty Ltd'])->assertOk();

        $qualified->refresh();
        $this->assertSame('converted', $qualified->status);
        $this->assertNotNull($qualified->converted_client_id);
        $this->assertSame('Converted Pty Ltd', Client::acrossTenants()->find($qualified->converted_client_id)->company_name);
    }

    public function test_closed_won_is_blocked_until_discount_is_approved(): void
    {
        $opp = $this->makeOpportunity($this->client, $this->u('sales@acme.test'), ['discount_percent' => 25, 'approval_status' => 'pending']);
        $this->actingAs($this->u('sales@acme.test'));

        $this->postJson("/opportunities/{$opp->id}/stage", ['stage' => 'closed_won'])->assertStatus(422)->assertJsonValidationErrors('stage');
        $this->assertSame('negotiation', $opp->fresh()->stage);

        $this->actingAs($this->u('manager@acme.test'))->postJson("/opportunities/{$opp->id}/approve")->assertOk();
        $this->actingAs($this->u('sales@acme.test'))->postJson("/opportunities/{$opp->id}/stage", ['stage' => 'closed_won'])->assertOk();

        $this->assertSame('closed_won', $opp->fresh()->stage);
    }

    public function test_closed_lost_requires_a_reason(): void
    {
        $opp = $this->makeOpportunity($this->client, $this->u('sales@acme.test'));

        $this->actingAs($this->u('sales@acme.test'))->postJson("/opportunities/{$opp->id}/stage", ['stage' => 'closed_lost'])
            ->assertStatus(422)->assertJsonValidationErrors('loss_reason');
    }

    public function test_managers_cannot_approve_their_own_deals(): void
    {
        $managerClient = $this->makeClient($this->acme, $this->u('manager@acme.test'), 'Manager Customer');
        $opp = $this->makeOpportunity($managerClient, $this->u('manager@acme.test'), ['discount_percent' => 30, 'approval_status' => 'pending']);

        $this->actingAs($this->u('manager@acme.test'))->postJson("/opportunities/{$opp->id}/approve")->assertForbidden();
        $this->assertSame('pending', $opp->fresh()->approval_status);
    }

    public function test_sales_cannot_approve_discounts(): void
    {
        $opp = $this->makeOpportunity($this->client, $this->u('sales@acme.test'), ['discount_percent' => 30, 'approval_status' => 'pending']);

        $this->actingAs($this->u('sales@acme.test'))->postJson("/opportunities/{$opp->id}/approve")->assertForbidden();
    }

    public function test_discount_above_ceiling_is_rejected(): void
    {
        $this->actingAs($this->u('sales@acme.test'))->postJson('/opportunities', [
            'name' => 'Greedy', 'client_id' => $this->client->id, 'amount' => 5000, 'discount_percent' => 41,
        ])->assertStatus(422)->assertJsonValidationErrors('discount_percent');
    }

    public function test_negative_amounts_are_rejected(): void
    {
        $this->actingAs($this->u('sales@acme.test'))->postJson('/opportunities', [
            'name' => 'Negative', 'client_id' => $this->client->id, 'amount' => -100,
        ])->assertStatus(422)->assertJsonValidationErrors('amount');
    }

    public function test_changing_value_after_approval_resets_approval(): void
    {
        $opp = $this->makeOpportunity($this->client, $this->u('sales@acme.test'), ['discount_percent' => 25, 'approval_status' => 'approved']);

        $this->actingAs($this->u('sales@acme.test'))->putJson("/opportunities/{$opp->id}", [
            'name' => 'Deal', 'client_id' => $this->client->id, 'amount' => 99999, 'discount_percent' => 25, 'stage' => 'negotiation',
        ])->assertOk();

        $this->assertNotSame('approved', $opp->fresh()->approval_status);
    }

    public function test_opportunity_for_invisible_client_is_rejected(): void
    {
        $foreign = $this->makeClient($this->globex, $this->u('sales@globex.test'), 'Foreign');

        $response = $this->actingAs($this->u('sales@acme.test'))->postJson('/opportunities', [
            'name' => 'Cross tenant', 'client_id' => $foreign->id, 'amount' => 1000,
        ]);

        $this->assertContains($response->status(), [403, 404, 422]);
        $this->assertSame(0, \App\Models\Opportunity::acrossTenants()->where('name', 'Cross tenant')->count());
    }

    public function test_task_cannot_be_assigned_to_other_tenant_user(): void
    {
        $response = $this->actingAs($this->u('manager@acme.test'))->postJson('/tasks', [
            'title' => 'Cross tenant task', 'assigned_to' => $this->u('sales@globex.test')->id, 'priority' => 'medium', 'status' => 'pending',
        ]);

        $this->assertContains($response->status(), [403, 422]);
        $this->assertSame(0, \App\Models\Task::acrossTenants()->where('title', 'Cross tenant task')->count());
    }

    public function test_lead_conversion_creates_unique_client_codes(): void
    {
        $this->actingAs($this->u('sales@acme.test'));
        foreach (['First Co', 'Second Co'] as $name) {
            $lead = $this->makeLead($this->acme, $this->u('sales@acme.test'), 'qualified');
            $this->postJson("/leads/{$lead->id}/convert", ['company_name' => $name])->assertOk();
        }

        $codes = Client::acrossTenants()->where('organization_id', $this->acme->id)->pluck('client_code');
        $this->assertSame($codes->count(), $codes->unique()->count());
        $this->assertSame(2, Lead::acrossTenants()->where('status', 'converted')->count());
    }
}
